<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\StrongPasswordRule;
use App\Services\FieldEncryptionService;
use App\Services\SecurityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly FieldEncryptionService $encryption,
        private readonly SecurityLogger $securityLogger,
    ) {}

    /**
     * Display the authenticated user's profile with masked PII by default.
     */
    public function show(Request $request): View
    {
        $user = $request->user();
        Gate::authorize('view', $user);

        return view('profile', $this->buildProfileViewData($user));
    }

    /**
     * Reveal decrypted IC/passport and phone values strictly to the profile owner after re-authentication.
     */
    public function reveal(Request $request): Response|JsonResponse|RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('view', $user);

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        if (! $this->hasValidCurrentPassword($user, $validated['current_password'])) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'The provided current password is incorrect.',
                    'errors' => [
                        'current_password' => ['The provided current password is incorrect.'],
                    ],
                ], 422);
            }

            return redirect()
                ->route('profile.show')
                ->withErrors([
                    'current_password' => 'The provided current password is incorrect.',
                ]);
        }

        $idNumber = $this->encryption->decrypt($user->id_number_encrypted);
        $phone = $this->encryption->decrypt($user->phone_encrypted);

        $this->securityLogger->log(
            'PII_REVEALED',
            'info',
            $user->id,
            (string) $request->ip(),
            "User {$user->user_code} revealed encrypted profile PII."
        );

        if ($request->expectsJson()) {
            return response()
                ->json([
                    'id_number' => $idNumber,
                    'phone' => $phone,
                ])
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
        }

        return response()
            ->view('profile', $this->buildProfileViewData($user, $idNumber, $phone))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * Verify current password, re-encrypt the user's phone number with a fresh IV, and log the update.
     */
    public function updatePhone(Request $request): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('view', $user);

        $rawPhone = $request->input('phone');
        if (is_string($rawPhone)) {
            $request->merge([
                'phone' => trim($rawPhone),
            ]);
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'phone' => ['required', 'string', 'min:7', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
        ]);

        if (! $this->hasValidCurrentPassword($user, $validated['current_password'])) {
            return back()->withErrors([
                'current_password' => 'The provided current password is incorrect.',
            ]);
        }

        $user->phone_encrypted = $this->encryption->encrypt($validated['phone']);
        $user->save();

        $this->securityLogger->log(
            'PROFILE_UPDATED',
            'info',
            $user->id,
            (string) $request->ip(),
            "User {$user->user_code} updated their phone number."
        );

        return redirect()
            ->route('profile.show')
            ->with('status', 'Phone number updated successfully.');
    }

    /**
     * Change the user's password after checking policy and reuse, invalidating other sessions.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('view', $user);

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                'confirmed',
                new StrongPasswordRule($user->user_code, $user->email),
            ],
        ]);

        if (! $this->hasValidCurrentPassword($user, $validated['current_password'])) {
            return back()->withErrors([
                'current_password' => 'The provided current password is incorrect.',
            ]);
        }

        if (Hash::check($validated['password'], $user->password_hash)) {
            return back()->withErrors([
                'password' => 'Your new password must be different from your current password.',
            ]);
        }

        $user->password_hash = Hash::driver('argon2id')->make($validated['password']);
        $user->save();

        $currentSessionId = $request->session()->getId();
        DB::table((string) config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentSessionId)
            ->delete();

        $request->session()->regenerate(true);

        $this->securityLogger->log(
            'PASSWORD_CHANGED',
            'info',
            $user->id,
            (string) $request->ip(),
            "User {$user->user_code} changed their password and terminated other active sessions."
        );

        return redirect()
            ->route('profile.show')
            ->with('status', 'Password changed successfully. Other active sessions have been signed out.');
    }

    private function hasValidCurrentPassword(User $user, string $currentPassword): bool
    {
        return $user->password_hash !== null && Hash::check($currentPassword, $user->password_hash);
    }

    /**
     * Prepare masked (and optional owner-revealed) profile view data.
     *
     * @return array<string, mixed>
     */
    private function buildProfileViewData(
        User $user,
        ?string $revealedIdNumber = null,
        ?string $revealedPhone = null,
    ): array {
        $decryptedId = $revealedIdNumber ?? $this->encryption->decrypt($user->id_number_encrypted);
        $decryptedPhone = $revealedPhone ?? $this->encryption->decrypt($user->phone_encrypted);

        return [
            'user' => $user,
            'maskedIdNumber' => $this->encryption->maskIdNumber($decryptedId),
            'maskedPhone' => $this->encryption->maskPhone($decryptedPhone),
            'revealedIdNumber' => $revealedIdNumber,
            'revealedPhone' => $revealedPhone,
        ];
    }
}
