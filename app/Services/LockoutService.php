<?php

namespace App\Services;

use App\Models\IpLockout;
use Illuminate\Support\Facades\DB;

class LockoutService
{
    public function __construct(
        private readonly SecurityLogger $securityLogger,
    ) {}

    /**
     * Check whether the given IP address currently has an active lockout.
     * Cleans up expired lockout state automatically.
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

        $lockout->update([
            'failed_attempts' => 0,
            'locked_until' => null,
        ]);

        return false;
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
}
