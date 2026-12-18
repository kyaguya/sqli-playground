<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAnnouncementRequest;
use App\Models\Announcement;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        $announcements = Announcement::query()->with('author:id,name')->latest()->get();

        return view('admin.announcements.index', compact('announcements'));
    }

    public function store(StoreAnnouncementRequest $request): RedirectResponse
    {
        $announcement = Announcement::query()->create([
            'user_id' => $request->user()->getKey(),
            'title' => $request->validated('title'),
            'body' => $request->validated('body'),
            'is_published' => $request->boolean('is_published', true),
        ]);

        AuditLog::record('admin.announcement.created', $request->user(), $announcement);

        return back()->with('status', 'Announcement published.');
    }

    public function toggle(Request $request, Announcement $announcement): RedirectResponse
    {
        $announcement->is_published = ! $announcement->is_published;
        $announcement->save();

        AuditLog::record('admin.announcement.toggled', $request->user(), $announcement, [
            'is_published' => $announcement->is_published,
        ]);

        return back()->with('status', 'Announcement visibility updated.');
    }

    public function destroy(Request $request, Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        AuditLog::record('admin.announcement.deleted', $request->user(), null, ['title' => $announcement->title]);

        return back()->with('status', 'Announcement deleted.');
    }
}
