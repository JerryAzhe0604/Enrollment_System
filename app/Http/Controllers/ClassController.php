<?php

namespace App\Http\Controllers;

use App\Models\ClassModel;
use App\Models\CourseModel;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
// Command Pattern
use App\Commands\CreateClassCommand;
use App\Commands\UpdateClassCommand;
use App\Commands\DeleteClassCommand;
use Illuminate\Http\Client\ConnectionException;

class ClassController extends Controller {

    // READ - Display all classes
    public function index(Request $request) {
        // Load course information together with class
        $query = ClassModel::with(['course', 'lecturer']);

        // Search by Course Code
        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->whereHas('course', function ($q) use ($search) {
                $q->where('course_code', 'LIKE', '%' . $search . '%');
            });
        }

        // Filter by Section
        if ($request->filled('section')) {
            $query->where('section', $request->input('section'));
        }

        $classes = $query
                ->orderBy('class_id')
                ->paginate(9)
                ->withQueryString();

        return view('classes.index', compact('classes'));
    }

    // Show create class form
    public function create() {
        $courses = CourseModel::orderBy('course_code')->get();

        // Consume User Management Web Service
        $lecturers = $this->getLecturersFromUserService();

        return view('classes.create', compact('courses', 'lecturers'));
    }

    // CREATE
    public function store(Request $request) {
        $validated = $request->validate([
            'course_id' => 'required|exists:courses,course_id',
            'section' => 'required|in:Lecture,Practical,Tutorial',
            'capacity' => 'required|integer|min:1',
            'lecturer_id' => 'required|exists:users,id',
            'status' => 'required'
        ]);

        // Capacity rule
        if (
                in_array($validated['section'], ['Practical', 'Tutorial']) &&
                $validated['capacity'] > 25
        ) {
            return back()
                            ->withInput()
                            ->withErrors([
                                'capacity' => 'Practical and Tutorial classes cannot have more than 25 students.'
            ]);
        }

        // Determine group prefix
        $prefix = match ($validated['section']) {
            'Lecture' => 'L',
            'Practical' => 'P',
            'Tutorial' => 'T',
        };

        // Get existing groups for this course + section
        $existingGroups = ClassModel::where(
                        'course_id',
                        $validated['course_id']
                )
                ->where('section', $validated['section'])
                ->pluck('class_group')
                ->toArray();

        // Find the lowest available group number
        $groupNumber = 1;

        while (in_array($prefix . $groupNumber, $existingGroups)) {
            $groupNumber++;
        }

        // Example: L1, P2, T3
        $validated['class_group'] = $prefix . $groupNumber;

        // Command Pattern
// Command Pattern
        $command = new CreateClassCommand($validated);
        $command->execute();

// Audit Log
        $course = CourseModel::find($validated['course_id']);

        AuditLog::create([
            'user_id' => auth()->id(),
            'user_name' => auth()->user()->name,
            'role' => auth()->user()->role,
            'action' => 'CREATE',
            'module' => 'Class Management',
            'description' =>
            'Created class ' .
            $course->course_code . ' - ' .
            $validated['section'] . ' ' .
            $validated['class_group'],
        ]);

        return redirect()
                        ->route('classes.index')
                        ->with('success', 'Class created successfully.');
    }

    // Show edit class form
    public function edit($id) {
        $class = ClassModel::findOrFail($id);

        $courses = CourseModel::orderBy('course_code')->get();

        // Consume User Management Web Service
        $lecturers = $this->getLecturersFromUserService();

        return view('classes.edit', compact(
                        'class',
                        'courses',
                        'lecturers'
                ));
    }

    // UPDATE
    public function update(Request $request, $id) {
        // Get the current class before updating
        $class = ClassModel::findOrFail($id);

        // Validate input
        $validated = $request->validate([
            'course_id' => 'required|exists:courses,course_id',
            'section' => 'required|in:Lecture,Practical,Tutorial',
            'capacity' => 'required|integer|min:1',
            'lecturer_id' => 'required|exists:users,id',
            'status' => 'required'
        ]);

        // Capacity rule:
        // Practical and Tutorial cannot have more than 25 students
        if (
                in_array($validated['section'], ['Practical', 'Tutorial']) &&
                $validated['capacity'] > 25
        ) {
            return back()
                            ->withInput()
                            ->withErrors([
                                'capacity' => 'Practical and Tutorial classes cannot have more than 25 students.'
            ]);
        }

        // Dependency Validation:
        // A class cannot be cancelled if a class schedule already exists.
        if (
                $class->status !== 'Cancelled' &&
                $validated['status'] === 'Cancelled' &&
                $class->schedules()->exists()
        ) {
            return back()
                            ->withInput()
                            ->withErrors([
                                'status' =>
                                'This class cannot be cancelled because a class schedule has already been created.'
            ]);
        }

        /*
         * Regenerate the class group only when:
         * 1. Course changes, OR
         * 2. Section changes
         */
        if (
                $class->section !== $validated['section'] ||
                $class->course_id != $validated['course_id']
        ) {
            // Determine group prefix
            $prefix = match ($validated['section']) {
                'Lecture' => 'L',
                'Practical' => 'P',
                'Tutorial' => 'T',
            };

            // Get existing groups from the new Course + Section
            $existingGroups = ClassModel::where(
                            'course_id',
                            $validated['course_id']
                    )
                    ->where('section', $validated['section'])
                    ->where('class_id', '!=', $id)
                    ->pluck('class_group')
                    ->toArray();

            // Find the lowest available group number
            $groupNumber = 1;

            while (in_array($prefix . $groupNumber, $existingGroups)) {
                $groupNumber++;
            }

            // Example: L1, P2, T3
            $validated['class_group'] = $prefix . $groupNumber;
        }

        // Command Pattern
        $command = new UpdateClassCommand($id, $validated);
        $command->execute();

        return redirect()
                        ->route('classes.index')
                        ->with('success', 'Class updated successfully.');
    }

    // DELETE
// DELETE
    public function delete($id) {
        $class = ClassModel::findOrFail($id);

        // Dependency Validation:
        // A class cannot be deleted if a class schedule already exists.
        if ($class->schedules()->exists()) {
            return redirect()
                            ->route('classes.index')
                            ->with(
                                    'error',
                                    'This class cannot be deleted because a class schedule has already been created.'
                            );
        }

        // Command Pattern
        $command = new DeleteClassCommand($id);
        $command->execute();

        return redirect()
                        ->route('classes.index')
                        ->with(
                                'success',
                                'Class deleted successfully.'
                        );
    }

    // Get active lecturers from User Management Web Service
    private function getLecturersFromUserService() {
        $requestId = (string) Str::uuid();

        $url = config('class_management_services.user_service.url');
        $token = config('class_management_services.user_service.token');

        try {
            $response = Http::withToken($token)
                    ->acceptJson()
                    ->timeout(5)
                    ->get(
                            $url . '/api/users/lecturers',
                            [
                                'requestID' => $requestId,
                            ]
                    );
        } catch (ConnectionException $exception) {
            abort(
                    503,
                    'User Management Web Service is unavailable.'
            );
        }

        if (!$response->successful()) {
            abort(
                    503,
                    'User Management Web Service returned an error.'
            );
        }

        $result = $response->json();

        if (($result['status'] ?? null) !== 'S') {
            abort(
                    503,
                    'Unable to retrieve lecturers from User Management Web Service.'
            );
        }

        return collect($result['data'] ?? []);
    }
}
