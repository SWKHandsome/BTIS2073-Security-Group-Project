<?php

namespace Tests\Feature;

use App\Models\IpLockout;
use App\Models\User;
use App\Services\FieldEncryptionService;
use App\Services\LockoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ActivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_student_can_activate_with_trimmed_uppercase_code_and_paired_email(): void
    {
        $this->seed();

        $this->get('/activate')->assertOk();

        $response = $this->post('/activate', [
            'user_code' => ' s26004 ',
            'email' => 'S26004@EDU.MY',
            'activation_code' => 'ACT-26004',
            'id_number' => '040101-14-5678',
            'phone' => '019-8765432',
            'password' => 'Campus#2026Safe',
            'password_confirmation' => 'Campus#2026Safe',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('status');

        $student = User::where('user_code', 'S26004')->firstOrFail();
        $this->assertSame('active', $student->status);
        $this->assertNull($student->activation_code_hash);
        $this->assertNotNull($student->password_hash);
        $this->assertStringStartsWith('$argon2id$', $student->password_hash);
        $this->assertTrue(Hash::check('Campus#2026Safe', $student->password_hash));

        $this->assertNotSame('040101-14-5678', $student->id_number_encrypted);
        $this->assertNotSame('019-8765432', $student->phone_encrypted);

        $idPayload = json_decode((string) $student->id_number_encrypted, true);
        $phonePayload = json_decode((string) $student->phone_encrypted, true);
        $this->assertIsArray($idPayload);
        $this->assertArrayHasKey('iv', $idPayload);
        $this->assertArrayHasKey('tag', $idPayload);
        $this->assertArrayHasKey('ciphertext', $idPayload);
        $this->assertIsArray($phonePayload);
        $this->assertArrayHasKey('iv', $phonePayload);
        $this->assertArrayHasKey('tag', $phonePayload);
        $this->assertArrayHasKey('ciphertext', $phonePayload);

        $encryption = app(FieldEncryptionService::class);
        $this->assertSame('040101-14-5678', $encryption->decrypt($student->id_number_encrypted));
        $this->assertSame('019-8765432', $encryption->decrypt($student->phone_encrypted));

        $this->assertDatabaseHas('security_logs', [
            'user_id' => $student->id,
            'event_type' => 'ACCOUNT_ACTIVATED',
            'severity' => 'info',
        ]);
    }

    public function test_wrong_activation_code_fails_and_logs_activation_fail(): void
    {
        $this->seed();
        $student = User::where('user_code', 'S26004')->firstOrFail();

        $response = $this->from('/activate')->post('/activate', [
            'user_code' => 'S26004',
            'email' => 's26004@edu.my',
            'activation_code' => 'WRONG-CODE',
            'id_number' => '040101-14-5678',
            'phone' => '019-8765432',
            'password' => 'Campus#2026Safe',
            'password_confirmation' => 'Campus#2026Safe',
        ]);

        $response->assertRedirect('/activate');
        $response->assertSessionHasErrors();

        $student->refresh();
        $this->assertSame('pending', $student->status);
        $this->assertNull($student->password_hash);
        $this->assertNotNull($student->activation_code_hash);

        $this->assertDatabaseHas('security_logs', [
            'user_id' => $student->id,
            'event_type' => 'ACTIVATION_FAIL',
            'severity' => 'warning',
        ]);

        $lockout = IpLockout::where('ip_address', '127.0.0.1')->firstOrFail();
        $this->assertSame(1, $lockout->failed_attempts);
    }

    public function test_already_active_or_banned_account_cannot_be_hijacked_via_activate(): void
    {
        $this->seed();

        $activeStudent = User::where('user_code', 'S26001')->firstOrFail();
        $originalPasswordHash = $activeStudent->password_hash;
        $originalIdEncrypted = $activeStudent->id_number_encrypted;
        $originalPhoneEncrypted = $activeStudent->phone_encrypted;

        $activeAttempt = $this->from('/activate')->post('/activate', [
            'user_code' => 'S26001',
            'email' => 's26001@edu.my',
            'activation_code' => 'ANY-CODE',
            'id_number' => '999999-99-9999',
            'phone' => '010-0000000',
            'password' => 'Attacker#2026Pass',
            'password_confirmation' => 'Attacker#2026Pass',
        ]);

        $activeAttempt->assertRedirect('/activate');
        $activeAttempt->assertSessionHasErrors();

        $activeStudent->refresh();
        $this->assertSame('active', $activeStudent->status);
        $this->assertSame($originalPasswordHash, $activeStudent->password_hash);
        $this->assertSame($originalIdEncrypted, $activeStudent->id_number_encrypted);
        $this->assertSame($originalPhoneEncrypted, $activeStudent->phone_encrypted);

        $this->assertDatabaseHas('security_logs', [
            'user_id' => $activeStudent->id,
            'event_type' => 'ACTIVATION_FAIL',
        ]);

        $bannedStudent = User::create([
            'user_code' => 'S26099',
            'name' => 'Banned Pending Student',
            'email' => 's26099@edu.my',
            'password_hash' => null,
            'activation_code_hash' => hash('sha256', 'ACT-26099'),
            'status' => 'pending',
            'role' => 'student',
            'programme' => 'BIT',
            'is_banned' => true,
        ]);

        $bannedAttempt = $this->from('/activate')->post('/activate', [
            'user_code' => 'S26099',
            'email' => 's26099@edu.my',
            'activation_code' => 'ACT-26099',
            'id_number' => '040202-14-1111',
            'phone' => '011-2233445',
            'password' => 'Campus#2026Safe',
            'password_confirmation' => 'Campus#2026Safe',
        ]);

        $bannedAttempt->assertRedirect('/activate');
        $bannedAttempt->assertSessionHasErrors();

        $bannedStudent->refresh();
        $this->assertSame('pending', $bannedStudent->status);
        $this->assertNull($bannedStudent->password_hash);
        $this->assertNull($bannedStudent->id_number_encrypted);
        $this->assertNull($bannedStudent->phone_encrypted);

        $this->assertDatabaseHas('security_logs', [
            'user_id' => $bannedStudent->id,
            'event_type' => 'ACTIVATION_FAIL',
        ]);
    }

    public function test_weak_password_is_rejected_on_activation(): void
    {
        $this->seed();
        $student = User::where('user_code', 'S26004')->firstOrFail();

        $response = $this->from('/activate')->post('/activate', [
            'user_code' => 'S26004',
            'email' => 's26004@edu.my',
            'activation_code' => 'ACT-26004',
            'id_number' => '040101-14-5678',
            'phone' => '019-8765432',
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ]);

        $response->assertRedirect('/activate');
        $response->assertSessionHasErrors('password');

        $errorMessage = session('errors')->first('password');
        $this->assertSame('The password must be at least 10 characters.', $errorMessage);

        $student->refresh();
        $this->assertSame('pending', $student->status);
        $this->assertNull($student->password_hash);

        $containsCodeResponse = $this->from('/activate')->post('/activate', [
            'user_code' => 'S26004',
            'email' => 's26004@edu.my',
            'activation_code' => 'ACT-26004',
            'id_number' => '040101-14-5678',
            'phone' => '019-8765432',
            'password' => 'Campus@S26004!',
            'password_confirmation' => 'Campus@S26004!',
        ]);

        $containsCodeResponse->assertSessionHasErrors('password');
        $this->assertSame(
            'The password must not contain your user code.',
            session('errors')->first('password')
        );
    }

    public function test_ip_lockout_blocks_activation_and_resets_after_expiry(): void
    {
        $this->seed();
        $maxAttempts = (int) config('security.ip_max_attempts', 10);
        $lockoutMinutes = (int) config('security.lockout_minutes', 5);

        for ($i = 0; $i < $maxAttempts; $i++) {
            $this->from('/activate')->post('/activate', [
                'user_code' => 'S26004',
                'email' => 's26004@edu.my',
                'activation_code' => 'WRONG-CODE',
                'id_number' => '040101-14-5678',
                'phone' => '019-8765432',
                'password' => 'Campus#2026Safe',
                'password_confirmation' => 'Campus#2026Safe',
            ])->assertSessionHasErrors();
        }

        $lockoutService = app(LockoutService::class);
        $this->assertTrue($lockoutService->isIpLocked('127.0.0.1'));

        $this->assertDatabaseHas('security_logs', [
            'event_type' => 'IP_LOCKED',
        ]);

        // Even valid activation credentials are blocked while IP is locked
        $blockedResponse = $this->from('/activate')->post('/activate', [
            'user_code' => 'S26004',
            'email' => 's26004@edu.my',
            'activation_code' => 'ACT-26004',
            'id_number' => '040101-14-5678',
            'phone' => '019-8765432',
            'password' => 'Campus#2026Safe',
            'password_confirmation' => 'Campus#2026Safe',
        ]);
        $blockedResponse->assertSessionHasErrors();

        $student = User::where('user_code', 'S26004')->firstOrFail();
        $this->assertSame('pending', $student->status);

        // Travel past lockout expiry and verify clean reset
        $this->travel($lockoutMinutes + 1)->minutes();

        $this->assertFalse($lockoutService->isIpLocked('127.0.0.1'));

        $lockoutRow = IpLockout::where('ip_address', '127.0.0.1')->firstOrFail();
        $this->assertSame(0, $lockoutRow->failed_attempts);
        $this->assertNull($lockoutRow->locked_until);

        $this->post('/activate', [
            'user_code' => 'S26004',
            'email' => 's26004@edu.my',
            'activation_code' => 'ACT-26004',
            'id_number' => '040101-14-5678',
            'phone' => '019-8765432',
            'password' => 'Campus#2026Safe',
            'password_confirmation' => 'Campus#2026Safe',
        ])->assertRedirect('/login');

        $student->refresh();
        $this->assertSame('active', $student->status);
    }

    public function test_concurrent_post_lock_rejection_persists_audit_log_and_ip_failure(): void
    {
        $this->seed();
        $student = User::where('user_code', 'S26004')->firstOrFail();

        $simulatedConcurrentUpdate = false;
        User::retrieved(function (User $retrieved) use (&$simulatedConcurrentUpdate): void {
            if (! $simulatedConcurrentUpdate && $retrieved->user_code === 'S26004') {
                $simulatedConcurrentUpdate = true;

                // Simulate a concurrent activation committing between initial lookup and lockForUpdate().
                DB::table('users')
                    ->where('id', $retrieved->id)
                    ->update([
                        'status' => 'active',
                        'activation_code_hash' => null,
                    ]);
            }
        });

        try {
            $response = $this->from('/activate')->post('/activate', [
                'user_code' => 'S26004',
                'email' => 's26004@edu.my',
                'activation_code' => 'ACT-26004',
                'id_number' => '040101-14-5678',
                'phone' => '019-8765432',
                'password' => 'Campus#2026Safe',
                'password_confirmation' => 'Campus#2026Safe',
            ]);
        } finally {
            User::flushEventListeners();
        }

        $this->assertTrue($simulatedConcurrentUpdate);
        $response->assertRedirect('/activate');
        $response->assertSessionHasErrors('activation_code');

        $this->assertDatabaseHas('security_logs', [
            'user_id' => $student->id,
            'event_type' => 'ACTIVATION_FAIL',
            'severity' => 'warning',
        ]);

        $lockout = IpLockout::where('ip_address', '127.0.0.1')->firstOrFail();
        $this->assertSame(1, $lockout->failed_attempts);
    }

    public function test_array_payload_on_activate_returns_validation_error_instead_of_500(): void
    {
        $this->seed();

        $response = $this->from('/activate')->post('/activate', [
            'user_code' => ['S26004'],
            'email' => ['s26004@edu.my'],
            'activation_code' => ['ACT-26004'],
            'id_number' => '040101-14-5678',
            'phone' => '019-8765432',
            'password' => 'Campus#2026Safe',
            'password_confirmation' => 'Campus#2026Safe',
        ]);

        $response->assertRedirect('/activate');
        $response->assertSessionHasErrors(['user_code', 'email', 'activation_code']);

        $jsonResponse = $this->postJson('/activate', [
            'user_code' => ['S26004'],
            'email' => 's26004@edu.my',
            'activation_code' => 'ACT-26004',
            'id_number' => '040101-14-5678',
            'phone' => '019-8765432',
            'password' => 'Campus#2026Safe',
            'password_confirmation' => 'Campus#2026Safe',
        ]);

        $jsonResponse->assertUnprocessable()->assertJsonValidationErrors('user_code');
    }

    public function test_probing_activate_with_bad_code_and_weak_password_logs_fail_and_increments_ip_lockout(): void
    {
        $this->seed();
        $student = User::where('user_code', 'S26004')->firstOrFail();

        $response = $this->from('/activate')->post('/activate', [
            'user_code' => 'S26004',
            'email' => 's26004@edu.my',
            'activation_code' => 'WRONG-CODE',
            'id_number' => '040101-14-5678',
            'phone' => '019-8765432',
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ]);

        $response->assertRedirect('/activate');
        $response->assertSessionHasErrors('activation_code');

        $this->assertDatabaseHas('security_logs', [
            'user_id' => $student->id,
            'event_type' => 'ACTIVATION_FAIL',
            'severity' => 'warning',
        ]);

        $lockout = IpLockout::where('ip_address', '127.0.0.1')->firstOrFail();
        $this->assertSame(1, $lockout->failed_attempts);
    }

    public function test_pending_login_redirect_binds_and_locks_user_code_and_email_on_activate(): void
    {
        $this->seed();
        $s4 = User::where('user_code', 'S26004')->firstOrFail();
        $s5 = User::where('user_code', 'S26005')->firstOrFail();

        $loginRedirect = $this->post('/login', [
            'identifier' => 'S26004',
            'password' => 'anything',
        ]);
        $loginRedirect->assertRedirect('/activate');
        $loginRedirect->assertSessionHas('pending_activation_user_id', $s4->id);

        $activatePage = $this->get('/activate');
        $activatePage->assertOk();
        $activatePage->assertSee('S26004');
        $activatePage->assertSee('s26004@edu.my');
        $activatePage->assertDontSee('name="user_code"', false);
        $activatePage->assertDontSee('name="email"', false);

        // Tampered user_code/email in POST payload must be ignored; S26004 is enforced and S26005 stays pending
        $this->from('/activate')->post('/activate', [
            'user_code' => 'S26005',
            'email' => 's26005@edu.my',
            'activation_code' => 'ACT-26005',
            'id_number' => '040101-14-5678',
            'phone' => '019-8765432',
            'password' => 'Campus#2026Safe',
            'password_confirmation' => 'Campus#2026Safe',
        ])->assertRedirect('/activate')->assertSessionHasErrors('activation_code');

        $this->assertSame('pending', $s4->fresh()->status);
        $this->assertSame('pending', $s5->fresh()->status);

        // Valid activation with S26004's activation code succeeds without user_code/email in POST body
        $this->post('/activate', [
            'activation_code' => 'ACT-26004',
            'id_number' => '040101-14-5678',
            'phone' => '019-8765432',
            'password' => 'Campus#2026Safe',
            'password_confirmation' => 'Campus#2026Safe',
        ])->assertRedirect('/login')->assertSessionMissing('pending_activation_user_id');

        $this->assertSame('active', $s4->fresh()->status);

        // Visiting /login?switch=1 clears any pending activation session binding
        $this->post('/login', [
            'identifier' => 'S26005',
            'password' => 'anything',
        ])->assertRedirect('/activate')->assertSessionHas('pending_activation_user_id', $s5->id);

        $this->get('/login?switch=1')->assertOk()->assertSessionMissing('pending_activation_user_id');
    }

    public function test_concurrent_reissue_between_lookup_and_lock_rejects_stale_activation_code(): void
    {
        $this->seed();
        $student = User::where('user_code', 'S26004')->firstOrFail();
        $reissuedHash = hash('sha256', 'ACT-999999');

        $simulatedReissue = false;
        User::retrieved(function (User $retrieved) use (&$simulatedReissue, $reissuedHash): void {
            if (! $simulatedReissue && $retrieved->user_code === 'S26004') {
                $simulatedReissue = true;

                // Simulate an admin reissuing the activation code between initial lookup and lockForUpdate().
                DB::table('users')
                    ->where('id', $retrieved->id)
                    ->update([
                        'activation_code_hash' => $reissuedHash,
                    ]);
            }
        });

        try {
            $response = $this->from('/activate')->post('/activate', [
                'user_code' => 'S26004',
                'email' => 's26004@edu.my',
                'activation_code' => 'ACT-26004',
                'id_number' => '040101-14-5678',
                'phone' => '019-8765432',
                'password' => 'Campus#2026Safe',
                'password_confirmation' => 'Campus#2026Safe',
            ]);
        } finally {
            User::flushEventListeners();
        }

        $this->assertTrue($simulatedReissue);
        $response->assertRedirect('/activate');
        $response->assertSessionHasErrors('activation_code');

        $student->refresh();
        $this->assertSame('pending', $student->status);
        $this->assertSame($reissuedHash, $student->activation_code_hash);
        $this->assertNull($student->password_hash);

        $this->assertDatabaseHas('security_logs', [
            'user_id' => $student->id,
            'event_type' => 'ACTIVATION_FAIL',
            'severity' => 'warning',
        ]);

        $lockout = IpLockout::where('ip_address', '127.0.0.1')->firstOrFail();
        $this->assertSame(1, $lockout->failed_attempts);
    }
}
