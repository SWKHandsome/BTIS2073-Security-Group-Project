<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CourseService
{
    public function __construct(
        private readonly SecurityLogger $securityLogger,
    ) {}

    /**
     * Create a new course and auto-enroll all active and pending students in matching programmes.
     *
     * @return array{course: Course, enrolled_count: int}
     *
     * @throws ValidationException
     */
    public function create(array $data, User $admin, string $ip): array
    {
        $normalized = [
            'course_code' => is_string($data['course_code'] ?? null) ? strtoupper(trim($data['course_code'])) : ($data['course_code'] ?? null),
            'course_name' => is_string($data['course_name'] ?? null) ? trim($data['course_name']) : ($data['course_name'] ?? null),
            'programme' => is_string($data['programme'] ?? null) ? strtoupper(trim($data['programme'])) : ($data['programme'] ?? null),
            'lecturer_id' => $data['lecturer_id'] ?? null,
            'schedule_info' => is_string($data['schedule_info'] ?? null) ? trim($data['schedule_info']) : ($data['schedule_info'] ?? null),
        ];

        $validated = Validator::make($normalized, [
            'course_code' => ['required', 'string', 'max:20', Rule::unique('courses', 'course_code')],
            'course_name' => ['required', 'string', 'max:255'],
            'programme' => ['required', 'string', Rule::in(['BIT', 'BCS', 'ALL'])],
            'lecturer_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'lecturer')],
            'schedule_info' => ['required', 'string', 'max:255'],
        ])->validate();

        return DB::transaction(function () use ($validated, $admin, $ip): array {
            $course = Course::create([
                'course_code' => $validated['course_code'],
                'course_name' => $validated['course_name'],
                'programme' => $validated['programme'],
                'lecturer_id' => (int) $validated['lecturer_id'],
                'schedule_info' => $validated['schedule_info'],
            ]);

            $studentsQuery = User::where('role', 'student')
                ->whereIn('status', ['pending', 'active']);

            if ($course->programme !== 'ALL') {
                $studentsQuery->where('programme', $course->programme);
            }

            $studentIds = $studentsQuery->pluck('id');
            $enrolledCount = $studentIds->count();

            if ($enrolledCount > 0) {
                $rows = $studentIds->map(fn (int $studentId): array => [
                    'student_id' => $studentId,
                    'course_id' => $course->id,
                ])->all();

                Enrollment::insert($rows);
            }

            $lecturer = User::findOrFail($course->lecturer_id);

            $this->securityLogger->log(
                'COURSE_CREATED',
                'info',
                $admin->id,
                $ip,
                "Admin {$admin->user_code} created course {$course->course_code} ({$course->programme}) assigned to {$lecturer->user_code} with {$enrolledCount} enrolled students."
            );

            return [
                'course' => $course,
                'enrolled_count' => $enrolledCount,
            ];
        });
    }

    /**
     * Update only a course's schedule and assigned lecturer, preserving code and programme immutability.
     *
     * @throws ValidationException
     */
    public function updateScheduleAndLecturer(Course $course, array $data, User $admin, string $ip): Course
    {
        $normalized = [
            'lecturer_id' => $data['lecturer_id'] ?? null,
            'schedule_info' => is_string($data['schedule_info'] ?? null) ? trim($data['schedule_info']) : ($data['schedule_info'] ?? null),
        ];

        $validated = Validator::make($normalized, [
            'lecturer_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'lecturer')],
            'schedule_info' => ['required', 'string', 'max:255'],
        ])->validate();

        return DB::transaction(function () use ($course, $validated, $admin, $ip): Course {
            $lockedCourse = Course::whereKey($course->id)->lockForUpdate()->firstOrFail();
            $lockedCourse->lecturer_id = (int) $validated['lecturer_id'];
            $lockedCourse->schedule_info = $validated['schedule_info'];
            $lockedCourse->save();

            $lecturer = User::findOrFail($lockedCourse->lecturer_id);

            $this->securityLogger->log(
                'COURSE_UPDATED',
                'info',
                $admin->id,
                $ip,
                "Admin {$admin->user_code} updated course {$lockedCourse->course_code} (lecturer: {$lecturer->user_code}, schedule: {$lockedCourse->schedule_info})."
            );

            return $lockedCourse;
        });
    }
}
