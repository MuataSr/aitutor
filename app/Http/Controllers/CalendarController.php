<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CalendarController extends Controller
{
    /**
     * Show the calendar page.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $month = $request->input('month', now()->month);
        $year = $request->input('year', now()->year);

        $startOfMonth = Carbon::create($year, $month, 1)->startOfDay();
        $endOfMonth = Carbon::create($year, $month, 1)->endOfMonth()->endOfDay();

        $events = CalendarEvent::where('user_id', $user->id)
            ->dateRange($startOfMonth, $endOfMonth)
            ->orderBy('start_at')
            ->get()
            ->map(function ($event) {
                return [
                    'id' => $event->id,
                    'title' => $event->title,
                    'start' => $event->start_at->toIso8601String(),
                    'end' => $event->end_at?->toIso8601String(),
                    'type' => $event->event_type,
                    'type_class' => $event->type_class,
                    'is_all_day' => $event->is_all_day,
                    'course_id' => $event->course_id,
                    'description' => $event->description,
                ];
            });

        return Inertia::render('Calendar', [
            'events' => $events,
            'currentMonth' => (int) $month,
            'currentYear' => (int) $year,
        ]);
    }

    /**
     * Store a new calendar event.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_at' => ['required', 'date'],
            'end_at' => ['nullable', 'date', 'after:start_at'],
            'event_type' => ['required', 'string', 'in:event,assignment,exam,reminder'],
            'is_all_day' => ['boolean'],
            'course_id' => ['nullable', 'exists:courses,id'],
            'color' => ['nullable', 'string'],
        ]);

        $event = CalendarEvent::create([
            ...$validated,
            'user_id' => $user->id,
            'start_at' => Carbon::parse($validated['start_at']),
            'end_at' => $validated['end_at'] ? Carbon::parse($validated['end_at']) : null,
        ]);

        return back()->with('success', 'Event created successfully.');
    }

    /**
     * Update a calendar event.
     */
    public function update(Request $request, CalendarEvent $event)
    {
        // Ensure user owns this event
        if ($event->user_id !== $request->user()->id) {
            abort(403, 'You do not own this event.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_at' => ['required', 'date'],
            'end_at' => ['nullable', 'date', 'after:start_at'],
            'event_type' => ['required', 'string', 'in:event,assignment,exam,reminder'],
            'is_all_day' => ['boolean'],
            'course_id' => ['nullable', 'exists:courses,id'],
            'color' => ['nullable', 'string'],
        ]);

        $event->update([
            ...$validated,
            'start_at' => Carbon::parse($validated['start_at']),
            'end_at' => $validated['end_at'] ? Carbon::parse($validated['end_at']) : null,
        ]);

        return back()->with('success', 'Event updated successfully.');
    }

    /**
     * Delete a calendar event.
     */
    public function destroy(Request $request, CalendarEvent $event)
    {
        // Ensure user owns this event
        if ($event->user_id !== $request->user()->id) {
            abort(403, 'You do not own this event.');
        }

        $event->delete();

        return back()->with('success', 'Event deleted successfully.');
    }

    /**
     * Get events for a specific month (API).
     */
    public function getEvents(Request $request)
    {
        $user = $request->user();
        $month = $request->input('month', now()->month);
        $year = $request->input('year', now()->year);

        $startOfMonth = Carbon::create($year, $month, 1)->startOfDay();
        $endOfMonth = Carbon::create($year, $month, 1)->endOfMonth()->endOfDay();

        $events = CalendarEvent::where('user_id', $user->id)
            ->dateRange($startOfMonth, $endOfMonth)
            ->orderBy('start_at')
            ->get()
            ->map(function ($event) {
                return [
                    'id' => $event->id,
                    'title' => $event->title,
                    'start' => $event->start_at->toIso8601String(),
                    'end' => $event->end_at?->toIso8601String(),
                    'type' => $event->event_type,
                    'type_class' => $event->type_class,
                    'is_all_day' => $event->is_all_day,
                    'course_id' => $event->course_id,
                ];
            });

        return response()->json(['events' => $events]);
    }
}
