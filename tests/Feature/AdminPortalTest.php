<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\IpLockout;
use App\Models\MockEmail;
use App\Models\SecurityLog;
use App\Models\User;
use App\Services\UserProvisioningService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminPortalTest extends TestCase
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

    public function test_non_admin_cannot_access_any_admin_route_and_logs_unauthorized_access(): void
    {
        $this->seed();

        // Guest must be redirected to login
        $this->get('/admin/users')->assertRedirect('/login');
        $this->get('/admin/courses')->assertRedirect('/login');
        $this->get('/admin/security')->assertRedirect('/login');
        $this->flushSession();

        // Student S26001 blocked on all admin routes
        $s1 = $this->signInWithOtp('S26001');
        $s1Before = SecurityLog::where('user_id', $s1->id)
            ->where('event_type', 'UNAUTHORIZED_ACCESS')
            ->count();

        $this->get('/admin/users')->assertForbidden()->assertSee('Access Denied');
        $this->post('/admin/users', ['name' => 'Intruder', 'role' => 'admin'])->assertForbidden();
        $this->get('/admin/courses')->assertForbidden()->assertSee('Access Denied');
        $this->get('/admin/announcements')->assertForbidden()->assertSee('Access Denied');
        $this->get('/admin/security')->assertForbidden()->assertSee('Access Denied');
        $this->get('/admin/security/logs')->assertForbidden();
        $this->getJson('/admin/security/logs')->assertForbidden()->assertJson(['message' => 'Forbidden.']);
        $this->get('/admin/security/export')->assertForbidden();

        $s1After = SecurityLog::where('user_id', $s1->id)
            ->where('event_type', 'UNAUTHORIZED_ACCESS')
            ->where('severity', 'critical')
            ->count();
        $this->assertSame($s1Before + 8, $s1After);

        // Lecturer LEC001 blocked on admin routes
        $this->post('/logout')->assertRedirect('/login');
        $lec1 = $this->signInWithOtp('LEC001');
        $lecBefore = SecurityLog::where('user_id', $lec1->id)
            ->where('event_type', 'UNAUTHORIZED_ACCESS')
            ->count();

        $this->get('/admin/users')->assertForbidden()->assertSee('Access Denied');
        $this->get('/admin/courses')->assertForbidden()->assertSee('Access Denied');
        $this->get('/admin/security')->assertForbidden()->assertSee('Access Denied');

        $lecAfter = SecurityLog::where('user_id', $lec1->id)
            ->where('event_type', 'UNAUTHORIZED_ACCESS')
            ->where('severity', 'critical')
            ->count();
        $this->assertSame($lecBefore + 3, $lecAfter);
    }

    public function test_admin_provisioning_student_generates_sequential_code_email_and_auto_enrolls_by_programme(): void
    {
        $this->seed();
        $admin = $this->signInWithOtp('ADMIN001');

        $this->get('/admin/users')
            ->assertOk()
            ->assertSee('ADMIN001')
            ->assertSee('lg:flex-nowrap', false)
            ->assertSee('whitespace-nowrap', false)
            ->assertSee('Security &amp; IDS', false)
            ->assertSee('Manage Notices');

        $response = $this->post('/admin/users', [
            'name' => 'Farah Aziz',
            'role' => 'student',
            'programme' => 'BIT',
        ]);

        $response->assertRedirect('/admin/users');
        $response->assertSessionHas('status');
        $response->assertSessionHas('provisioned_user');

        $provisionedSession = session('provisioned_user');
        $activationCode = $provisionedSession['activation_code'] ?? '';
        $this->assertMatchesRegularExpression('/^ACT-\d{6}$/', $activationCode);

        $student = User::where('user_code', 'S26006')->firstOrFail();
        $this->assertSame('Farah Aziz', $student->name);
        $this->assertSame('s26006@edu.my', $student->email);
        $this->assertSame('pending', $student->status);
        $this->assertSame('student', $student->role);
        $this->assertSame('BIT', $student->programme);
        $this->assertNull($student->password_hash);
        $this->assertSame(hash('sha256', $activationCode), $student->activation_code_hash);

        $enrolledCodes = Enrollment::with('course')
            ->where('student_id', $student->id)
            ->get()
            ->pluck('course.course_code')
            ->sort()
            ->values()
            ->all();

        $this->assertSame(['BTIS2043', 'BTIS2073', 'MPU3183'], $enrolledCodes);

        $this->assertDatabaseHas('security_logs', [
            'user_id' => $admin->id,
            'event_type' => 'USER_PROVISIONED',
            'severity' => 'info',
        ]);

        // Verify sequential codes for lecturer and admin as well
        $provisioningService = app(UserProvisioningService::class);
        $lecResult = $provisioningService->provision([
            'name' => 'Dr. Nurul Huda',
            'role' => 'lecturer',
        ], $admin, '127.0.0.1');

        $this->assertSame('LEC003', $lecResult['user']->user_code);
        $this->assertSame('lec003@edu.my', $lecResult['user']->email);
        $this->assertNull($lecResult['user']->programme);

        $adminResult = $provisioningService->provision([
            'name' => 'Mr. Chong Wei',
            'role' => 'admin',
        ], $admin, '127.0.0.1');

        $this->assertSame('ADMIN002', $adminResult['user']->user_code);
        $this->assertSame('admin002@edu.my', $adminResult['user']->email);

        // Verify student can activate using the one-time activation code
        $this->post('/logout')->assertRedirect('/login');
        $this->post('/activate', [
            'user_code' => 'S26006',
            'email' => 's26006@edu.my',
            'activation_code' => $activationCode,
            'id_number' => '040505-10-1122',
            'phone' => '019-2233445',
            'password' => 'Campus#2026New',
            'password_confirmation' => 'Campus#2026New',
        ])->assertRedirect('/login');

        $student->refresh();
        $this->assertSame('active', $student->status);
    }

    public function test_admin_ban_immediately_deletes_user_db_sessions_and_unlock_clears_lockout(): void
    {
        $this->seed();

        // Sign in S26001 first to confirm active session row exists, then switch to ADMIN001
        $s1 = User::where('user_code', 'S26001')->firstOrFail();
        $s2 = User::where('user_code', 'S26002')->firstOrFail();

        DB::table('sessions')->insert([
            'id' => 's26001-active-session',
            'user_id' => $s1->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'CampusBrowser/1.0',
            'payload' => base64_encode(serialize([])),
            'last_activity' => now()->timestamp,
        ]);

        $admin = $this->signInWithOtp('ADMIN001');

        // Self-ban must be rejected
        $this->from('/admin/users')
            ->post("/admin/users/{$admin->id}/ban")
            ->assertRedirect('/admin/users')
            ->assertSessionHasErrors('user');
        $this->assertFalse((bool) $admin->fresh()->is_banned);

        // Non-numeric & missing user IDs return 404
        $this->post('/admin/users/abc/ban')->assertNotFound();
        $this->post('/admin/users/999999/ban')->assertNotFound();
        $this->post('/admin/users/999999/unban')->assertNotFound();
        $this->post('/admin/users/999999/unlock')->assertNotFound();

        // Ban S26001 and verify DB sessions are purged immediately
        $this->post("/admin/users/{$s1->id}/ban")
            ->assertRedirect('/admin/users')
            ->assertSessionHas('status');

        $s1->refresh();
        $this->assertTrue($s1->is_banned);
        $this->assertDatabaseMissing('sessions', ['user_id' => $s1->id]);
        $this->assertDatabaseHas('security_logs', [
            'user_id' => $admin->id,
            'event_type' => 'USER_BANNED',
        ]);

        // Unban S26001 and verify USER_UNBANNED logged
        $this->post("/admin/users/{$s1->id}/unban")
            ->assertRedirect('/admin/users')
            ->assertSessionHas('status');

        $s1->refresh();
        $this->assertFalse($s1->is_banned);
        $this->assertDatabaseHas('security_logs', [
            'user_id' => $admin->id,
            'event_type' => 'USER_UNBANNED',
            'severity' => 'info',
        ]);

        // Lock S26002, then unlock via admin endpoint
        $s2->update([
            'failed_attempts' => 5,
            'locked_until' => now()->addMinutes(5),
        ]);

        $this->post("/admin/users/{$s2->id}/unlock")
            ->assertRedirect('/admin/users')
            ->assertSessionHas('status');

        $s2->refresh();
        $this->assertSame(0, $s2->failed_attempts);
        $this->assertNull($s2->locked_until);
        $this->assertDatabaseHas('security_logs', [
            'user_id' => $s2->id,
            'event_type' => 'USER_UNLOCKED',
            'severity' => 'info',
        ]);

        // Also confirm an already-authenticated banned user's next request redirects to /login
        $this->post('/logout')->assertRedirect('/login');
        $this->signInWithOtp('S26001');
        $s1->update(['is_banned' => true]);
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_admin_course_creation_auto_enrolls_active_and_pending_students_and_validates_lecturer(): void
    {
        $this->seed();
        $admin = $this->signInWithOtp('ADMIN001');

        $lec2 = User::where('user_code', 'LEC002')->firstOrFail();
        $s1 = User::where('user_code', 'S26001')->firstOrFail();
        $s2 = User::where('user_code', 'S26002')->firstOrFail();
        $s3 = User::where('user_code', 'S26003')->firstOrFail();
        $s4 = User::where('user_code', 'S26004')->firstOrFail();
        $s5 = User::where('user_code', 'S26005')->firstOrFail();

        $this->get('/admin/courses')->assertOk()->assertSee('BTIS2073');

        $response = $this->post('/admin/courses', [
            'course_code' => ' btis2093 ',
            'course_name' => 'Penetration Testing and Incident Response',
            'programme' => 'BIT',
            'lecturer_id' => $lec2->id,
            'schedule_info' => 'Fri 14:00-17:00, Lab B301',
        ]);

        $response->assertRedirect('/admin/courses');
        $response->assertSessionHas('status');

        $course = Course::where('course_code', 'BTIS2093')->firstOrFail();
        $this->assertSame('BIT', $course->programme);
        $this->assertSame($lec2->id, $course->lecturer_id);

        // Active (S26001, S26002) and pending (S26004) BIT students auto-enrolled; BCS students excluded
        $this->assertDatabaseHas('enrollments', ['course_id' => $course->id, 'student_id' => $s1->id]);
        $this->assertDatabaseHas('enrollments', ['course_id' => $course->id, 'student_id' => $s2->id]);
        $this->assertDatabaseHas('enrollments', ['course_id' => $course->id, 'student_id' => $s4->id]);
        $this->assertDatabaseMissing('enrollments', ['course_id' => $course->id, 'student_id' => $s3->id]);
        $this->assertDatabaseMissing('enrollments', ['course_id' => $course->id, 'student_id' => $s5->id]);

        $this->assertDatabaseHas('security_logs', [
            'user_id' => $admin->id,
            'event_type' => 'COURSE_CREATED',
            'severity' => 'info',
        ]);

        // Duplicate course_code rejected (422 JSON + validation error)
        $this->postJson('/admin/courses', [
            'course_code' => 'btis2093',
            'course_name' => 'Duplicate Course',
            'programme' => 'BIT',
            'lecturer_id' => $lec2->id,
            'schedule_info' => 'Mon 08:00-10:00, Room C101',
        ])->assertUnprocessable()->assertJsonValidationErrors('course_code');

        // Passing a student ID as lecturer_id rejected (422)
        $this->postJson('/admin/courses', [
            'course_code' => 'BTIS2099',
            'course_name' => 'Invalid Lecturer Course',
            'programme' => 'BIT',
            'lecturer_id' => $s1->id,
            'schedule_info' => 'Mon 08:00-10:00, Room C101',
        ])->assertUnprocessable()->assertJsonValidationErrors('lecturer_id');

        // ALL programme course auto-enrolls both BIT and BCS active/pending students
        $this->post('/admin/courses', [
            'course_code' => 'MPU3193',
            'course_name' => 'Digital Forensics Ethics',
            'programme' => 'ALL',
            'lecturer_id' => $lec2->id,
            'schedule_info' => 'Wed 10:00-12:00, Hall A102',
        ])->assertRedirect('/admin/courses');

        $allCourse = Course::where('course_code', 'MPU3193')->firstOrFail();
        $this->assertDatabaseHas('enrollments', ['course_id' => $allCourse->id, 'student_id' => $s1->id]);
        $this->assertDatabaseHas('enrollments', ['course_id' => $allCourse->id, 'student_id' => $s3->id]);
        $this->assertDatabaseHas('enrollments', ['course_id' => $allCourse->id, 'student_id' => $s4->id]);
        $this->assertDatabaseHas('enrollments', ['course_id' => $allCourse->id, 'student_id' => $s5->id]);
    }

    public function test_admin_updating_course_schedule_and_lecturer_shifts_grading_access_immediately(): void
    {
        $this->seed();
        $admin = $this->signInWithOtp('ADMIN001');

        $btis2073 = Course::where('course_code', 'BTIS2073')->firstOrFail();
        $lec2 = User::where('user_code', 'LEC002')->firstOrFail();
        $s1 = User::where('user_code', 'S26001')->firstOrFail();

        $updateResponse = $this->patch("/admin/courses/{$btis2073->id}", [
            'lecturer_id' => $lec2->id,
            'schedule_info' => 'Thu 09:00-12:00, Lab B305',
            'course_code' => 'HACK9999',
            'programme' => 'ALL',
        ]);

        $updateResponse->assertRedirect('/admin/courses');
        $updateResponse->assertSessionHas('status');

        $btis2073->refresh();
        $this->assertSame($lec2->id, $btis2073->lecturer_id);
        $this->assertSame('Thu 09:00-12:00, Lab B305', $btis2073->schedule_info);
        $this->assertSame('BTIS2073', $btis2073->course_code);
        $this->assertSame('BIT', $btis2073->programme);

        $this->assertDatabaseHas('security_logs', [
            'user_id' => $admin->id,
            'event_type' => 'COURSE_UPDATED',
            'severity' => 'info',
        ]);

        // Array payloads on provisioning & course endpoints must return 422, never 500
        $this->postJson('/admin/users', [
            'name' => ['Bad Name'],
            'role' => ['student'],
            'programme' => ['BIT'],
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'role']);

        $this->postJson('/admin/courses', [
            'course_code' => ['BTIS3013'],
            'course_name' => ['Test Course'],
            'programme' => ['BIT'],
            'lecturer_id' => $lec2->id,
            'schedule_info' => ['Mon 10:00'],
        ])->assertUnprocessable()->assertJsonValidationErrors(['course_code', 'course_name', 'programme', 'schedule_info']);

        $this->patchJson("/admin/courses/{$btis2073->id}", [
            'lecturer_id' => $lec2->id,
            'schedule_info' => ['Tue 10:00'],
        ])->assertUnprocessable()->assertJsonValidationErrors('schedule_info');

        // LEC001 must immediately lose grading access (403)
        $this->post('/logout')->assertRedirect('/login');
        $this->signInWithOtp('LEC001');
        $this->get("/lecturer/courses/{$btis2073->id}/grades")->assertForbidden();
        $this->post("/lecturer/courses/{$btis2073->id}/grades/{$s1->id}", ['score' => 50])->assertForbidden();

        // LEC002 must immediately gain grading access
        $this->post('/logout')->assertRedirect('/login');
        $this->signInWithOtp('LEC002');
        $this->get("/lecturer/courses/{$btis2073->id}/grades")->assertOk()->assertSee('BTIS2073');
        $this->post("/lecturer/courses/{$btis2073->id}/grades/{$s1->id}", ['score' => 92])
            ->assertRedirect("/lecturer/courses/{$btis2073->id}/grades");
    }

    public function test_admin_announcements_crud_and_ids_dashboard_json_and_csv_export(): void
    {
        $this->seed();
        $admin = $this->signInWithOtp('ADMIN001');

        // Announcements CRUD
        $this->get('/admin/announcements')->assertOk()->assertSee('Mandatory 2FA Rollout');

        $this->post('/admin/announcements', [
            'title' => 'Scheduled Security Maintenance Window',
            'content' => 'Campus Portal will undergo security patching on Sunday from 02:00 to 04:00.',
        ])->assertRedirect('/admin/announcements')->assertSessionHas('status');

        $announcement = Announcement::where('title', 'Scheduled Security Maintenance Window')->firstOrFail();
        $this->assertSame($admin->id, $announcement->posted_by);
        $this->assertDatabaseHas('security_logs', [
            'user_id' => $admin->id,
            'event_type' => 'ANNOUNCEMENT_CREATED',
        ]);

        $this->patch("/admin/announcements/{$announcement->id}", [
            'title' => 'Updated Maintenance Window Notice',
            'content' => 'Maintenance window rescheduled to 03:00 to 04:30.',
        ])->assertRedirect('/admin/announcements')->assertSessionHas('status');

        $announcement->refresh();
        $this->assertSame('Updated Maintenance Window Notice', $announcement->title);
        $this->assertDatabaseHas('security_logs', [
            'user_id' => $admin->id,
            'event_type' => 'ANNOUNCEMENT_UPDATED',
        ]);

        $this->delete("/admin/announcements/{$announcement->id}")
            ->assertRedirect('/admin/announcements')
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);
        $this->assertDatabaseHas('security_logs', [
            'user_id' => $admin->id,
            'event_type' => 'ANNOUNCEMENT_DELETED',
        ]);

        // IDS Dashboard + IP Unlock + Filterable JSON + CSV export
        $ipLock = IpLockout::create([
            'ip_address' => '203.0.113.99',
            'failed_attempts' => 10,
            'locked_until' => now()->addMinutes(5),
        ]);

        $dashboardResponse = $this->get('/admin/security');
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee('203.0.113.99');
        $dashboardResponse->assertSee('LOGIN_FAIL');
        $this->assertStringNotContainsString('<script>', $dashboardResponse->getContent());

        $this->post("/admin/security/ip-lockouts/{$ipLock->id}/unlock")
            ->assertRedirect('/admin/security')
            ->assertSessionHas('status');

        $ipLock->refresh();
        $this->assertSame(0, $ipLock->failed_attempts);
        $this->assertNull($ipLock->locked_until);
        $this->assertDatabaseHas('security_logs', [
            'user_id' => $admin->id,
            'event_type' => 'IP_UNLOCKED',
        ]);

        // Filterable JSON logs endpoint
        $jsonResponse = $this->getJson('/admin/security/logs?severity=warning&event_type=LOGIN_FAIL&ip_address=192.168.1.45');
        $jsonResponse->assertOk();
        $jsonResponse->assertJsonStructure(['logs']);
        $logs = $jsonResponse->json('logs');
        $this->assertNotEmpty($logs);
        foreach ($logs as $row) {
            $this->assertSame('warning', $row['severity']);
            $this->assertSame('LOGIN_FAIL', $row['event_type']);
            $this->assertSame('192.168.1.45', $row['ip_address']);
        }

        // Streamed CSV export with filter
        $csvResponse = $this->get('/admin/security/export?severity=warning');
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', (string) $csvResponse->headers->get('Content-Disposition'));

        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('Timestamp', $csvContent);
        $this->assertStringContainsString('LOGIN_FAIL', $csvContent);
        $this->assertStringContainsString('192.168.1.45', $csvContent);
        $this->assertStringNotContainsString('LOGIN_SUCCESS', $csvContent);
    }

    public function test_security_dashboard_array_query_params_and_csv_leading_whitespace_formula_sanitization(): void
    {
        $this->seed();
        $admin = $this->signInWithOtp('ADMIN001');

        SecurityLog::create([
            'user_id' => $admin->id,
            'event_type' => 'AUDIT_TEST',
            'severity' => 'warning',
            'ip_address' => '127.0.0.1',
            'detail' => ' =CMD()',
        ]);

        // Array query parameters must be ignored gracefully without returning 500
        $this->get('/admin/security?severity[]=critical&event_type[]=LOGIN_FAIL&ip_address[]=127.0.0.1')
            ->assertOk();

        $this->getJson('/admin/security/logs?severity[]=critical')
            ->assertOk()
            ->assertJsonStructure(['logs']);

        $csvResponse = $this->get('/admin/security/export?event_type=AUDIT_TEST');
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString("' =CMD()", $csvContent);
    }

    public function test_security_logs_polling_is_passive_and_returns_401_json_on_idle_timeout(): void
    {
        $this->seed();
        $this->signInWithOtp('ADMIN001');

        $initialLastActivity = session('last_activity');
        $this->assertNotNull($initialLastActivity);

        // Travel 5 minutes (less than default 15 minute timeout) and poll /admin/security/logs
        $this->travel(5)->minutes();

        $this->getJson('/admin/security/logs')
            ->assertOk()
            ->assertJsonStructure(['logs']);

        // Passive polling must NOT extend last_activity
        $this->assertSame($initialLastActivity, session('last_activity'));

        // Travel past the remaining idle timeout from initialLastActivity
        $idleMinutes = (int) config('security.idle_timeout_minutes', 15);
        $this->travel($idleMinutes)->minutes();

        $this->getJson('/admin/security/logs')
            ->assertStatus(401)
            ->assertJson([
                'message' => 'Your session expired due to inactivity. Please sign in again.',
            ]);

        $this->assertGuest();
    }

    public function test_admin_can_reissue_activation_code_for_pending_user_with_no_store_cache_and_old_code_invalidated(): void
    {
        $this->seed();
        $admin = $this->signInWithOtp('ADMIN001');

        $s4 = User::where('user_code', 'S26004')->firstOrFail();
        $s5 = User::where('user_code', 'S26005')->firstOrFail();
        $s1 = User::where('user_code', 'S26001')->firstOrFail();

        // Active user cannot have activation code reissued
        $this->from('/admin/users')
            ->post("/admin/users/{$s1->id}/reissue-activation")
            ->assertRedirect('/admin/users')
            ->assertSessionHasErrors('user');

        // Banned pending user cannot have activation code reissued
        $s5->update(['is_banned' => true]);
        $this->from('/admin/users')
            ->post("/admin/users/{$s5->id}/reissue-activation")
            ->assertRedirect('/admin/users')
            ->assertSessionHasErrors('user');

        // Reissuing for pending S26004 generates a new code, logs event, and sets Cache-Control: no-store on render
        $reissueResponse = $this->post("/admin/users/{$s4->id}/reissue-activation");
        $reissueResponse->assertRedirect('/admin/users');
        $reissueResponse->assertSessionHas('provisioned_user');

        $newCode = session('provisioned_user')['activation_code'] ?? '';
        $this->assertMatchesRegularExpression('/^ACT-\d{6}$/', $newCode);
        $this->assertNotSame('ACT-26004', $newCode);

        $usersPage = $this->get('/admin/users');
        $usersPage->assertOk();
        $usersPage->assertSee($newCode);
        $this->assertStringContainsString('no-store', strtolower((string) $usersPage->headers->get('Cache-Control')));

        // Refreshing /admin/users no longer displays the one-time activation code
        $refreshedPage = $this->get('/admin/users');
        $refreshedPage->assertOk();
        $refreshedPage->assertDontSee($newCode);

        $this->assertDatabaseHas('security_logs', [
            'user_id' => $admin->id,
            'event_type' => 'ACTIVATION_CODE_REISSUED',
            'severity' => 'info',
        ]);

        // Old ACT-26004 is rejected; new reissued code activates S26004
        $this->post('/logout')->assertRedirect('/login');
        $this->from('/activate')->post('/activate', [
            'user_code' => 'S26004',
            'email' => 's26004@edu.my',
            'activation_code' => 'ACT-26004',
            'id_number' => '040101-14-5678',
            'phone' => '019-8765432',
            'password' => 'Campus#2026Safe',
            'password_confirmation' => 'Campus#2026Safe',
        ])->assertRedirect('/activate')->assertSessionHasErrors('activation_code');

        $this->post('/activate', [
            'user_code' => 'S26004',
            'email' => 's26004@edu.my',
            'activation_code' => $newCode,
            'id_number' => '040101-14-5678',
            'phone' => '019-8765432',
            'password' => 'Campus#2026Safe',
            'password_confirmation' => 'Campus#2026Safe',
        ])->assertRedirect('/login');

        $this->assertSame('active', $s4->fresh()->status);
    }

    public function test_security_dashboard_paginates_alerts_and_audit_logs_at_ten_per_page_with_polling_and_full_csv_export(): void
    {
        $this->seed();
        $admin = $this->signInWithOtp('ADMIN001');

        SecurityLog::query()->delete();

        for ($i = 1; $i <= 15; $i++) {
            $seq = str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            SecurityLog::create([
                'user_id' => $admin->id,
                'event_type' => 'PAGINATION_ALERT',
                'severity' => 'warning',
                'ip_address' => '10.0.0.10',
                'detail' => "ALERT-SEQ-{$seq}",
            ]);
        }

        for ($i = 1; $i <= 15; $i++) {
            $seq = str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            SecurityLog::create([
                'user_id' => $admin->id,
                'event_type' => 'PAGINATION_INFO',
                'severity' => 'info',
                'ip_address' => '10.0.0.20',
                'detail' => "INFO-SEQ-{$seq}",
            ]);
        }

        // Page 1 shows only the 10 newest alerts and 10 newest audit logs
        $pageOne = $this->get('/admin/security')->assertOk();
        $pageOne->assertSee('ALERT-SEQ-015');
        $pageOne->assertSee('ALERT-SEQ-006');
        $pageOne->assertDontSee('ALERT-SEQ-005');
        $pageOne->assertSee('INFO-SEQ-015');
        $pageOne->assertSee('INFO-SEQ-006');
        $pageOne->assertDontSee('INFO-SEQ-005');
        $pageOne->assertSee('alerts_page=2');
        $pageOne->assertSee('logs_page=2');

        // Paging alerts_page=2 leaves logs on page 1
        $alertsPageTwo = $this->get('/admin/security?alerts_page=2')->assertOk();
        $alertsPageTwo->assertSee('ALERT-SEQ-005');
        $alertsPageTwo->assertSee('ALERT-SEQ-001');
        $alertsPageTwo->assertDontSee('ALERT-SEQ-015');
        $alertsPageTwo->assertSee('INFO-SEQ-015');
        $alertsPageTwo->assertDontSee('INFO-SEQ-005');

        // Paging logs_page=2 with active filter preserves filter in pagination links
        $logsPageTwo = $this->get('/admin/security?severity=info&logs_page=2')->assertOk();
        $logsPageTwo->assertSee('INFO-SEQ-005');
        $logsPageTwo->assertSee('INFO-SEQ-001');
        $logsPageTwo->assertDontSee('INFO-SEQ-015');
        $logsPageTwo->assertSee('severity=info');

        // JSON polling endpoint honors logs_page and returns 10 items + pagination metadata
        $jsonPageTwo = $this->getJson('/admin/security/logs?logs_page=2')->assertOk();
        $jsonPageTwo->assertJsonPath('pagination.current_page', 2);
        $jsonPageTwo->assertJsonPath('pagination.last_page', 3);
        $jsonPageTwo->assertJsonPath('pagination.per_page', 10);
        $jsonPageTwo->assertJsonPath('pagination.total', 30);
        $this->assertCount(10, $jsonPageTwo->json('logs'));
        $this->assertSame('INFO-SEQ-005', $jsonPageTwo->json('logs.0.detail'));

        // Malformed array or out-of-range page params fail gracefully and preserve pagination recovery links
        $this->get('/admin/security?alerts_page[]=bad&logs_page=999')
            ->assertOk()
            ->assertSee('logs_page=1');
        $this->get('/admin/security?alerts_page=999&logs_page=-5')
            ->assertOk()
            ->assertSee('alerts_page=1');
        $this->get('/admin/security?alerts_page=2&logs_page=2')
            ->assertOk()
            ->assertSee('ALERT-SEQ-005')
            ->assertSee('INFO-SEQ-005');
        $this->getJson('/admin/security/logs?logs_page[]=bad')
            ->assertOk()
            ->assertJsonPath('pagination.current_page', 1);

        // Accessible pagination labels and wrapping classes
        $pageOne->assertSee('aria-label="Previous page"', false);
        $pageOne->assertSee('aria-label="Next page"', false);
        $pageOne->assertSee('flex-wrap', false);
        $pageOne->assertDontSee('aria-label="&amp;laquo;', false);
        $pageOne->assertDontSee('aria-label="Next &amp;raquo;', false);

        // CSV export still streams all 15 filtered rows regardless of pagination
        $csvContent = $this->get('/admin/security/export?severity=info')->assertOk()->streamedContent();
        $this->assertStringContainsString('INFO-SEQ-015', $csvContent);
        $this->assertStringContainsString('INFO-SEQ-001', $csvContent);

        // Filter bar keeps all 3 buttons on a single horizontal row at lg+ and JS forwards logs_page
        $pageOne->assertSee('lg:col-span-5', false);
        $pageOne->assertSee('whitespace-nowrap', false);
        $js = file_get_contents(resource_path('js/app.js'));
        $this->assertIsString($js);
        $this->assertStringContainsString('logs_page', $js);
    }

    public function test_admin_security_logs_and_lockouts_display_malaysia_time_while_storing_utc(): void
    {
        $this->seed();
        $admin = $this->signInWithOtp('ADMIN001');

        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('Asia/Kuala_Lumpur', config('app.display_timezone'));

        SecurityLog::query()->delete();

        $utcCreatedAt = CarbonImmutable::create(2026, 12, 4, 5, 30, 15, 'UTC');
        $log = new SecurityLog([
            'user_id' => $admin->id,
            'event_type' => 'TIMEZONE_CHECK',
            'severity' => 'warning',
            'ip_address' => '10.10.10.10',
            'detail' => 'Verify UTC to MYT display conversion.',
        ]);
        $log->created_at = $utcCreatedAt;
        $log->save();

        $utcLockedUntil = CarbonImmutable::now('UTC')->addMinutes(10)->startOfSecond();
        $expectedLockedDisplay = $utcLockedUntil->setTimezone('Asia/Kuala_Lumpur')->format('Y-m-d H:i:s P');

        $student = User::where('user_code', 'S26001')->firstOrFail();
        $student->update(['locked_until' => $utcLockedUntil]);

        $ipLock = IpLockout::create([
            'ip_address' => '203.0.113.77',
            'failed_attempts' => 10,
            'locked_until' => $utcLockedUntil,
        ]);

        // Blade dashboard renders Malaysia time (+08:00) for logs, alerts, and lockouts
        $dashboard = $this->get('/admin/security')->assertOk();
        $dashboard->assertSee('2026-12-04 13:30:15 +08:00');
        $dashboard->assertSee($expectedLockedDisplay);

        // Admin users page renders Malaysia time (+08:00) for account lockouts
        $this->get('/admin/users')
            ->assertOk()
            ->assertSee("Locked until {$expectedLockedDisplay}");

        // JSON polling endpoint returns +08:00 ISO-8601 and display string
        $json = $this->getJson('/admin/security/logs?event_type=TIMEZONE_CHECK')->assertOk();
        $json->assertJsonPath('logs.0.created_at', '2026-12-04T13:30:15+08:00');
        $json->assertJsonPath('logs.0.created_at_display', '2026-12-04 13:30:15 +08:00');

        // CSV export uses +08:00 ISO-8601
        $csv = $this->get('/admin/security/export?event_type=TIMEZONE_CHECK')->assertOk()->streamedContent();
        $this->assertStringContainsString('2026-12-04T13:30:15+08:00', $csv);

        // Raw DB timestamp remains UTC
        $rawCreatedAt = DB::table('security_logs')->where('id', $log->id)->value('created_at');
        $this->assertSame('2026-12-04 05:30:15', $rawCreatedAt);
        $this->assertNotNull($ipLock->id);

        // Mock inbox also renders Malaysia time (+08:00)
        $mockEmail = MockEmail::where('user_id', $admin->id)->latest('id')->firstOrFail();
        $mockEmail->created_at = $utcCreatedAt;
        $mockEmail->save();

        $this->get('/mock-inbox')
            ->assertOk()
            ->assertSee('2026-12-04 13:30:15 +08:00');
    }
}
