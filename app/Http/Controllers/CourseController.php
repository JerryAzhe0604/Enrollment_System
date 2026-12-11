<?php

namespace App\Http\Controllers;

use App\Models\CourseModel;
use Illuminate\Http\Request;

class CourseController extends Controller {

    // READ - Display all courses
    public function index(Request $request) {
        $query = CourseModel::query();

        // Search by course code or course name
        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($q) use ($search) {
                $q->where('course_code', 'LIKE', '%' . $search . '%')
                        ->orWhere('course_name', 'LIKE', '%' . $search . '%');
            });
        }

        // Filter by course type
        if ($request->filled('course_type')) {
            $query->where(
                    'course_type',
                    $request->input('course_type')
            );
        }

        // Filter by year
        if ($request->filled('year')) {
            $query->where(
                    'year',
                    $request->input('year')
            );
        }

        // Filter by semester
        if ($request->filled('semester')) {
            $query->where(
                    'semester',
                    $request->input('semester')
            );
        }

        $courses = $query
                ->orderBy('year')
                ->orderBy('semester')
                ->orderBy('course_code')
                ->get();

        return view('courses.index', compact('courses'));
    }

    // Show Create Course form
    public function create() {
        return view('courses.create');
    }

    // CREATE
    public function store(Request $request) {
        $validated = $request->validate([
            'course_code' => 'required|max:20|unique:courses,course_code',
            'course_name' => 'required|max:100',
            'course_type' => 'required|in:Main Course,Elective',
            'credit_hour' => 'required|integer|min:1',
            // Only Y1, Y2, Y3 are allowed
            'year' => 'required|in:Y1,Y2,Y3',
            // Only S1, S2, S3 are allowed
            'semester' => 'required|in:S1,S2,S3',
        ]);

        CourseModel::create($validated);

        return redirect()
                        ->route('courses.index')
                        ->with('success', 'Course created successfully.');
    }

    // Show Edit Course form
    public function edit($id) {
        $course = CourseModel::findOrFail($id);

        return view('courses.edit', compact('course'));
    }

    // UPDATE
    public function update(Request $request, $id) {
        $course = CourseModel::findOrFail($id);

        $validated = $request->validate([
            'course_code' => 'required|max:20|unique:courses,course_code,' .
            $id . ',course_id',
            'course_name' => 'required|max:100',
            'course_type' => 'required|in:Main Course,Elective',
            'credit_hour' => 'required|integer|min:1',
            // Only Y1, Y2, Y3 are allowed
            'year' => 'required|in:Y1,Y2,Y3',
            // Only S1, S2, S3 are allowed
            'semester' => 'required|in:S1,S2,S3',
        ]);

        $course->update($validated);

        return redirect()
                        ->route('courses.index')
                        ->with('success', 'Course updated successfully.');
    }

    // DELETE
    public function delete($id) {
        $course = CourseModel::findOrFail($id);

        // Do not allow deleting a course that already has classes
        if ($course->classes()->exists()) {

            return redirect()
                            ->route('courses.index')
                            ->with(
                                    'error',
                                    'This course cannot be deleted because it already has classes.'
                            );
        }

        $course->delete();

        return redirect()
                        ->route('courses.index')
                        ->with('success', 'Course deleted successfully.');
    }
}
