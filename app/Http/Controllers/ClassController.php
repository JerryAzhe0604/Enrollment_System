<?php

namespace App\Http\Controllers;

use App\Models\ClassModel;
use Illuminate\Http\Request;

class ClassController extends Controller {

    public function index() {
        $classes = ClassModel::all();

        return view('classes.index', compact('classes'));
    }

    public function create() {
        return view('classes.create');
    }

    public function store(Request $request) {
        $validated = $request->validate([
            'course_code' => 'required|max:20',
            'class_name' => 'required|max:100',
            'section' => 'required|max:20',
            'capacity' => 'required|integer|min:1',
            'lecturer_id' => 'required|integer',
            'status' => 'required'
        ]);

        ClassModel::create($validated);

        return redirect()
                        ->route('classes.index')
                        ->with('success', 'Class created successfully.');
    }

    // Display edit class form
    public function edit($id) {
        $class = ClassModel::findOrFail($id);

        return view('classes.edit', compact('class'));
    }

// Update class
    public function update(Request $request, $id) {
        $validated = $request->validate([
            'class_name' => 'required|max:100',
            'section' => 'required|max:20',
            'capacity' => 'required|integer|min:1',
            'lecturer_id' => 'required|integer',
            'status' => 'required'
        ]);

        $class = ClassModel::findOrFail($id);

        $class->update($validated);

        return redirect()
                        ->route('classes.index')
                        ->with('success', 'Class updated successfully.');
    }

    // Delete class
    public function delete($id) {
        $class = ClassModel::findOrFail($id);

        $class->delete();

        return redirect()
                        ->route('classes.index')
                        ->with('success', 'Class deleted successfully.');
    }
}
