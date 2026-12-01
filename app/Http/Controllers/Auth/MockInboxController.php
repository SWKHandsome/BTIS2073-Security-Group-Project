<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\MockEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MockInboxController extends Controller
{
    /**
     * Display mock campus emails strictly scoped to the current pending 2FA or authenticated user.
     */
    public function index(Request $request): View
    {
        $targetUserId = $request->session()->get('pending_2fa_user_id') ?? Auth::id();
        abort_unless($targetUserId, 403);

        $emails = MockEmail::where('user_id', $targetUserId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('auth.mock-inbox', [
            'emails' => $emails,
        ]);
    }
}
