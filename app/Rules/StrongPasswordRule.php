<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StrongPasswordRule implements ValidationRule
{
    public function __construct(
        private readonly ?string $userCode = null,
        private readonly ?string $email = null,
    ) {}

    /**
     * Enforce password length, character complexity, and absence of user identifier substrings.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('The :attribute must be a string.');

            return;
        }

        if (mb_strlen($value) < 10) {
            $fail('The :attribute must be at least 10 characters.');

            return;
        }

        if (
            ! preg_match('/[A-Z]/', $value)
            || ! preg_match('/[a-z]/', $value)
            || ! preg_match('/[0-9]/', $value)
            || ! preg_match('/[^A-Za-z0-9\s]/', $value)
        ) {
            $fail('The :attribute must include uppercase, lowercase, a digit, and a special character.');

            return;
        }

        $userCode = trim((string) $this->userCode);
        if ($userCode !== '' && stripos($value, $userCode) !== false) {
            $fail('The :attribute must not contain your user code.');

            return;
        }

        $email = trim((string) $this->email);
        if ($email !== '') {
            $localPart = explode('@', $email, 2)[0];
            if ($localPart !== '' && stripos($value, $localPart) !== false) {
                $fail('The :attribute must not contain your email username.');

                return;
            }
        }
    }
}
