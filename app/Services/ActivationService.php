<?php

namespace App\Services;

use App\Models\User;
use App\Rules\StrongPasswordRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ActivationService
{
    public function __construct(
        private readonly FieldEncryptionService $encryption,
        private readonly SecurityLogger $securityLogger,
        private readonly LockoutService $lockoutService,
    ) {}

    /**
     * Activate a pre-provisioned pending campus account after anti-takeover checks.
     *
     * @throws ValidationException
     */
    public function activate(array $data, string $ipAddress): User
    {
        $userCode = is_string($data['user_code'] ?? null) ? strtoupper(trim($data['user_code'])) : '';
        $email = is_string($data['email'] ?? null) ? strtolower(trim($data['email'])) : '';
        $activationCode = is_string($data['activation_code'] ?? null) ? trim($data['activation_code']) : '';

        if ($this->lockoutService->isIpLocked($ipAddress)) {
            $this->securityLogger->log(
                'ACTIVATION_FAIL',
                'warning',
                null,
                $ipAddress,
                "Activation blocked due to active IP lockout (user_code: {$userCode})."
            );

            throw ValidationException::withMessages([
                'user_code' => 'Too many failed attempts from this IP address. Please try again later.',
            ]);
        }

        $user = User::where('user_code', $userCode)->first();
        $failureDetail = $this->resolveFailureDetail($user, $userCode, $email, $activationCode);

        if ($failureDetail !== null) {
            $this->failActivation($user?->id, $ipAddress, $failureDetail);
        }

        $passwordRules = ['required', 'string', new StrongPasswordRule($userCode, $email)];
        $validationPayload = [
            'id_number' => $data['id_number'] ?? null,
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'] ?? null,
        ];

        if (array_key_exists('password_confirmation', $data)) {
            array_splice($passwordRules, 2, 0, ['confirmed']);
            $validationPayload['password_confirmation'] = $data['password_confirmation'];
        }

        Validator::make(
            $validationPayload,
            [
                'id_number' => ['required', 'string', 'max:50'],
                'phone' => ['required', 'string', 'max:30'],
                'password' => $passwordRules,
            ]
        )->validate();

        $result = DB::transaction(function () use ($user, $data, $ipAddress, $activationCode): array {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (
                $lockedUser->is_banned
                || $lockedUser->status !== 'pending'
                || $lockedUser->activation_code_hash === null
                || ! hash_equals($lockedUser->activation_code_hash, hash('sha256', $activationCode))
            ) {
                return [
                    'user' => null,
                    'failure' => "Concurrent activation rejected for '{$lockedUser->user_code}'.",
                ];
            }

            $lockedUser->password_hash = Hash::driver('argon2id')->make((string) $data['password']);
            $lockedUser->id_number_encrypted = $this->encryption->encrypt(trim((string) $data['id_number']));
            $lockedUser->phone_encrypted = $this->encryption->encrypt(trim((string) $data['phone']));
            $lockedUser->status = 'active';
            $lockedUser->activation_code_hash = null;
            $lockedUser->failed_attempts = 0;
            $lockedUser->locked_until = null;
            $lockedUser->save();

            $this->securityLogger->log(
                'ACCOUNT_ACTIVATED',
                'info',
                $lockedUser->id,
                $ipAddress,
                "Account {$lockedUser->user_code} activated successfully."
            );

            return [
                'user' => $lockedUser,
                'failure' => null,
            ];
        });

        if ($result['failure'] !== null) {
            $this->failActivation($user->id, $ipAddress, $result['failure']);
        }

        return $result['user'];
    }

    /**
     * Log an activation failure, record an IP failure, and throw a generic validation error.
     *
     * @throws ValidationException
     */
    private function failActivation(?int $userId, string $ipAddress, string $detail): never
    {
        $this->securityLogger->log(
            'ACTIVATION_FAIL',
            'warning',
            $userId,
            $ipAddress,
            $detail
        );
        $this->lockoutService->recordIpFailure($ipAddress, 'activation');

        throw ValidationException::withMessages([
            'activation_code' => 'Invalid activation credentials or account is not eligible for activation.',
        ]);
    }

    /**
     * Evaluate anti-takeover and activation code guards; return an internal log reason or null if valid.
     */
    private function resolveFailureDetail(
        ?User $user,
        string $userCode,
        string $email,
        string $activationCode,
    ): ?string {
        if ($user === null) {
            return "Activation attempted for unknown user_code '{$userCode}'.";
        }

        if (! hash_equals(strtolower(trim($user->email)), $email)) {
            return "Activation email mismatch for '{$user->user_code}'.";
        }

        if ($user->is_banned) {
            return "Activation blocked for banned account '{$user->user_code}'.";
        }

        if ($user->status !== 'pending') {
            return "Activation blocked for non-pending account '{$user->user_code}' (status: {$user->status}).";
        }

        if (
            $user->activation_code_hash === null
            || $activationCode === ''
            || ! hash_equals($user->activation_code_hash, hash('sha256', $activationCode))
        ) {
            return "Invalid activation code for '{$user->user_code}'.";
        }

        return null;
    }
}
