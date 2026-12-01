<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\SecurityLog;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with the English demo dataset.
     */
    public function run(): void
    {
        $demoPasswordHash = Hash::driver('argon2id')->make('Campus@2026!');

        $admin = User::create([
            'user_code' => 'ADMIN001',
            'name' => 'Dr. Lim Wei Jian',
            'email' => 'admin001@edu.my',
            'password_hash' => $demoPasswordHash,
            'status' => 'active',
            'role' => 'admin',
            'programme' => null,
            'id_number_encrypted' => $this->encryptField('780912-01-5521'),
            'phone_encrypted' => $this->encryptField('012-7001001'),
        ]);

        $lec1 = User::create([
            'user_code' => 'LEC001',
            'name' => 'Ms. Tan Mei Ling',
            'email' => 'lec001@edu.my',
            'password_hash' => $demoPasswordHash,
            'status' => 'active',
            'role' => 'lecturer',
            'programme' => null,
            'id_number_encrypted' => $this->encryptField('840322-07-4412'),
            'phone_encrypted' => $this->encryptField('012-7002001'),
        ]);

        $lec2 = User::create([
            'user_code' => 'LEC002',
            'name' => 'Mr. Raj Kumar',
            'email' => 'lec002@edu.my',
            'password_hash' => $demoPasswordHash,
            'status' => 'active',
            'role' => 'lecturer',
            'programme' => null,
            'id_number_encrypted' => $this->encryptField('821105-10-3389'),
            'phone_encrypted' => $this->encryptField('012-7002002'),
        ]);

        $s1 = User::create([
            'user_code' => 'S26001',
            'name' => 'Alice Wong',
            'email' => 's26001@edu.my',
            'password_hash' => $demoPasswordHash,
            'status' => 'active',
            'role' => 'student',
            'programme' => 'BIT',
            'id_number_encrypted' => $this->encryptField('020514-01-1234'),
            'phone_encrypted' => $this->encryptField('012-3456789'),
        ]);

        $s2 = User::create([
            'user_code' => 'S26002',
            'name' => 'Ben Tan',
            'email' => 's26002@edu.my',
            'password_hash' => $demoPasswordHash,
            'status' => 'active',
            'role' => 'student',
            'programme' => 'BIT',
            'id_number_encrypted' => $this->encryptField('020819-01-2345'),
            'phone_encrypted' => $this->encryptField('013-4567890'),
        ]);

        $s3 = User::create([
            'user_code' => 'S26003',
            'name' => 'Chloe Lim',
            'email' => 's26003@edu.my',
            'password_hash' => $demoPasswordHash,
            'status' => 'active',
            'role' => 'student',
            'programme' => 'BCS',
            'id_number_encrypted' => $this->encryptField('030127-14-3456'),
            'phone_encrypted' => $this->encryptField('014-5678901'),
        ]);

        $s4 = User::create([
            'user_code' => 'S26004',
            'name' => 'Daniel Ng',
            'email' => 's26004@edu.my',
            'password_hash' => null,
            'activation_code_hash' => hash('sha256', 'ACT-26004'),
            'status' => 'pending',
            'role' => 'student',
            'programme' => 'BIT',
        ]);

        $s5 = User::create([
            'user_code' => 'S26005',
            'name' => 'Evelyn Koh',
            'email' => 's26005@edu.my',
            'password_hash' => null,
            'activation_code_hash' => hash('sha256', 'ACT-26005'),
            'status' => 'pending',
            'role' => 'student',
            'programme' => 'BCS',
        ]);

        $courses = [
            Course::create([
                'course_code' => 'BTIS2073',
                'course_name' => 'Information Security and Assurance',
                'programme' => 'BIT',
                'lecturer_id' => $lec1->id,
                'schedule_info' => 'Mon 09:00–12:00, Lab B302',
            ]),
            Course::create([
                'course_code' => 'BTIS2043',
                'course_name' => 'Network and System Security',
                'programme' => 'BIT',
                'lecturer_id' => $lec2->id,
                'schedule_info' => 'Wed 14:00–17:00, Room C204',
            ]),
            Course::create([
                'course_code' => 'BCS2013',
                'course_name' => 'Secure Software Development',
                'programme' => 'BCS',
                'lecturer_id' => $lec2->id,
                'schedule_info' => 'Tue 09:00–12:00, Lab B201',
            ]),
            Course::create([
                'course_code' => 'BCS2053',
                'course_name' => 'Operating Systems and Kernel Security',
                'programme' => 'BCS',
                'lecturer_id' => $lec1->id,
                'schedule_info' => 'Thu 14:00–17:00, Room C105',
            ]),
            Course::create([
                'course_code' => 'MPU3183',
                'course_name' => 'Cyber Ethics and Digital Citizenship',
                'programme' => 'ALL',
                'lecturer_id' => $lec1->id,
                'schedule_info' => 'Fri 10:00–12:00, Hall A101',
            ]),
        ];

        $students = [$s1, $s2, $s3, $s4, $s5];
        foreach ($students as $student) {
            foreach ($courses as $course) {
                if ($course->programme === 'ALL' || $course->programme === $student->programme) {
                    Enrollment::create([
                        'student_id' => $student->id,
                        'course_id' => $course->id,
                    ]);
                }
            }
        }

        Grade::create([
            'student_id' => $s1->id,
            'course_id' => $courses[0]->id, // BTIS2073
            'score' => 86,
            'grade_letter' => 'A',
            'updated_by' => $lec1->id,
        ]);

        Grade::create([
            'student_id' => $s1->id,
            'course_id' => $courses[1]->id, // BTIS2043
            'score' => 78,
            'grade_letter' => 'A-',
            'updated_by' => $lec2->id,
        ]);

        Grade::create([
            'student_id' => $s2->id,
            'course_id' => $courses[0]->id, // BTIS2073
            'score' => 74,
            'grade_letter' => 'B+',
            'updated_by' => $lec1->id,
        ]);

        Grade::create([
            'student_id' => $s3->id,
            'course_id' => $courses[2]->id, // BCS2013
            'score' => 81,
            'grade_letter' => 'A-',
            'updated_by' => $lec2->id,
        ]);

        Announcement::create([
            'title' => 'Mandatory 2FA Rollout for All Campus Portal Accounts',
            'content' => 'Effective this semester, every student, lecturer, and administrator must complete 6-digit campus email OTP verification after signing in with their password.',
            'posted_by' => $admin->id,
        ]);

        Announcement::create([
            'title' => 'BTIS2073 Security Project Presentation & Submission Guidelines',
            'content' => 'All BIT project teams must submit their system design documentation, threat model, and verification test results before Week 12.',
            'posted_by' => $admin->id,
        ]);

        SecurityLog::create([
            'user_id' => $s1->id,
            'ip_address' => '127.0.0.1',
            'event_type' => 'LOGIN_SUCCESS',
            'severity' => 'info',
            'detail' => 'Seeded baseline: S26001 authenticated with 2FA OTP.',
        ]);

        SecurityLog::create([
            'user_id' => $lec1->id,
            'ip_address' => '127.0.0.1',
            'event_type' => 'GRADE_UPDATED',
            'severity' => 'info',
            'detail' => 'Seeded baseline: LEC001 recorded grade for S26001 in BTIS2073 (86 / A).',
        ]);

        SecurityLog::create([
            'user_id' => $s2->id,
            'ip_address' => '192.168.1.45',
            'event_type' => 'LOGIN_FAIL',
            'severity' => 'warning',
            'detail' => 'Seeded baseline: Invalid password attempt for S26002.',
        ]);
    }

    /**
     * Encrypt sensitive PII using AES-256-GCM before Task 2's FieldEncryptionService is wired in.
     */
    private function encryptField(string $plaintext): string
    {
        $configuredKey = (string) config('security.data_encryption_key');
        $rawBase64 = str_starts_with($configuredKey, 'base64:')
            ? substr($configuredKey, 7)
            : $configuredKey;

        $key = base64_decode($rawBase64, true);
        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException('DATA_ENCRYPTION_KEY must decode to exactly 32 bytes.');
        }

        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt(
            $plaintext,
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            16
        );

        if ($ciphertext === false || strlen($tag) !== 16) {
            throw new RuntimeException('Failed to encrypt seeded PII field.');
        }

        return json_encode([
            'iv' => base64_encode($iv),
            'tag' => base64_encode($tag),
            'ciphertext' => base64_encode($ciphertext),
        ], JSON_THROW_ON_ERROR);
    }
}
