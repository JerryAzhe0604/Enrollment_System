<?php

namespace App\Http\Controllers;

use App\Models\ClassModel;
use App\Models\CourseModel;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use App\Commands\CreateClassCommand;
use App\Commands\UpdateClassCommand;
use App\Commands\DeleteClassCommand;
use Illuminate\Http\Client\ConnectionException;

class ClassController extends Controller {

    public function index(Request $request) {

        $query = ClassModel::with(['course', 'lecturer']);

        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->whereHas('course', function ($q) use ($search) {
                $q->where('course_code', 'LIKE', '%' . $search . '%');
            });
        }


        if ($request->filled('section')) {
            $query->where('section', $request->input('section'));
        }

        $classes = $query
                ->orderBy('class_id')
                ->paginate(9)
                ->withQueryString();

        return view('classes.index', compact('classes'));
    }

    public function create() {
        $courses = CourseModel::orderBy('course_code')->get();

        $lecturers = $this->getLecturersFromUserService();

        return view('classes.create', compact('courses', 'lecturers'));
    }

    public function store(Request $request) {
        $validated = $request->validate([
            'course_id' => 'required|exists:courses,course_id',
            'section' => 'required|in:Lecture,Practical,Tutorial',
            'capacity' => 'required|integer|min:1',
            'lecturer_id' => 'required|exists:users,id',
            'status' => 'required'
        ]);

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


        $prefix = match ($validated['section']) {
            'Lecture' => 'L',
            'Practical' => 'P',
            'Tutorial' => 'T',
        };

        $existingGroups = ClassModel::where(
                        'course_id',
                        $validated['course_id']
                )
                ->where('section', $validated['section'])
                ->pluck('class_group')
                ->toArray();

        $groupNumber = 1;

        while (in_array($prefix . $groupNumber, $existingGroups)) {
            $groupNumber++;
        }


        $validated['class_group'] = $prefix . $groupNumber;

        $command = new CreateClassCommand($validated);
        $command->execute();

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

    public function edit($id) {
        $class = ClassModel::findOrFail($id);

        $courses = CourseModel::orderBy('course_code')->get();

        $lecturers = $this->getLecturersFromUserService();

        return view('classes.edit', compact(
                        'class',
                        'courses',
                        'lecturers'
                ));
    }

    public function update(Request $request, $id) {

        $class = ClassModel::findOrFail($id);

        $validated = $request->validate([
            'course_id' => 'required|exists:courses,course_id',
            'section' => 'required|in:Lecture,Practical,Tutorial',
            'capacity' => 'required|integer|min:1',
            'lecturer_id' => 'required|exists:users,id',
            'status' => 'required'
        ]);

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






        if (
                $class->section !== $validated['section'] ||
                $class->course_id != $validated['course_id']
        ) {

            $prefix = match ($validated['section']) {
                'Lecture' => 'L',
                'Practical' => 'P',
                'Tutorial' => 'T',
            };

            $existingGroups = ClassModel::where(
                            'course_id',
                            $validated['course_id']
                    )
                    ->where('section', $validated['section'])
                    ->where('class_id', '!=', $id)
                    ->pluck('class_group')
                    ->toArray();

            $groupNumber = 1;

            while (in_array($prefix . $groupNumber, $existingGroups)) {
                $groupNumber++;
            }


            $validated['class_group'] = $prefix . $groupNumber;
        }


        $command = new UpdateClassCommand($id, $validated);
        $command->execute();

        return redirect()
                        ->route('classes.index')
                        ->with('success', 'Class updated successfully.');
    }

    public function delete($id) {
        $class = ClassModel::findOrFail($id);

        if ($class->schedules()->exists()) {
            return redirect()
                            ->route('classes.index')
                            ->with(
                                    'error',
                                    'This class cannot be deleted because a class schedule has already been created.'
                            );
        }


        $command = new DeleteClassCommand($id);
        $command->execute();

        return redirect()
                        ->route('classes.index')
                        ->with(
                                'success',
                                'Class deleted successfully.'
                        );
    }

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
