<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Grade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_expected_accounts_courses_hashes_and_encrypted_pii(): void
    {
        $this->seed();

        $admin = User::where('user_code', 'ADMIN001')->firstOrFail();
        $lec1 = User::where('user_code', 'LEC001')->firstOrFail();
        $s1 = User::where('user_code', 'S26001')->firstOrFail();
        $s4 = User::where('user_code', 'S26004')->firstOrFail();
        $s5 = User::where('user_code', 'S26005')->firstOrFail();

        $this->assertSame('admin001@edu.my', $admin->email);
        $this->assertSame('password_hash', $admin->getAuthPasswordName());
        $this->assertStringStartsWith('$argon2id$', $admin->password_hash);
        $this->assertTrue(Hash::check('Campus@2026!', $admin->password_hash));

        $this->assertNotEquals('020514-01-1234', $s1->id_number_encrypted);
        $decodedPii = json_decode((string) $s1->id_number_encrypted, true);
        $this->assertIsArray($decodedPii);
        $this->assertArrayHasKey('iv', $decodedPii);
        $this->assertArrayHasKey('tag', $decodedPii);
        $this->assertArrayHasKey('ciphertext', $decodedPii);

        $this->assertSame('pending', $s4->status);
        $this->assertNull($s4->password_hash);
        $this->assertSame(hash('sha256', 'ACT-26004'), $s4->activation_code_hash);
        $this->assertCount(3, $s4->enrollments);

        $this->assertSame('pending', $s5->status);
        $this->assertSame('BCS', $s5->programme);
        $this->assertSame(hash('sha256', 'ACT-26005'), $s5->activation_code_hash);
        $this->assertCount(3, $s5->enrollments);

        $this->assertDatabaseCount('users', 8);
        $this->assertDatabaseCount('courses', 5);
        $this->assertDatabaseCount('grades', 4);
        $this->assertDatabaseCount('announcements', 2);

        $this->assertCount(3, $lec1->coursesTaught);

        $btis2073 = Course::where('course_code', 'BTIS2073')->firstOrFail();
        $this->assertSame('LEC001', $btis2073->lecturer->user_code);
        $this->assertCount(3, $btis2073->enrollments); // S26001, S26002, S26004

        $grade = Grade::where('student_id', $s1->id)
            ->where('course_id', $btis2073->id)
            ->firstOrFail();
        $this->assertSame('S26001', $grade->student->user_code);
        $this->assertSame('BTIS2073', $grade->course->course_code);
        $this->assertSame(86, (int) $grade->score);
        $this->assertSame('A', $grade->grade_letter);

        $this->assertSame(15, config('security.idle_timeout_minutes'));
        $this->assertSame(5, config('security.account_max_attempts'));
        $this->assertSame(10, config('security.ip_max_attempts'));
        $this->assertSame(5, config('security.lockout_minutes'));
        $this->assertStringStartsWith('base64:', (string) config('security.data_encryption_key'));
    }
}
