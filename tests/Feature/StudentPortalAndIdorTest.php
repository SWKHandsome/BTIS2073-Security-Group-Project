<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Grade;
use App\Models\MockEmail;
use App\Models\User;
use App\Services\FieldEncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentPortalAndIdorTest extends TestCase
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

    public function test_student_profile_masks_pii_by_default_and_allows_owner_reveal(): void
    {
        $this->seed();
        $s1 = $this->signInWithOtp('S26001');
        $s2 = User::where('user_code', 'S26002')->firstOrFail();

        $profileResponse = $this->get('/profile');
        $profileResponse->assertOk();
        $profileResponse->assertSee('sm:items-end', false);
        $profileResponse->assertSee('flex min-h-11 items-center', false);
        $profileResponse->assertSee('**********1234');
        $profileResponse->assertSee('012-***-6789');
        $profileResponse->assertDontSee('020514-01-1234');
        $profileResponse->assertDontSee('012-3456789');

        // Missing or wrong current_password must not reveal PII
        $missingPasswordResponse = $this->from('/profile')->post('/profile/reveal');
        $missingPasswordResponse->assertRedirect('/profile');
        $missingPasswordResponse->assertSessionHasErrors('current_password');

        $wrongPasswordResponse = $this->from('/profile')->post('/profile/reveal', [
            'current_password' => 'WrongPass#99',
        ]);
        $wrongPasswordResponse->assertRedirect('/profile');
        $wrongPasswordResponse->assertSessionHasErrors('current_password');

        $revealResponse = $this->post('/profile/reveal', [
            'current_password' => 'Campus@2026!',
        ]);
        $revealResponse->assertOk();
        $revealResponse->assertSee('020514-01-1234');
        $revealResponse->assertSee('012-3456789');

        // ProfilePolicy strictly limits viewing/revealing to the owner
        $this->assertTrue($s1->can('view', $s1));
        $this->assertFalse($s1->can('view', $s2));
    }

    public function test_phone_update_requires_current_password_reencrypts_with_new_iv_and_logs_event(): void
    {
        $this->seed();
        $s1 = $this->signInWithOtp('S26001');

        $originalCiphertext = $s1->phone_encrypted;
        $originalPayload = json_decode((string) $originalCiphertext, true);
        $this->assertIsArray($originalPayload);

        // Wrong current_password must be rejected without modifying ciphertext
        $failedResponse = $this->from('/profile')->post('/profile/phone', [
            'current_password' => 'WrongPass#99',
            'phone' => '019-1122334',
        ]);

        $failedResponse->assertRedirect('/profile');
        $failedResponse->assertSessionHasErrors('current_password');

        // Array payload for phone must return 422 validation error, never 500
        $this->postJson('/profile/phone', [
            'current_password' => 'Campus@2026!',
            'phone' => ['019-1122334'],
        ])->assertUnprocessable()->assertJsonValidationErrors('phone');

        $s1->refresh();
        $this->assertSame($originalCiphertext, $s1->phone_encrypted);

        // Valid current_password re-encrypts with a new IV and logs PROFILE_UPDATED
        $successResponse = $this->from('/profile')->post('/profile/phone', [
            'current_password' => 'Campus@2026!',
            'phone' => '019-1122334',
        ]);

        $successResponse->assertRedirect('/profile');
        $successResponse->assertSessionHas('status');

        $s1->refresh();
        $this->assertNotSame($originalCiphertext, $s1->phone_encrypted);

        $updatedPayload = json_decode((string) $s1->phone_encrypted, true);
        $this->assertIsArray($updatedPayload);
        $this->assertNotSame($originalPayload['iv'], $updatedPayload['iv']);

        $encryption = app(FieldEncryptionService::class);
        $this->assertSame('019-1122334', $encryption->decrypt($s1->phone_encrypted));

        $this->assertDatabaseHas('security_logs', [
            'user_id' => $s1->id,
            'event_type' => 'PROFILE_UPDATED',
            'severity' => 'info',
        ]);
    }

    public function test_password_change_enforces_policy_rejects_reuse_invalidates_other_sessions_and_logs(): void
    {
        $this->seed();
        $s1 = $this->signInWithOtp('S26001');

        DB::table('sessions')->insert([
            'id' => 'secondary-device-session',
            'user_id' => $s1->id,
            'ip_address' => '10.0.0.55',
            'user_agent' => 'OtherBrowser/1.0',
            'payload' => base64_encode(serialize([])),
            'last_activity' => now()->timestamp,
        ]);

        // Rejects wrong current_password
        $this->from('/profile')->post('/profile/password', [
            'current_password' => 'WrongPass#99',
            'password' => 'NewCampus#2026Pass',
            'password_confirmation' => 'NewCampus#2026Pass',
        ])->assertRedirect('/profile')->assertSessionHasErrors('current_password');

        // Rejects weak password / user_code substring
        $this->from('/profile')->post('/profile/password', [
            'current_password' => 'Campus@2026!',
            'password' => 'Campus@S26001!',
            'password_confirmation' => 'Campus@S26001!',
        ])->assertRedirect('/profile')->assertSessionHasErrors('password');

        // Rejects password reuse
        $this->from('/profile')->post('/profile/password', [
            'current_password' => 'Campus@2026!',
            'password' => 'Campus@2026!',
            'password_confirmation' => 'Campus@2026!',
        ])->assertRedirect('/profile')->assertSessionHasErrors('password');

        // Valid change updates Argon2id hash, removes other sessions, keeps current session alive
        $changeResponse = $this->from('/profile')->post('/profile/password', [
            'current_password' => 'Campus@2026!',
            'password' => 'NewCampus#2026Pass',
            'password_confirmation' => 'NewCampus#2026Pass',
        ]);

        $changeResponse->assertRedirect('/profile');
        $changeResponse->assertSessionHas('status');

        $s1->refresh();
        $this->assertStringStartsWith('$argon2id$', (string) $s1->password_hash);
        $this->assertTrue(Hash::check('NewCampus#2026Pass', (string) $s1->password_hash));

        $this->assertDatabaseMissing('sessions', [
            'id' => 'secondary-device-session',
        ]);

        $this->assertAuthenticatedAs($s1);
        $this->get('/dashboard')->assertOk();

        $this->assertDatabaseHas('security_logs', [
            'user_id' => $s1->id,
            'event_type' => 'PASSWORD_CHANGED',
            'severity' => 'info',
        ]);
    }

    public function test_student_idor_on_peer_grade_or_missing_grade_returns_403_and_logs_unauthorized_access(): void
    {
        $this->seed();
        $s1 = $this->signInWithOtp('S26001');
        $s2 = User::where('user_code', 'S26002')->firstOrFail();

        $s1Grade = Grade::where('student_id', $s1->id)->firstOrFail();
        $s2Grade = Grade::where('student_id', $s2->id)->firstOrFail();

        $gradesListResponse = $this->get('/student/grades');
        $gradesListResponse->assertOk();
        $gradesListResponse->assertSee('BTIS2073');
        $gradesListResponse->assertSee('86');
        $gradesListResponse->assertDontSee('Ben Tan');
        $gradesListResponse->assertDontSee('B+');

        $this->get("/student/grades/{$s1Grade->id}")
            ->assertOk()
            ->assertSee('BTIS2073')
            ->assertSee('86');

        $idorResponse = $this->get("/student/grades/{$s2Grade->id}");
        $idorResponse->assertForbidden();
        $idorResponse->assertSee('Access Denied');

        $this->assertDatabaseHas('security_logs', [
            'user_id' => $s1->id,
            'event_type' => 'UNAUTHORIZED_ACCESS',
            'severity' => 'critical',
        ]);

        $this->get('/student/grades/999999')->assertNotFound();

        // Verify CoursePolicy and GradePolicy lecturer ownership gates for Task 6
        $lec1 = User::where('user_code', 'LEC001')->firstOrFail();
        $lec2 = User::where('user_code', 'LEC002')->firstOrFail();
        $btis2073 = Course::where('course_code', 'BTIS2073')->firstOrFail();
        $btis2043 = Course::where('course_code', 'BTIS2043')->firstOrFail();

        $this->assertTrue($lec1->can('viewTeaching', $btis2073));
        $this->assertFalse($lec2->can('viewTeaching', $btis2073));
        $this->assertFalse($s1->can('viewTeaching', $btis2073));

        $this->assertTrue($lec1->can('updateForCourse', [Grade::class, $btis2073]));
        $this->assertFalse($lec1->can('updateForCourse', [Grade::class, $btis2043]));
        $this->assertFalse($s1->can('updateForCourse', [Grade::class, $btis2073]));

        // Non-student role blocked by EnsureRole renders 403 view and logs UNAUTHORIZED_ACCESS once
        $this->post('/logout')->assertRedirect('/login');
        $this->signInWithOtp('LEC001');
        $beforeRoleDeniedLogs = \App\Models\SecurityLog::where('user_id', $lec1->id)
            ->where('event_type', 'UNAUTHORIZED_ACCESS')
            ->count();

        $this->get('/student/timetable')
            ->assertForbidden()
            ->assertSee('Access Denied');

        $afterRoleDeniedLogs = \App\Models\SecurityLog::where('user_id', $lec1->id)
            ->where('event_type', 'UNAUTHORIZED_ACCESS')
            ->count();

        $this->assertSame($beforeRoleDeniedLogs + 1, $afterRoleDeniedLogs);
    }

    public function test_student_timetable_shows_enrolled_courses_and_announcements_are_readable(): void
    {
        $this->seed();
        $this->signInWithOtp('S26001');

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Alice Wong')
            ->assertSee('S26001');

        $timetableResponse = $this->get('/student/timetable');
        $timetableResponse->assertOk();
        $timetableResponse->assertSee('BTIS2073');
        $timetableResponse->assertSee('BTIS2043');
        $timetableResponse->assertSee('MPU3183');
        $timetableResponse->assertDontSee('BCS2013');
        $timetableResponse->assertDontSee('BCS2053');

        $announcementsResponse = $this->get('/announcements');
        $announcementsResponse->assertOk();
        $announcementsResponse->assertSee('Mandatory 2FA Rollout for All Campus Portal Accounts');
        $announcementsResponse->assertSee('BTIS2073 Security Project Presentation & Submission Guidelines');
    }
}
