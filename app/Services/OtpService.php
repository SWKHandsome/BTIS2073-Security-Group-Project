<?php

namespace App\Services;

use App\Models\MockEmail;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OtpService
{
    public const MAX_ATTEMPTS = 5;

    /**
     * Mark all active (unused) OTP challenges for the user as invalidated.
     */
    public function invalidateActiveOtps(User $user): void
    {
        OtpCode::where('user_id', $user->id)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);
    }

    /**
     * Invalidate prior unused OTPs, issue a new 6-digit OTP, and deliver a mock campus email.
     */
    public function issueForUser(User $user): OtpCode
    {
        return DB::transaction(function () use ($user): OtpCode {
            $this->invalidateActiveOtps($user);

            $plainCode = (string) random_int(100000, 999999);

            $otp = OtpCode::create([
                'user_id' => $user->id,
                'code_hash' => hash('sha256', $plainCode),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(5),
                'used_at' => null,
            ]);

            MockEmail::create([
                'user_id' => $user->id,
                'recipient_email' => $user->email,
                'subject' => 'Campus Portal Verification Code (2FA)',
                'body' => "Hello {$user->name},\n\nYour Campus Portal 6-digit verification code is: {$plainCode}\n\nThis code expires in 5 minutes. Do not share it with anyone.",
            ]);

            return $otp;
        });
    }

    /**
     * Verify a submitted 6-digit OTP against the user's active challenge.
     *
     * @return 'valid'|'invalid'|'exhausted'|'expired'
     */
    public function verify(User $user, string $plainCode): string
    {
        $normalizedCode = trim($plainCode);

        return DB::transaction(function () use ($user, $normalizedCode): string {
            $otp = OtpCode::where('user_id', $user->id)
                ->whereNull('used_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($otp === null) {
                return 'expired';
            }

            if ($otp->expires_at->isPast()) {
                $otp->used_at = now();
                $otp->save();

                return 'expired';
            }

            if ($otp->attempts >= self::MAX_ATTEMPTS) {
                $otp->used_at = now();
                $otp->save();

                return 'exhausted';
            }

            if ($normalizedCode !== '' && hash_equals($otp->code_hash, hash('sha256', $normalizedCode))) {
                $otp->used_at = now();
                $otp->save();

                return 'valid';
            }

            $otp->attempts += 1;

            if ($otp->attempts >= self::MAX_ATTEMPTS) {
                $otp->used_at = now();
                $otp->save();

                return 'exhausted';
            }

            $otp->save();

            return 'invalid';
        });
    }
}
