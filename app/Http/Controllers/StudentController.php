<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    /**
     * Return the student's own profile with stats.
     */
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user()->load(['school', 'student.wallet', 'student.products']);
        $student = $user->student;

        if (!$student) {
            return response()->json(['message' => 'Student profile not found.'], 404);
        }

        $student->recalculateLevel();

        return response()->json([
            'user' => $user,
            'seller_progress' => [
                'current_level' => $student->seller_level,
                'sales_progress' => [
                    'current' => $student->total_sales,
                    'gold_target' => 50,
                    'silver_target' => 20,
                ],
                'rating_progress' => [
                    'current' => $student->seller_rating,
                    'gold_target' => 4.5,
                    'silver_target' => 4.0,
                ],
                'events_progress' => [
                    'current' => $student->events_participated,
                    'gold_target' => 5,
                    'silver_target' => 2,
                ],
            ],
        ]);
    }

    /**
     * Update own profile (name, phone).
     */
    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'nullable|string|max:20',
        ]);

        $user = $request->user();

        if ($request->has('name')) {
            $user->update(['name' => $request->name]);
        }

        if ($request->has('phone') && $user->student) {
            $user->student->update(['phone' => $request->phone]);
        }

        return response()->json([
            'message' => 'Profile updated.',
            'user' => $user->fresh(['school', 'student']),
        ]);
    }
}
