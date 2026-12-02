<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LockoutService;
use App\Services\SecurityLogger;
use App\Services\UserProvisioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly UserProvisioningService $userProvisioningService,
        private readonly LockoutService $lockoutService,
        private readonly SecurityLogger $securityLogger,
    ) {}

    /**
     * Display campus users with provisioning form and account status controls.
     */
    public function index(Request $request): View|Response
    {
        $users = User::orderBy('id')->get();
        $viewData = [
            'admin' => $request->user(),
            'users' => $users,
        ];

        if ($request->session()->has('provisioned_user')) {
            return response()
                ->view('admin.users', $viewData)
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
        }

        return view('admin.users', $viewData);
    }

    /**
     * Provision a new pending student, lecturer, or administrator account.
     */
    public function store(Request $request): RedirectResponse
    {
        $result = $this->userProvisioningService->provision(
            $request->only(['name', 'role', 'programme']),
            $request->user(),
            (string) $request->ip()
        );

        $user = $result['user'];

        return $this->redirectWithOneTimeCode(
            $user,
            $result['activation_code'],
            "Account {$user->user_code} ({$user->email}) provisioned successfully."
        );
    }

    /**
     * Invalidate the previous activation code and issue a new one-time code for a pending user.
     */
    public function reissueActivation(Request $request, User $user): RedirectResponse
    {
        $activationCode = $this->userProvisioningService->reissueActivationCode(
            $user,
            $request->user(),
            (string) $request->ip()
        );

        return $this->redirectWithOneTimeCode(
            $user,
            $activationCode,
            "A new one-time activation code has been issued for {$user->user_code}."
        );
    }

    /**
     * Redirect to the user directory with one-time activation credentials flashed for a single render.
     */
    private function redirectWithOneTimeCode(User $user, string $activationCode, string $statusMessage): RedirectResponse
    {
        return redirect()
            ->route('admin.users.index')
            ->with('status', $statusMessage)
            ->with('provisioned_user', [
                'user_code' => $user->user_code,
                'email' => $user->email,
                'role' => $user->role,
                'programme' => $user->programme,
                'activation_code' => $activationCode,
            ]);
    }

    /**
     * Ban a user account and immediately purge all active database sessions.
     *
     * @throws ValidationException
     */
    public function ban(Request $request, User $user): RedirectResponse
    {
        $admin = $request->user();

        if ((int) $user->id === (int) $admin->id) {
            throw ValidationException::withMessages([
                'user' => 'You cannot ban your own administrator account.',
            ]);
        }

        DB::transaction(function () use ($admin, $user, $request): void {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $lockedUser->is_banned = true;
            $lockedUser->save();

            DB::table((string) config('session.table', 'sessions'))
                ->where('user_id', $lockedUser->id)
                ->delete();

            $this->securityLogger->log(
                'USER_BANNED',
                'warning',
                $admin->id,
                (string) $request->ip(),
                "Admin {$admin->user_code} banned account {$lockedUser->user_code} and terminated active sessions."
            );
        });

        return redirect()
            ->route('admin.users.index')
            ->with('status', "User {$user->user_code} has been banned and all active sessions terminated.");
    }

    /**
     * Restore access for a previously banned user account.
     */
    public function unban(Request $request, User $user): RedirectResponse
    {
        $admin = $request->user();

        DB::transaction(function () use ($admin, $user, $request): void {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $lockedUser->is_banned = false;
            $lockedUser->save();

            $this->securityLogger->log(
                'USER_UNBANNED',
                'info',
                $admin->id,
                (string) $request->ip(),
                "Admin {$admin->user_code} unbanned account {$lockedUser->user_code}."
            );
        });

        return redirect()
            ->route('admin.users.index')
            ->with('status', "User {$user->user_code} has been unbanned.");
    }

    /**
     * Clear failed attempt counters and temporary lockout on a user account.
     */
    public function unlock(Request $request, User $user): RedirectResponse
    {
        $this->lockoutService->unlockUser($request->user(), $user, (string) $request->ip());

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Account {$user->user_code} has been unlocked.");
    }
}
