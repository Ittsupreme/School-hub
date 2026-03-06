<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolEvent;
use App\Services\CalComService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function __construct(private CalComService $calCom) {}

    /**
     * List all events for the admin's school.
     */
    public function index(Request $request): JsonResponse
    {
        $events = SchoolEvent::where('school_id', $request->user()->school_id)
            ->orderBy('event_date')
            ->get();

        return response()->json(['events' => $events]);
    }

    /**
     * Create a new school event and sync to Cal.com.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'event_date' => 'required|date|after_or_equal:today',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
            'location' => 'nullable|string|max:255',
            'type' => 'required|in:sale,exam,holiday,meeting,other',
        ]);

        $event = SchoolEvent::create([
            ...$request->only(['title', 'description', 'event_date', 'start_time', 'end_time', 'location', 'type']),
            'school_id' => $request->user()->school_id,
        ]);

        // Auto-sync to Cal.com
        $this->calCom->syncSchoolEvent($event->load('school'));

        return response()->json([
            'message' => 'Event created and synced to Cal.com.',
            'event' => $event->fresh(),
        ], 201);
    }

    /**
     * Update an event and re-sync to Cal.com.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $event = SchoolEvent::where('school_id', $request->user()->school_id)->findOrFail($id);

        $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'event_date' => 'sometimes|date',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'location' => 'nullable|string|max:255',
            'type' => 'sometimes|in:sale,exam,holiday,meeting,other',
        ]);

        $event->update($request->only(['title', 'description', 'event_date', 'start_time', 'end_time', 'location', 'type']));

        $this->calCom->syncSchoolEvent($event->load('school'));

        return response()->json([
            'message' => 'Event updated and re-synced.',
            'event' => $event->fresh(),
        ]);
    }

    /**
     * Delete event and cancel on Cal.com.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $event = SchoolEvent::where('school_id', $request->user()->school_id)->findOrFail($id);

        if ($event->calcom_event_id) {
            $this->calCom->cancelBooking($event->calcom_event_id);
        }

        $event->delete();

        return response()->json(['message' => 'Event deleted.']);
    }

    /**
     * Manually trigger Cal.com sync for an event.
     */
    public function syncToCalendar(Request $request, int $id): JsonResponse
    {
        $event = SchoolEvent::where('school_id', $request->user()->school_id)
            ->with('school')
            ->findOrFail($id);

        $synced = $this->calCom->syncSchoolEvent($event);

        return response()->json([
            'message' => $synced ? 'Event synced to Cal.com.' : 'Sync failed — check logs.',
            'event' => $event->fresh(),
        ]);
    }
}
