<?php

namespace App\Http\Controllers;

use App\Models\SchoolEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    /**
     * List all school events for the student's school.
     */
    public function index(Request $request): JsonResponse
    {
        $schoolId = $request->user()->school_id;

        $events = SchoolEvent::where('school_id', $schoolId)
            ->orderBy('event_date')
            ->get();

        return response()->json(['events' => $events]);
    }

    /**
     * Show a single event.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $event = SchoolEvent::where('school_id', $request->user()->school_id)
            ->findOrFail($id);

        return response()->json(['event' => $event]);
    }
}
