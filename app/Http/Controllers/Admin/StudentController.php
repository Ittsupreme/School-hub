<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StudentController extends Controller
{
    /**
     * List all students for the admin's school.
     */
    public function index(Request $request): JsonResponse
    {
        $students = Student::with(['user', 'wallet'])
            ->where('school_id', $request->user()->school_id)
            ->paginate(20);

        return response()->json($students);
    }

    /**
     * Register a new student (creates User + Student + Wallet).
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'grade' => 'required|string|max:20',
            'class' => 'nullable|string|max:10',
            'phone' => 'nullable|string|max:20',
        ]);

        $schoolId = $request->user()->school_id;

        $student = DB::transaction(function () use ($request, $schoolId) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'student',
                'school_id' => $schoolId,
            ]);

            $student = Student::create([
                'user_id' => $user->id,
                'school_id' => $schoolId,
                'student_number' => Student::generateStudentNumber(),
                'grade' => $request->grade,
                'class' => $request->class,
                'phone' => $request->phone,
                'is_verified' => true,
            ]);

            Wallet::create(['student_id' => $student->id]);

            return $student->load(['user', 'wallet']);
        });

        return response()->json([
            'message' => 'Student registered successfully.',
            'student' => $student,
        ], 201);
    }

    /**
     * Show a specific student's profile.
     */
    public function show(int $id): JsonResponse
    {
        $student = Student::with(['user', 'wallet', 'products'])->findOrFail($id);
        return response()->json(['student' => $student]);
    }

    /**
     * Update student details.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $student = Student::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'grade' => 'sometimes|string|max:20',
            'class' => 'nullable|string|max:10',
            'phone' => 'nullable|string|max:20',
            'is_verified' => 'sometimes|boolean',
        ]);

        if ($request->has('name')) {
            $student->user->update(['name' => $request->name]);
        }

        $student->update($request->only(['grade', 'class', 'phone', 'is_verified']));

        return response()->json([
            'message' => 'Student updated.',
            'student' => $student->load('user'),
        ]);
    }

    /**
     * Soft-delete a student.
     */
    public function destroy(int $id): JsonResponse
    {
        $student = Student::findOrFail($id);
        $student->delete();

        return response()->json(['message' => 'Student deactivated.']);
    }
}
