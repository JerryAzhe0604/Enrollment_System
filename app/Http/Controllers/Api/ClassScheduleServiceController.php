<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassScheduleModel;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ClassScheduleServiceController extends Controller {

    public function index(Request $request) {
        $filters = $request->validate([
            'classId' => ['sometimes', 'integer', 'min:1'],
            'courseId' => ['sometimes', 'integer', 'min:1'],
            'section' => [
                'sometimes',
                'in:Lecture,Practical,Tutorial',
            ],
            'status' => ['sometimes', 'in:Active,Inactive'],
        ]);

        $query = ClassScheduleModel::with([
                    'classInfo.course',
                    'classInfo.lecturer',
                ])
                ->whereNotNull('start_date')
                ->whereHas('classInfo.course')
                ->whereHas('classInfo.lecturer');

        if (isset($filters['classId'])) {
            $query->where(
                    'class_id',
                    (int) $filters['classId']
            );
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (
                isset($filters['courseId']) || isset($filters['section'])
        ) {
            $query->whereHas(
                    'classInfo',
                    function ($query) use ($filters) {
                        if (isset($filters['courseId'])) {
                            $query->where(
                                    'course_id',
                                    (int) $filters['courseId']
                            );
                        }

                        if (isset($filters['section'])) {
                            $query->where(
                                    'section',
                                    $filters['section']
                            );
                        }
                    }
            );
        }

        $data = $query
                ->orderBy('start_date')
                ->orderBy('start_time')
                ->get()
                ->map(function ($schedule) {
                    $class = $schedule->classInfo;
                    $course = $class->course;
                    $lecturer = $class->lecturer;

                    return [
                        'schedule_id' => (int) $schedule->schedule_id,
                        'class_id' => (int) $class->class_id,
                        'class_name' => $course->course_code
                        . ' - ' . $course->course_name
                        . ' ' . $class->class_group,
                        'course_id' => (int) $course->course_id,
                        'course_code' => $course->course_code,
                        'course_name' => $course->course_name,
                        'section' => $class->section,
                        'class_group' => $class->class_group,
                        'capacity' => (int) $class->capacity,
                        'duration_hours' => (int) $class->duration,
                        'class_status' => $class->status,
                        'lecturer_id' => (int) $lecturer->id,
                        'lecturer_name' => $lecturer->name,
                        'lecturer_role' => $lecturer->role,
                        'lecturer_status' => $lecturer->account_status,
                        'start_date' => Carbon::parse(
                                $schedule->start_date
                        )->format('Y-m-d'),
                        'day' => $schedule->day,
                        'start_time' => Carbon::parse(
                                $schedule->start_time
                        )->format('H:i:s'),
                        'classroom' => $schedule->classroom,
                        'status' => $schedule->status,
                    ];
                })
                ->values()
                ->all();

        return response()->json([
                    'message' => 'Class schedules retrieved.',
                    'data' => $data,
        ]);
    }
}
