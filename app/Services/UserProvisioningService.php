<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserProvisioningService
{
    private const ROLE_PREFIXES = [
        'student' => 'S26',
        'lecturer' => 'LEC',
        'admin' => 'ADMIN',
    ];

    public function __construct(
        private readonly SecurityLogger $securityLogger,
    ) {}

    /**
     * Provision a new pending campus account with sequential user code, paired email,
     * hashed one-time activation code, and automatic student course enrollment.
     *
     * @return array{user: User, activation_code: string}
     *
     * @throws ValidationException
     */
    public function provision(array $data, User $admin, string $ip): array
    {
        $rawRole = $data['role'] ?? null;
        $role = is_string($rawRole) ? strtolower(trim($rawRole)) : $rawRole;
        $rawProgramme = $data['programme'] ?? null;
        $programme = $role === 'student'
            ? (is_string($rawProgramme) ? strtoupper(trim($rawProgramme)) : $rawProgramme)
            : null;
        $rawName = $data['name'] ?? null;

        $validated = Validator::make(
            [
                'name' => is_string($rawName) ? trim($rawName) : $rawName,
                'role' => $role,
                'programme' => $programme,
            ],
            [
                'name' => ['required', 'string', 'max:255'],
                'role' => ['required', 'string', Rule::in(array_keys(self::ROLE_PREFIXES))],
                'programme' => $role === 'student'
                    ? ['required', 'string', Rule::in(['BIT', 'BCS'])]
                    : ['nullable'],
            ]
        )->validate();

        $prefix = self::ROLE_PREFIXES[$validated['role']];

        return DB::transaction(function () use ($validated, $prefix, $admin, $ip): array {
            $userCode = $this->nextUserCode($prefix);
            $email = strtolower($userCode) . '@edu.my';
            $activationCode = 'ACT-' . random_int(100000, 999999);

            $user = User::create([
                'user_code' => $userCode,
                'name' => $validated['name'],
                'email' => $email,
                'password_hash' => null,
                'activation_code_hash' => hash('sha256', $activationCode),
                'status' => 'pending',
                'role' => $validated['role'],
                'programme' => $validated['role'] === 'student' ? $validated['programme'] : null,
                'is_banned' => false,
                'failed_attempts' => 0,
                'locked_until' => null,
            ]);

            if ($user->role === 'student') {
                $courseIds = Course::where(function ($query) use ($user): void {
                    $query->where('programme', $user->programme)
                        ->orWhere('programme', 'ALL');
                })->pluck('id');

                if ($courseIds->isNotEmpty()) {
                    $enrollments = $courseIds->map(fn (int $courseId): array => [
                        'student_id' => $user->id,
                        'course_id' => $courseId,
                    ])->all();

                    Enrollment::insert($enrollments);
                }
            }

            $this->securityLogger->log(
                'USER_PROVISIONED',
                'info',
                $admin->id,
                $ip,
                "Admin {$admin->user_code} provisioned {$user->role} account {$user->user_code} ({$user->email})."
            );

            return [
                'user' => $user,
                'activation_code' => $activationCode,
            ];
        });
    }

    /**
     * Invalidate any previous activation code and issue a fresh one-time code for a pending account.
     *
     * @throws ValidationException
     */
    public function reissueActivationCode(User $targetUser, User $admin, string $ip): string
    {
        return DB::transaction(function () use ($targetUser, $admin, $ip): string {
            $lockedUser = User::whereKey($targetUser->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->is_banned || $lockedUser->status !== 'pending') {
                throw ValidationException::withMessages([
                    'user' => 'Only non-banned pending accounts can receive a reissued activation code.',
                ]);
            }

            $activationCode = 'ACT-' . random_int(100000, 999999);
            $lockedUser->activation_code_hash = hash('sha256', $activationCode);
            $lockedUser->save();

            $this->securityLogger->log(
                'ACTIVATION_CODE_REISSUED',
                'info',
                $admin->id,
                $ip,
                "Admin {$admin->user_code} reissued one-time activation code for {$lockedUser->user_code}."
            );

            return $activationCode;
        });
    }

    /**
     * Compute the next sequential user code for the given role prefix under lock.
     */
    private function nextUserCode(string $prefix): string
    {
        $existingCodes = User::where('user_code', 'like', $prefix . '%')
            ->lockForUpdate()
            ->pluck('user_code');

        $prefixLength = strlen($prefix);
        $maxNumber = 0;

        foreach ($existingCodes as $code) {
            if (! str_starts_with($code, $prefix)) {
                continue;
            }

            $suffix = substr($code, $prefixLength);
            if ($suffix !== '' && ctype_digit($suffix)) {
                $maxNumber = max($maxNumber, (int) $suffix);
            }
        }

        $nextNumber = $maxNumber + 1;

        return $prefix . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }
}
