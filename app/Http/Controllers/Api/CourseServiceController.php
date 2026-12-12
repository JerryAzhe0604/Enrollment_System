<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CourseModel;
use Illuminate\Http\Request;

class CourseServiceController extends Controller {

    public function index(Request $request) {
        $filters = $request->validate([
            'year' => ['required', 'in:Y1,Y2,Y3'],
            'semester' => ['required', 'in:S1,S2,S3'],
        ]);

        $year = (int) substr($filters['year'], 1);
        $semester = (int) substr($filters['semester'], 1);

        $courses = CourseModel::forAcademicTerm($year, $semester)
                ->orderBy('course_code')
                ->get();

        $data = $courses->map(fn($course) => [
                    'course_id' => (int) $course->course_id,
                    'course_code' => $course->course_code,
                    'course_name' => $course->course_name,
                    'course_type' => $course->course_type,
                    'credit_hour' => (int) $course->credit_hour,
                    'year' => 'Y' . $year,
                    'semester' => 'S' . $semester,
                        ])->values()->all();

        return response()->json([
                    'requestID' => $request->attributes->get(
                            'course_request_id'
                    ),
                    'status' => 'S',
                    'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
                    'message' => 'Courses retrieved.',
                    'data' => $data,
        ]);
    }
}
