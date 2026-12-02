<?php

namespace Tests\Feature;

use App\Models\MockEmail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeAndCardRethemeTest extends TestCase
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

    public function test_built_css_and_js_expose_light_dark_tokens_and_semantic_classes(): void
    {
        $manifestPath = public_path('build/manifest.json');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);

        $cssFile = public_path('build/' . ($manifest['resources/css/app.css']['file'] ?? ''));
        $jsFile = public_path('build/' . ($manifest['resources/js/app.js']['file'] ?? ''));

        $this->assertFileExists($cssFile);
        $this->assertFileExists($jsFile);

        $css = (string) file_get_contents($cssFile);
        $js = (string) file_get_contents($jsFile);

        $this->assertStringContainsString('--color-canvas', $css);
        $this->assertStringContainsString('--color-surface', $css);
        $this->assertStringContainsString('data-theme', $css);
        $this->assertStringContainsString('prefers-color-scheme', $css);
        $this->assertStringContainsString('.ui-card', $css);
        $this->assertStringContainsString('.ui-badge--critical', $css);

        $this->assertStringContainsString('campus_theme', $js);
        $this->assertStringContainsString('data-theme-toggle', $js);
        $this->assertStringContainsString('ui-badge--critical', $js);
        $this->assertStringNotContainsString('border-red-200 bg-red-50', $js);
    }

    public function test_guest_and_authenticated_views_render_theme_toggle_and_structured_cards(): void
    {
        $this->seed();

        foreach (['/login', '/activate'] as $guestUri) {
            $html = $this->get($guestUri)->assertOk()->getContent();
            $this->assertStringContainsString('data-theme-toggle', $html);
            $this->assertStringContainsString('data-ui-card="section"', $html);
            $this->assertDoesNotMatchRegularExpression('/<script\b(?![^>]*\bsrc=)[^>]*>/i', $html);
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
        }

        $this->signInWithOtp('S26001');
        $studentDashboard = $this->get('/dashboard')->assertOk()->getContent();
        $this->assertStringContainsString('data-theme-toggle', $studentDashboard);
        $this->assertStringContainsString('data-ui-card="section"', $studentDashboard);
        $this->assertStringContainsString('data-ui-card="kpi"', $studentDashboard);
        $this->assertStringContainsString('data-ui-card="notice"', $studentDashboard);

        $this->post('/logout')->assertRedirect('/login');

        $this->signInWithOtp('ADMIN001');
        $adminDashboard = $this->get('/dashboard')->assertOk()->getContent();
        $this->assertStringContainsString('data-ui-card="action"', $adminDashboard);

        $securityDashboard = $this->get('/admin/security')->assertOk()->getContent();
        $this->assertStringContainsString('data-ui-card="kpi"', $securityDashboard);
        $this->assertStringContainsString('data-ui-card="section"', $securityDashboard);
    }
}
