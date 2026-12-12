<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassScheduleModel;
use Illuminate\Http\Request;

class ClassScheduleServiceController extends Controller
{
    public function index(Request $request)
    {
        $query = ClassScheduleModel::with([
            'classInfo.course',
            'classInfo.lecturer',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Optional Filters
        |--------------------------------------------------------------------------
        */

        if ($request->filled('classId')) {
            $request->validate([
                'classId' => 'integer|min:1',
            ]);

            $query->where(
                'class_id',
                $request->input('classId')
            );
        }

        if ($request->filled('status')) {
            $request->validate([
                'status' => 'in:Active,Inactive',
            ]);

            $query->where(
                'status',
                $request->input('status')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Retrieve Schedules
        |--------------------------------------------------------------------------
        */

        $schedules = $query
            ->orderBy('start_date')
            ->orderBy('start_time')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Prepare Web Service Data
        |--------------------------------------------------------------------------
        */

        $data = $schedules->map(function ($schedule) {

            $class = $schedule->classInfo;

            return [
                'schedule_id' => $schedule->schedule_id,

                'class_id' => $schedule->class_id,

                'class_name' => $class && $class->course
                    ? $class->course->course_code . ' - ' .
                      $class->course->course_name . ' ' .
                      $class->class_group
                    : null,

                'section' => $class
                    ? $class->section
                    : null,

                'lecturer_id' => $class
                    ? $class->lecturer_id
                    : null,

                'lecturer_name' => $class && $class->lecturer
                    ? $class->lecturer->name
                    : null,

                'start_date' => $schedule->start_date,

                'day' => $schedule->day,

                'start_time' => $schedule->start_time,

                'classroom' => $schedule->classroom,

                'status' => $schedule->status,
            ];
        });

        return response()->json([
            'data' => $data,
        ]);
    }
}