<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Enrollment;
use App\Models\Grade;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the authenticated campus portal dashboard tailored to the user's role.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $announcements = Announcement::with('author')
            ->latest('created_at')
            ->latest('id')
            ->limit(3)
            ->get();

        $enrolledCount = $user->role === 'student'
            ? Enrollment::where('student_id', $user->id)->count()
            : null;

        $gradesCount = $user->role === 'student'
            ? Grade::where('student_id', $user->id)->count()
            : null;

        return view('dashboard', [
            'user' => $user,
            'announcements' => $announcements,
            'enrolledCount' => $enrolledCount,
            'gradesCount' => $gradesCount,
        ]);
    }
}
