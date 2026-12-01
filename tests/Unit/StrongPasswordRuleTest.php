<?php

namespace Tests\Unit;

use App\Rules\StrongPasswordRule;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StrongPasswordRuleTest extends TestCase
{
    public function test_rejects_weak_passwords_and_user_code_or_email_substrings(): void
    {
        $rule = new StrongPasswordRule('S26001', 's26001@edu.my');

        $this->assertFalse(Validator::make(['p' => 'Short1!'], ['p' => [$rule]])->passes());
        $this->assertFalse(Validator::make(['p' => 'Campus@S26001!'], ['p' => [$rule]])->passes());
        $this->assertTrue(Validator::make(['p' => 'Campus#2026Safe'], ['p' => [$rule]])->passes());
    }

    public function test_enforces_complexity_and_email_local_part_checks(): void
    {
        $rule = new StrongPasswordRule('LEC001', 'Alice.Wong@edu.my');

        // Missing uppercase
        $this->assertFalse(Validator::make(['p' => 'campus#2026safe'], ['p' => [$rule]])->passes());
        // Missing lowercase
        $this->assertFalse(Validator::make(['p' => 'CAMPUS#2026SAFE'], ['p' => [$rule]])->passes());
        // Missing digit
        $this->assertFalse(Validator::make(['p' => 'Campus#SafeOnly!'], ['p' => [$rule]])->passes());
        // Missing special character
        $this->assertFalse(Validator::make(['p' => 'Campus2026Safe'], ['p' => [$rule]])->passes());
        // Contains email local-part (case-insensitive)
        $this->assertFalse(Validator::make(['p' => 'My!alice.wong2026'], ['p' => [$rule]])->passes());
        // Contains user code (case-insensitive)
        $this->assertFalse(Validator::make(['p' => 'My!lec001_2026'], ['p' => [$rule]])->passes());
        // Exactly 10 chars meeting all requirements
        $this->assertTrue(Validator::make(['p' => 'Valid#2026'], ['p' => [$rule]])->passes());
    }
}
