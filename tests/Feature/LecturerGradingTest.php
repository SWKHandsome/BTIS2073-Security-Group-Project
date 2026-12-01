<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\MockEmail;
use App\Models\SecurityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LecturerGradingTest extends TestCase
{
    use RefreshDatabase;

    private function signInWithOtp(string $identifier, string $password = 'Campus@2026!'): User
    {
        $user = User::where('user_code', strtoupper(trim($identifier)))
            ->orWhereRaw('LOWER(email) = ?', [strtolower(trim($identifier))])
            ->firstOrFail();

        $this->post('/login', [
            'identifier' => $identifier,
            'password' => $password,
        ])->assertRedirect('/otp');

        $email = MockEmail::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->firstOrFail();

        preg_match('/\b(\d{6})\b/', $email->body, $matches);
        $this->assertNotEmpty($matches[1] ?? null);

        $this->post('/otp', ['otp' => $matches[1]])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        return $user;
    }

    public function test_lecturer_can_view_own_courses_and_update_enrolled_student_grade(): void
    {
        $this->seed();
        $lec1 = $this->signInWithOtp('LEC001');

        $btis2073 = Course::where('course_code', 'BTIS2073')->firstOrFail();
        $s26001 = User::where('user_code', 'S26001')->firstOrFail();

        $coursesResponse = $this->get('/lecturer/courses');
        $coursesResponse->assertOk();
        $coursesResponse->assertSee('BTIS2073');
        $coursesResponse->assertSee('BCS2053');
        $coursesResponse->assertSee('MPU3183');
        $coursesResponse->assertDontSee('BTIS2043');
        $coursesResponse->assertDontSee('BCS2013');

        $gradesPageResponse = $this->get("/lecturer/courses/{$btis2073->id}/grades");
        $gradesPageResponse->assertOk();
        $gradesPageResponse->assertSee('BTIS2073');
        $gradesPageResponse->assertSee('S26001');
        $gradesPageResponse->assertSee('Alice Wong');
        $gradesPageResponse->assertSee('S26002');
        $gradesPageResponse->assertDontSee('S26003');

        $updateResponse = $this->post("/lecturer/courses/{$btis2073->id}/grades/{$s26001->id}", [
            'score' => 91,
        ]);

        $updateResponse->assertRedirect("/lecturer/courses/{$btis2073->id}/grades");
        $updateResponse->assertSessionHas('status');

        $this->assertDatabaseHas('grades', [
            'student_id' => $s26001->id,
            'course_id' => $btis2073->id,
            'score' => 91,
            'grade_letter' => 'A',
            'updated_by' => $lec1->id,
        ]);

        $this->assertDatabaseHas('security_logs', [
            'user_id' => $lec1->id,
            'event_type' => 'GRADE_UPDATED',
            'severity' => 'info',
        ]);
    }

    public function test_lecturer_cannot_view_or_grade_another_lecturers_course(): void
    {
        $this->seed();
        $lec2 = $this->signInWithOtp('LEC002');

        $btis2073 = Course::where('course_code', 'BTIS2073')->firstOrFail();
        $s26001 = User::where('user_code', 'S26001')->firstOrFail();

        $beforeLogs = SecurityLog::where('user_id', $lec2->id)
            ->where('event_type', 'UNAUTHORIZED_ACCESS')
            ->count();

        $this->get("/lecturer/courses/{$btis2073->id}/grades")
            ->assertForbidden()
            ->assertSee('Access Denied');

        $this->post("/lecturer/courses/{$btis2073->id}/grades/{$s26001->id}", [
            'score' => 55,
        ])
            ->assertForbidden()
            ->assertSee('Access Denied');

        $afterLogs = SecurityLog::where('user_id', $lec2->id)
            ->where('event_type', 'UNAUTHORIZED_ACCESS')
            ->where('severity', 'critical')
            ->count();

        $this->assertSame($beforeLogs + 2, $afterLogs);

        $this->assertDatabaseHas('grades', [
            'student_id' => $s26001->id,
            'course_id' => $btis2073->id,
            'score' => 86,
            'grade_letter' => 'A',
        ]);
    }

    public function test_lecturer_cannot_grade_student_not_enrolled_in_course(): void
    {
        $this->seed();
        $this->signInWithOtp('LEC001');

        $btis2073 = Course::where('course_code', 'BTIS2073')->firstOrFail();
        $s26003 = User::where('user_code', 'S26003')->firstOrFail();

        $response = $this->post("/lecturer/courses/{$btis2073->id}/grades/{$s26003->id}", [
            'score' => 88,
        ]);

        $response->assertUnprocessable();

        $this->assertDatabaseMissing('grades', [
            'student_id' => $s26003->id,
            'course_id' => $btis2073->id,
        ]);
    }

    public function test_student_accessing_lecturer_routes_gets_403_and_logs_unauthorized_access(): void
    {
        $this->seed();
        $s1 = $this->signInWithOtp('S26001');

        $btis2073 = Course::where('course_code', 'BTIS2073')->firstOrFail();

        $beforeLogs = SecurityLog::where('user_id', $s1->id)
            ->where('event_type', 'UNAUTHORIZED_ACCESS')
            ->count();

        $this->get('/lecturer/courses')
            ->assertForbidden()
            ->assertSee('Access Denied');

        $this->get("/lecturer/courses/{$btis2073->id}/grades")
            ->assertForbidden()
            ->assertSee('Access Denied');

        $this->post("/lecturer/courses/{$btis2073->id}/grades/{$s1->id}", [
            'score' => 100,
        ])
            ->assertForbidden()
            ->assertSee('Access Denied');

        $afterLogs = SecurityLog::where('user_id', $s1->id)
            ->where('event_type', 'UNAUTHORIZED_ACCESS')
            ->where('severity', 'critical')
            ->count();

        $this->assertSame($beforeLogs + 3, $afterLogs);

        $this->assertDatabaseHas('grades', [
            'student_id' => $s1->id,
            'course_id' => $btis2073->id,
            'score' => 86,
        ]);
    }

    public function test_compute_grade_letter_boundaries_and_invalid_scores(): void
    {
        $expectedBoundaries = [
            0 => 'F',
            49 => 'F',
            50 => 'C',
            59 => 'C',
            60 => 'B-',
            64 => 'B-',
            65 => 'B',
            69 => 'B',
            70 => 'B+',
            74 => 'B+',
            75 => 'A-',
            79 => 'A-',
            80 => 'A',
            100 => 'A',
        ];

        foreach ($expectedBoundaries as $score => $expectedLetter) {
            $this->assertSame(
                $expectedLetter,
                \App\Http\Controllers\Lecturer\CourseController::computeGradeLetter($score),
                "Failed asserting grade letter for score {$score}."
            );
        }

        $this->seed();
        $this->signInWithOtp('LEC001');

        $btis2073 = Course::where('course_code', 'BTIS2073')->firstOrFail();
        $s26001 = User::where('user_code', 'S26001')->firstOrFail();

        foreach ([-1, 101, 'abc'] as $invalidScore) {
            $this->postJson("/lecturer/courses/{$btis2073->id}/grades/{$s26001->id}", [
                'score' => $invalidScore,
            ])->assertUnprocessable()->assertJsonValidationErrors('score');
        }

        $this->assertDatabaseHas('grades', [
            'student_id' => $s26001->id,
            'course_id' => $btis2073->id,
            'score' => 86,
        ]);
    }
}
