<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use Illuminate\Http\Request;

class ClassServiceController extends Controller {

    public function index(Request $request) {
        $query = ClassModel::with('course');

        if ($request->filled('lecturerId')) {
            $request->validate([
                'lecturerId' => 'integer|min:1',
            ]);

            $query->where(
                    'lecturer_id',
                    $request->input('lecturerId')
            );
        }

        $classes = $query
                ->orderBy('class_id')
                ->get();

        $data = $classes->map(function ($class) {
            return [
                'class_id' => $class->class_id,
                'class_name' => $class->course ? $class->course->course_code . ' - ' .
                $class->course->course_name . ' ' .
                $class->class_group : $class->class_group,
                'section' => $class->section,
                'lecturer_id' => $class->lecturer_id,
                'status' => $class->status,
            ];
        });

        return response()->json([
            'requestID' => $request->header('X-Request-ID'),
            'status' => 'S',
            'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
            'message' => 'Classes retrieved successfully.',
            'data' => $data,
        ]);
    }
}
