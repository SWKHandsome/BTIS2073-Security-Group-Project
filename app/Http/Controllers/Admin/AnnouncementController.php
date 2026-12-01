<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Services\SecurityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function __construct(
        private readonly SecurityLogger $securityLogger,
    ) {}

    /**
     * Display announcement management forms and published campus announcements.
     */
    public function index(Request $request): View
    {
        $announcements = Announcement::with('author')
            ->latest('created_at')
            ->latest('id')
            ->get();

        return view('admin.announcements', [
            'admin' => $request->user(),
            'announcements' => $announcements,
        ]);
    }

    /**
     * Publish a new campus announcement.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:5000'],
        ]);

        $admin = $request->user();

        $announcement = Announcement::create([
            'title' => trim($validated['title']),
            'content' => trim($validated['content']),
            'posted_by' => $admin->id,
        ]);

        $this->securityLogger->log(
            'ANNOUNCEMENT_CREATED',
            'info',
            $admin->id,
            (string) $request->ip(),
            "Admin {$admin->user_code} published announcement #{$announcement->id} ({$announcement->title})."
        );

        return redirect()
            ->route('admin.announcements.index')
            ->with('status', 'Announcement published successfully.');
    }

    /**
     * Update an existing campus announcement.
     */
    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:5000'],
        ]);

        $announcement->update([
            'title' => trim($validated['title']),
            'content' => trim($validated['content']),
        ]);

        $admin = $request->user();

        $this->securityLogger->log(
            'ANNOUNCEMENT_UPDATED',
            'info',
            $admin->id,
            (string) $request->ip(),
            "Admin {$admin->user_code} updated announcement #{$announcement->id} ({$announcement->title})."
        );

        return redirect()
            ->route('admin.announcements.index')
            ->with('status', 'Announcement updated successfully.');
    }

    /**
     * Delete a campus announcement.
     */
    public function destroy(Request $request, Announcement $announcement): RedirectResponse
    {
        $admin = $request->user();
        $announcementId = $announcement->id;
        $title = $announcement->title;

        $announcement->delete();

        $this->securityLogger->log(
            'ANNOUNCEMENT_DELETED',
            'info',
            $admin->id,
            (string) $request->ip(),
            "Admin {$admin->user_code} deleted announcement #{$announcementId} ({$title})."
        );

        return redirect()
            ->route('admin.announcements.index')
            ->with('status', 'Announcement deleted successfully.');
    }
}
