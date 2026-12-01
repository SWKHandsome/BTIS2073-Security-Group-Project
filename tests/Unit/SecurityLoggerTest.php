<?php

namespace Tests\Unit;

use App\Models\SecurityLog;
use App\Models\User;
use App\Services\SecurityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityLoggerTest extends TestCase
{
    use RefreshDatabase;

    public function test_logs_security_event_with_and_without_user(): void
    {
        $logger = app(SecurityLogger::class);

        $user = User::create([
            'user_code' => 'S26999',
            'name' => 'Test Student',
            'email' => 's26999@edu.my',
            'status' => 'active',
            'role' => 'student',
            'programme' => 'BIT',
        ]);

        $entryWithUser = $logger->log(
            'LOGIN_SUCCESS',
            'info',
            $user->id,
            '127.0.0.1',
            'Authenticated via 2FA OTP.'
        );

        $this->assertInstanceOf(SecurityLog::class, $entryWithUser);
        $this->assertDatabaseHas('security_logs', [
            'id' => $entryWithUser->id,
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'event_type' => 'LOGIN_SUCCESS',
            'severity' => 'info',
            'detail' => 'Authenticated via 2FA OTP.',
        ]);
        $this->assertNotNull($entryWithUser->created_at);

        $entryAnonymous = $logger->log(
            'LOGIN_FAIL',
            'warning',
            null,
            '10.0.0.5',
            'Unknown user code.'
        );

        $this->assertNull($entryAnonymous->user_id);
        $this->assertDatabaseHas('security_logs', [
            'id' => $entryAnonymous->id,
            'user_id' => null,
            'ip_address' => '10.0.0.5',
            'event_type' => 'LOGIN_FAIL',
            'severity' => 'warning',
            'detail' => 'Unknown user code.',
        ]);
    }
}
