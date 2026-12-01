<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\MockEmail;
use App\Models\User;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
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

    public function test_csrf_token_is_required_on_state_changing_post_routes(): void
    {
        $this->seed();

        // Force ValidateCsrfToken to enforce CSRF tokens even in PHPUnit console runs.
        $this->app->instance(
            ValidateCsrfToken::class,
            new class($this->app, $this->app->make(Encrypter::class)) extends ValidateCsrfToken
            {
                protected function runningUnitTests(): bool
                {
                    return false;
                }
            }
        );

        // Initialize session CSRF token via GET /login
        $this->get('/login')->assertOk();
        $token = csrf_token();
        $this->assertNotEmpty($token);

        // Missing CSRF token on POST /login must be rejected with 419
        $this->post('/login', [
            'identifier' => 'ADMIN001',
            'password' => 'Campus@2026!',
        ])->assertStatus(419);

        // Valid CSRF token on POST /login succeeds and advances to 2FA
        $this->post('/login', [
            '_token' => $token,
            'identifier' => 'ADMIN001',
            'password' => 'Campus@2026!',
        ])->assertRedirect('/otp');

        $admin = User::where('user_code', 'ADMIN001')->firstOrFail();
        $email = MockEmail::where('user_id', $admin->id)->latest('id')->firstOrFail();
        preg_match('/\b(\d{6})\b/', $email->body, $matches);
        $this->assertNotEmpty($matches[1] ?? null);

        // Complete 2FA with CSRF token
        $this->post('/otp', [
            '_token' => csrf_token(),
            'otp' => $matches[1],
        ])->assertRedirect('/dashboard');

        // Missing CSRF token on POST /admin/users must be rejected with 419
        $this->post('/admin/users', [
            'name' => 'CSRF Test Student',
            'role' => 'student',
            'programme' => 'BIT',
        ])->assertStatus(419);
    }

    public function test_xss_payload_in_announcement_or_name_is_escaped_in_blade_html(): void
    {
        $this->seed();
        $admin = $this->signInWithOtp('ADMIN001');

        $scriptPayload = '<script>alert(1)</script>';
        $imgPayload = 'Dr. <img src=x onerror=alert(2)> Tester';

        Announcement::create([
            'title' => "Notice {$scriptPayload}",
            'content' => "Body {$imgPayload}",
            'posted_by' => $admin->id,
        ]);

        $this->post('/admin/users', [
            'name' => "Student {$scriptPayload}",
            'role' => 'student',
            'programme' => 'BIT',
        ])->assertRedirect('/admin/users');

        $announcementsHtml = $this->get('/announcements')->assertOk()->getContent();
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $announcementsHtml);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(2)&gt;', $announcementsHtml);
        $this->assertStringNotContainsString($scriptPayload, $announcementsHtml);
        $this->assertStringNotContainsString('<img src=x', $announcementsHtml);

        $adminUsersHtml = $this->get('/admin/users')->assertOk()->getContent();
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $adminUsersHtml);
        $this->assertStringNotContainsString($scriptPayload, $adminUsersHtml);
    }

    public function test_csp_and_security_headers_block_framing_and_inline_script_abuse(): void
    {
        $this->seed();

        $expectedCsp = "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'";

        // Verify Vite production manifest exists for self-hosted CSS/JS bundle
        $this->assertFileExists(public_path('build/manifest.json'));

        $guestResponse = $this->get('/login');
        $guestResponse->assertOk();
        $guestResponse->assertHeader('Content-Security-Policy', $expectedCsp);
        $guestResponse->assertHeader('X-Frame-Options', 'DENY');
        $guestResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $guestResponse->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $this->assertNoInlineScriptsOrHandlers($guestResponse->getContent());
        $this->assertStringContainsString('/build/assets/', $guestResponse->getContent());

        $this->signInWithOtp('ADMIN001');

        foreach (['/dashboard', '/profile', '/announcements', '/admin/users', '/admin/security'] as $uri) {
            $response = $this->get($uri);
            $response->assertOk();
            $response->assertHeader('Content-Security-Policy', $expectedCsp);
            $response->assertHeader('X-Frame-Options', 'DENY');
            $response->assertHeader('X-Content-Type-Options', 'nosniff');
            $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

            $html = $response->getContent();
            $this->assertNoInlineScriptsOrHandlers($html);
            $this->assertStringContainsString('/build/assets/', $html);
        }
    }

    private function assertNoInlineScriptsOrHandlers(string $html): void
    {
        // Reject any <script> tag lacking a src attribute or containing inline code
        $this->assertDoesNotMatchRegularExpression('/<script\b(?![^>]*\bsrc=)[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/<script\b[^>]*>[^<\s]/i', $html);

        // Reject inline DOM event handler attributes (onclick=, onload=, onerror=, etc.)
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
    }
}
