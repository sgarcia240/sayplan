<?php

namespace App\Http\Controllers;

use App\Models\Calendar;
use App\Models\Comment;
use App\Models\Entry;
use App\Models\EntryItem;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private function authorizeCalendarAccess(Request $request, Calendar $calendar): void
    {
        abort_unless(
            $calendar->members()->where('user_id', $request->user()->id)->exists()
            || (int) $calendar->owner_id === (int) $request->user()->id,
            403
        );
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $calendars = $user->calendars()->with('owner:id,name')->get();
        $calendar = $calendars->first();

        // Si el usuario aún no tiene calendarios, le creamos uno personal/compartible al instante
        if (! $calendar) {
            $calendar = Calendar::create([
                'owner_id' => $user->id,
                'name' => 'Mi SayPlan',
                'color' => '#2563EB',
            ]);
            $calendar->members()->attach($user->id, [
                'role' => 'admin',
                'member_color' => '#2563EB',
            ]);
            $calendar->load('owner:id,name');
            $calendars = collect([$calendar]);
        }

        // Si cambió de calendario desde el selector superior
        if ($request->filled('calendar_id')) {
            $selected = $calendars->firstWhere('id', (int) $request->calendar_id);
            if ($selected) {
                $calendar = $selected;
            }
        }

        $membersCount = $calendar->members()->count();
        $isSharedCalendar = $membersCount > 1 || (int) $calendar->owner_id !== (int) $user->id;

        $entries = $calendar->entries()
            ->with(['author', 'items', 'comments.author', 'media'])
            ->orderByDesc('is_pinned')
            ->orderByRaw('COALESCE(starts_at, created_at) ASC')
            ->get();

        return view('dashboard', [
            'calendar' => $calendar,
            'calendars' => $calendars,
            'isSharedCalendar' => $isSharedCalendar,
            'membersCount' => $membersCount,
            'events' => $entries->where('type', 'event')->values(),
            'notes' => $entries->whereIn('type', ['task', 'note'])->values(),
        ]);
    }

    public function toggleItem(Request $request, EntryItem $item)
    {
        $entry = $item->entry;
        abort_unless($entry && $entry->calendar, 404);
        $this->authorizeCalendarAccess($request, $entry->calendar);

        $item->update(['is_done' => ! $item->is_done]);

        return response()->json(['is_done' => $item->is_done]);
    }

    public function storeAttachment(Request $request, Entry $entry)
    {
        abort_unless($entry->calendar, 404);
        $this->authorizeCalendarAccess($request, $entry->calendar);

        $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,pdf', 'max:10240'],
        ]);

        $media = $entry->addMediaFromRequest('file')->toMediaCollection('attachments');

        return response()->json([
            'id' => $media->id,
            'name' => $media->file_name,
            'url' => $media->getUrl(),
            'mime_type' => $media->mime_type,
        ]);
    }

    public function storeComment(Request $request, Entry $entry)
    {
        abort_unless($entry->calendar, 404);
        $this->authorizeCalendarAccess($request, $entry->calendar);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $comment = $entry->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);

        return response()->json($comment->load('author'));
    }

    public function destroyComment(Request $request, Comment $comment)
    {
        $entry = $comment->entry;
        abort_unless($entry && $entry->calendar, 404);
        $this->authorizeCalendarAccess($request, $entry->calendar);

        $comment->delete();

        return response()->json(['deleted' => true]);
    }
}