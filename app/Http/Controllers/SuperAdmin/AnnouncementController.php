<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('super-admin/Announcements', [
            'announcements' => Announcement::with('createdBy:id,name')
                ->latest()
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title'     => ['required', 'string', 'max:150'],
            'body'      => ['nullable', 'string', 'max:1000'],
            'type'      => ['required', 'in:info,warning,danger'],
            'is_active' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at'   => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        Announcement::create([...$data, 'created_by_user_id' => $request->user()->id]);

        return redirect()->route('super-admin.announcements.index')
            ->with('success', 'Announcement created.');
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $data = $request->validate([
            'title'     => ['required', 'string', 'max:150'],
            'body'      => ['nullable', 'string', 'max:1000'],
            'type'      => ['required', 'in:info,warning,danger'],
            'is_active' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at'   => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $announcement->update($data);

        return redirect()->route('super-admin.announcements.index')
            ->with('success', 'Announcement updated.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return redirect()->route('super-admin.announcements.index')
            ->with('success', 'Announcement deleted.');
    }
}
