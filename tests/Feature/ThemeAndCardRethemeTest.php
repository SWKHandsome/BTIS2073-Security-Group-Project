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

    public function test_built_css_and_js_expose_layered_light_dark_tokens_and_wcag_aa_contrasts(): void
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
        $this->assertStringContainsString('--color-nav-hover', $css);

        // Component classes must be layered inside @layer components before @layer utilities so utilities win
        $componentsPos = strpos($css, '@layer components{');
        $utilitiesPos = strpos($css, '@layer utilities{');
        $uiCardPos = strpos($css, '.ui-card{');
        $uiInputPos = strpos($css, '.ui-input{');
        $this->assertNotFalse($componentsPos);
        $this->assertNotFalse($utilitiesPos);
        $this->assertNotFalse($uiCardPos);
        $this->assertNotFalse($uiInputPos);
        $this->assertGreaterThan($componentsPos, $uiCardPos);
        $this->assertGreaterThan($componentsPos, $uiInputPos);
        $this->assertLessThan($utilitiesPos, $uiCardPos);
        $this->assertLessThan($utilitiesPos, $uiInputPos);

        // Dark mode accent (#0284c7 -> 4.10:1) must not be used for white-text CTAs
        $this->assertStringNotContainsString('--color-accent:#0284c7', strtolower($css));

        $this->assertStringContainsString('campus_theme', $js);
        $this->assertStringContainsString('data-theme-toggle', $js);
        $this->assertStringContainsString('ui-badge--critical', $js);
        $this->assertStringNotContainsString('border-red-200 bg-red-50', $js);
    }

    public function test_all_guest_and_role_views_render_theme_toggle_structured_cards_and_clean_entities(): void
    {
        $this->seed();

        foreach (['/login', '/activate'] as $guestUri) {
            $response = $this->get($guestUri)->assertOk();
            $html = $response->getContent();
            $this->assertStringContainsString('data-theme-toggle', $html);
            $this->assertStringContainsString('data-ui-card="section"', $html);
            $this->assertStringNotContainsString('&amp;amp;', $html);
            $this->assertDoesNotMatchRegularExpression('/<script\b(?![^>]*\bsrc=)[^>]*>/i', $html);
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
        }

        // Verify /otp and /mock-inbox during pending 2FA challenge
        $this->post('/login', [
            'identifier' => 'S26001',
            'password' => 'Campus@2026!',
        ])->assertRedirect('/otp');

        foreach (['/otp', '/mock-inbox'] as $pendingUri) {
            $html = $this->get($pendingUri)->assertOk()->getContent();
            $this->assertStringContainsString('data-theme-toggle', $html);
            $this->assertStringContainsString('data-ui-card="section"', $html);
            $this->assertStringNotContainsString('&amp;amp;', $html);
            $this->assertDoesNotMatchRegularExpression('/<script\b(?![^>]*\bsrc=)[^>]*>/i', $html);
        }

        // Complete student login and inspect student routes
        $student = User::where('user_code', 'S26001')->firstOrFail();
        $email = MockEmail::where('user_id', $student->id)->latest('id')->firstOrFail();
        preg_match('/\b(\d{6})\b/', $email->body, $matches);
        $this->post('/otp', ['otp' => $matches[1]])->assertRedirect('/dashboard');

        foreach (['/dashboard', '/profile', '/student/timetable', '/student/grades'] as $studentUri) {
            $html = $this->get($studentUri)->assertOk()->getContent();
            $this->assertStringContainsString('data-theme-toggle', $html);
            $this->assertStringContainsString('data-ui-card="section"', $html);
            $this->assertStringNotContainsString('&amp;amp;', $html);
        }

        $announcementsHtml = $this->get('/announcements')->assertOk()->getContent();
        $this->assertStringContainsString('data-theme-toggle', $announcementsHtml);
        $this->assertStringContainsString('data-ui-card="notice"', $announcementsHtml);
        $this->assertStringNotContainsString('&amp;amp;', $announcementsHtml);

        $studentDashboard = $this->get('/dashboard')->assertOk()->getContent();
        $this->assertStringContainsString('data-ui-card="kpi"', $studentDashboard);
        $this->assertStringContainsString('data-ui-card="notice"', $studentDashboard);

        // Verify 403 error view
        $forbiddenHtml = $this->get('/admin/users')->assertStatus(403)->getContent();
        $this->assertStringContainsString('data-ui-card="section"', $forbiddenHtml);
        $this->assertStringNotContainsString('&amp;amp;', $forbiddenHtml);

        $this->post('/logout')->assertRedirect('/login');

        // Lecturer route check
        $this->signInWithOtp('LEC001');
        $lecturerHtml = $this->get('/lecturer/courses')->assertOk()->getContent();
        $this->assertStringContainsString('data-ui-card="section"', $lecturerHtml);
        $this->assertStringNotContainsString('&amp;amp;', $lecturerHtml);
        $this->post('/logout')->assertRedirect('/login');

        // Admin routes check
        $this->signInWithOtp('ADMIN001');
        $adminDashboard = $this->get('/dashboard')->assertOk()->getContent();
        $this->assertStringContainsString('data-ui-card="action"', $adminDashboard);
        $this->assertStringNotContainsString('&amp;amp;', $adminDashboard);

        foreach (['/admin/users', '/admin/courses', '/admin/announcements', '/admin/security'] as $adminUri) {
            $html = $this->get($adminUri)->assertOk()->getContent();
            $this->assertStringContainsString('data-ui-card="section"', $html);
            $this->assertStringNotContainsString('&amp;amp;', $html);
        }

        $securityDashboard = $this->get('/admin/security')->assertOk()->getContent();
        $this->assertStringContainsString('data-ui-card="kpi"', $securityDashboard);
    }
}
