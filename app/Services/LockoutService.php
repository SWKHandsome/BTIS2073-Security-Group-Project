<?php

namespace App\Services;

use App\Models\IpLockout;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LockoutService
{
    public function __construct(
        private readonly SecurityLogger $securityLogger,
    ) {}

    /**
     * Check whether the given IP address currently has an active lockout.
     * Cleans up expired lockout state atomically.
     */
    public function isIpLocked(string $ipAddress): bool
    {
        $lockout = IpLockout::where('ip_address', $ipAddress)->first();

        if ($lockout === null || $lockout->locked_until === null) {
            return false;
        }

        if ($lockout->locked_until->isFuture()) {
            return true;
        }

        return DB::transaction(function () use ($ipAddress): bool {
            $lockedRow = IpLockout::where('ip_address', $ipAddress)
                ->lockForUpdate()
                ->first();

            if ($lockedRow === null || $lockedRow->locked_until === null) {
                return false;
            }

            if ($lockedRow->locked_until->isFuture()) {
                return true;
            }

            $lockedRow->update([
                'failed_attempts' => 0,
                'locked_until' => null,
            ]);

            return false;
        });
    }

    /**
     * Record a failed authentication or activation attempt for an IP address.
     */
    public function recordIpFailure(string $ipAddress, string $context): void
    {
        DB::transaction(function () use ($ipAddress, $context): void {
            IpLockout::insertOrIgnore([
                'ip_address' => $ipAddress,
                'failed_attempts' => 0,
                'locked_until' => null,
                'updated_at' => now(),
            ]);

            $lockout = IpLockout::where('ip_address', $ipAddress)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockout->locked_until !== null) {
                if ($lockout->locked_until->isFuture()) {
                    return;
                }

                $lockout->failed_attempts = 0;
                $lockout->locked_until = null;
            }

            $lockout->failed_attempts += 1;

            $maxAttempts = (int) config('security.ip_max_attempts', 10);
            $lockoutMinutes = (int) config('security.lockout_minutes', 5);

            if ($lockout->failed_attempts >= $maxAttempts) {
                $lockout->locked_until = now()->addMinutes($lockoutMinutes);

                $this->securityLogger->log(
                    'IP_LOCKED',
                    'critical',
                    null,
                    $ipAddress,
                    "IP locked for {$lockoutMinutes} minutes after {$lockout->failed_attempts} failed {$context} attempts."
                );
            }

            $lockout->save();
        });
    }

    /**
     * Check whether the given user account currently has an active lockout.
     * Cleans up expired lockout state atomically.
     */
    public function isAccountLocked(User $user): bool
    {
        if ($user->locked_until === null) {
            return false;
        }

        if ($user->locked_until->isFuture()) {
            return true;
        }

        $isLocked = DB::transaction(function () use ($user): bool {
            $lockedUser = User::whereKey($user->id)
                ->lockForUpdate()
                ->first();

            if ($lockedUser === null || $lockedUser->locked_until === null) {
                return false;
            }

            if ($lockedUser->locked_until->isFuture()) {
                return true;
            }

            $lockedUser->failed_attempts = 0;
            $lockedUser->locked_until = null;
            $lockedUser->save();

            return false;
        });

        $user->refresh();

        return $isLocked;
    }

    /**
     * Record a failed password attempt for a user account and lock it on threshold.
     */
    public function recordAccountFailure(User $user, string $ip): void
    {
        DB::transaction(function () use ($user, $ip): void {
            $lockedUser = User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedUser->locked_until !== null) {
                if ($lockedUser->locked_until->isFuture()) {
                    return;
                }

                $lockedUser->failed_attempts = 0;
                $lockedUser->locked_until = null;
            }

            $lockedUser->failed_attempts += 1;

            $maxAttempts = (int) config('security.account_max_attempts', 5);
            $lockoutMinutes = (int) config('security.lockout_minutes', 5);

            if ($lockedUser->failed_attempts >= $maxAttempts) {
                $lockedUser->locked_until = now()->addMinutes($lockoutMinutes);

                $this->securityLogger->log(
                    'ACCOUNT_LOCKED',
                    'critical',
                    $lockedUser->id,
                    $ip,
                    "Account {$lockedUser->user_code} locked for {$lockoutMinutes} minutes after {$lockedUser->failed_attempts} failed login attempts."
                );
            }

            $lockedUser->save();
        });

        $user->refresh();
    }

    /**
     * Reset failed login attempts and lockout timestamp for a user account.
     */
    public function resetAccountFailures(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $lockedUser = User::whereKey($user->id)
                ->lockForUpdate()
                ->first();

            if ($lockedUser === null) {
                return;
            }

            if ($lockedUser->failed_attempts !== 0 || $lockedUser->locked_until !== null) {
                $lockedUser->failed_attempts = 0;
                $lockedUser->locked_until = null;
                $lockedUser->save();
            }
        });

        $user->refresh();
    }

    /**
     * Clear accumulated failure attempts for an IP address when it is not actively locked.
     */
    public function resetIpFailures(string $ip): void
    {
        DB::transaction(function () use ($ip): void {
            $lockout = IpLockout::where('ip_address', $ip)
                ->lockForUpdate()
                ->first();

            if ($lockout === null) {
                return;
            }

            if ($lockout->locked_until !== null && $lockout->locked_until->isFuture()) {
                return;
            }

            if ($lockout->failed_attempts !== 0 || $lockout->locked_until !== null) {
                $lockout->failed_attempts = 0;
                $lockout->locked_until = null;
                $lockout->save();
            }
        });
    }

    /**
     * Manually unlock a locked user account on behalf of an administrator.
     */
    public function unlockUser(User $admin, User $target, string $ip): void
    {
        DB::transaction(function () use ($admin, $target, $ip): void {
            $lockedUser = User::whereKey($target->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedUser->failed_attempts = 0;
            $lockedUser->locked_until = null;
            $lockedUser->save();

            $this->securityLogger->log(
                'USER_UNLOCKED',
                'info',
                $lockedUser->id,
                $ip,
                "Admin {$admin->user_code} unlocked account {$lockedUser->user_code}."
            );
        });

        $target->refresh();
    }

    /**
     * Manually unlock a locked IP entry on behalf of an administrator.
     */
    public function unlockIp(User $admin, IpLockout $lock, string $ip): void
    {
        DB::transaction(function () use ($admin, $lock, $ip): void {
            $lockedRow = IpLockout::whereKey($lock->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedIp = $lockedRow->ip_address;
            $lockedRow->failed_attempts = 0;
            $lockedRow->locked_until = null;
            $lockedRow->save();

            $this->securityLogger->log(
                'IP_UNLOCKED',
                'info',
                $admin->id,
                $ip,
                "Admin {$admin->user_code} unlocked IP {$lockedIp}."
            );
        });

        $lock->refresh();
    }
}
