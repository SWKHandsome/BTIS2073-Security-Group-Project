<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivationController extends Controller
{
    public function __construct(
        private readonly ActivationService $activationService,
    ) {}

    /**
     * Display the campus account activation form.
     */
    public function show(Request $request): View
    {
        return view('auth.activate', [
            'boundUser' => $this->resolveBoundPendingUser($request),
        ]);
    }

    /**
     * Validate and process a pre-provisioned campus account activation request.
     */
    public function store(Request $request): RedirectResponse
    {
        $boundUser = $this->resolveBoundPendingUser($request);

        $rules = [
            'activation_code' => ['required', 'string', 'max:64'],
            'id_number' => ['required', 'string', 'max:50'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string'],
        ];

        if ($boundUser === null) {
            $rules['user_code'] = ['required', 'string', 'max:32'];
            $rules['email'] = ['required', 'string', 'email', 'max:255'];
        }

        $validated = $request->validate($rules);

        if ($boundUser !== null) {
            $validated['user_code'] = $boundUser->user_code;
            $validated['email'] = $boundUser->email;
        }

        $this->activationService->activate(
            array_merge($validated, [
                'password_confirmation' => $request->input('password_confirmation'),
            ]),
            (string) $request->ip()
        );

        $request->session()->forget('pending_activation_user_id');

        return redirect('/login')->with(
            'status',
            'Account activated successfully. You may now sign in with your credentials.'
        );
    }

    /**
     * Resolve a session-bound pending account eligible for activation.
     */
    private function resolveBoundPendingUser(Request $request): ?User
    {
        $boundUserId = $request->session()->get('pending_activation_user_id');

        if (! $boundUserId) {
            return null;
        }

        $user = User::find($boundUserId);

        if (
            $user === null
            || $user->is_banned
            || $user->status !== 'pending'
            || $user->activation_code_hash === null
        ) {
            $request->session()->forget('pending_activation_user_id');

            return null;
        }

        return $user;
    }
}
