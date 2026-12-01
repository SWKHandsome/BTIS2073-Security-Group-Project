<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    /**
     * Display campus announcements in reverse chronological order.
     */
    public function index(): View
    {
        $announcements = Announcement::with('author')
            ->latest('created_at')
            ->latest('id')
            ->get();

        return view('announcements', [
            'announcements' => $announcements,
        ]);
    }
}
