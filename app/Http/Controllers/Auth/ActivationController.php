<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Rules\StrongPasswordRule;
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
    public function show(): View
    {
        return view('auth.activate');
    }

    /**
     * Validate and process a pre-provisioned campus account activation request.
     */
    public function store(Request $request): RedirectResponse
    {
        $normalizedUserCode = strtoupper(trim((string) $request->input('user_code', '')));
        $normalizedEmail = strtolower(trim((string) $request->input('email', '')));

        $validated = $request->validate([
            'user_code' => ['required', 'string', 'max:32'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'activation_code' => ['required', 'string', 'max:64'],
            'id_number' => ['required', 'string', 'max:50'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => [
                'required',
                'string',
                'confirmed',
                new StrongPasswordRule($normalizedUserCode, $normalizedEmail),
            ],
        ]);

        $this->activationService->activate($validated, (string) $request->ip());

        return redirect('/login')->with(
            'status',
            'Account activated successfully. You may now sign in with your credentials.'
        );
    }
}
