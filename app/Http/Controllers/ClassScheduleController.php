<?php

namespace App\Http\Controllers;

use App\Models\ClassScheduleModel;
use App\Models\ClassModel;
use Illuminate\Http\Request;
use App\Strategies\ScheduleContext;

class ClassScheduleController extends Controller {

    // Display all class schedules
    public function index(Request $request) {
        $schedules = ClassScheduleModel::with([
                    'classInfo.course',
                    'classInfo.lecturer'
                ])
                ->orderBy('day')
                ->orderBy('start_time')
                ->get();

        return view('class_schedules.index', compact('schedules'));
    }

    // Show create schedule form
    public function create() {
        $classes = ClassModel::with('course')
                ->where('status', 'Active')
                ->orderBy('course_id')
                ->orderBy('section')
                ->orderBy('class_group')
                ->get();

        return view('class_schedules.create', compact('classes'));
    }

    // Store new schedule
    public function store(Request $request) {
        $validated = $request->validate([
            'class_id' => 'required|exists:classes,class_id',
            'day' => 'required|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
            'start_time' => 'required|date_format:H:i',
            'classroom' => 'required|string|max:30',
            'status' => 'required|in:Active,Inactive',
        ]);

        /*
          |--------------------------------------------------------------------------
          | 1. Check duplicate active class schedule
          |--------------------------------------------------------------------------
          | One class group can only have ONE active weekly schedule.
         */

        if ($validated['status'] === 'Active') {

            $existingClassSchedule = ClassScheduleModel::where(
                            'class_id',
                            $validated['class_id']
                    )
                    ->where('status', 'Active')
                    ->first();

            if ($existingClassSchedule) {
                return back()
                                ->withInput()
                                ->withErrors([
                                    'class_id' =>
                                    'This class group already has an active schedule.'
                ]);
            }
        }


        /*
          |--------------------------------------------------------------------------
          | 2. Get selected class
          |--------------------------------------------------------------------------
         */

        $class = ClassModel::findOrFail($validated['class_id']);

        /*
          |--------------------------------------------------------------------------
          | 3. Strategy Pattern - Determine class duration
          |--------------------------------------------------------------------------
         */

        $scheduleContext = new ScheduleContext();

        $scheduleContext->setStrategyBySection($class->section);

        $duration = $scheduleContext->getDuration();

        /*
          |--------------------------------------------------------------------------
          | 4. Calculate new schedule start and end time
          |--------------------------------------------------------------------------
         */

        $newStart = \Carbon\Carbon::createFromFormat(
                'H:i',
                $validated['start_time']
        );

        $newEnd = $newStart
                ->copy()
                ->addHours($duration);

        /*
          |--------------------------------------------------------------------------
          | 5. Check classroom conflict
          |--------------------------------------------------------------------------
         */

        $existingSchedules = ClassScheduleModel::with('classInfo')
                ->where('day', $validated['day'])
                ->where('classroom', $validated['classroom'])
                ->where('status', 'Active')
                ->get();

        foreach ($existingSchedules as $existingSchedule) {

            $existingClass = $existingSchedule->classInfo;

            // Use Strategy Pattern
            $scheduleContext->setStrategyBySection(
                    $existingClass->section
            );

            $existingDuration = $scheduleContext->getDuration();

            $existingStart = \Carbon\Carbon::createFromFormat(
                    'H:i:s',
                    $existingSchedule->start_time
            );

            $existingEnd = $existingStart
                    ->copy()
                    ->addHours($existingDuration);

            // Check time overlap
            if (
                    $newStart->lt($existingEnd) &&
                    $newEnd->gt($existingStart)
            ) {

                return back()
                                ->withInput()
                                ->withErrors([
                                    'classroom' =>
                                    'This classroom is already occupied on ' .
                                    $validated['day'] .
                                    ' from ' .
                                    $existingStart->format('g:i A') .
                                    ' to ' .
                                    $existingEnd->format('g:i A') .
                                    '.'
                ]);
            }
        }


        /*
          |--------------------------------------------------------------------------
          | 6. Check lecturer conflict
          |--------------------------------------------------------------------------
         */

        $lecturerSchedules = ClassScheduleModel::with('classInfo')
                ->where('day', $validated['day'])
                ->where('status', 'Active')
                ->whereHas('classInfo', function ($query) use ($class) {
                    $query->where(
                            'lecturer_id',
                            $class->lecturer_id
                    );
                })
                ->get();

        foreach ($lecturerSchedules as $lecturerSchedule) {

            $lecturerClass = $lecturerSchedule->classInfo;

            // Use Strategy Pattern
            $scheduleContext->setStrategyBySection(
                    $lecturerClass->section
            );

            $lecturerDuration = $scheduleContext->getDuration();

            $lecturerStart = \Carbon\Carbon::createFromFormat(
                    'H:i:s',
                    $lecturerSchedule->start_time
            );

            $lecturerEnd = $lecturerStart
                    ->copy()
                    ->addHours($lecturerDuration);

            // Check lecturer time overlap
            if (
                    $newStart->lt($lecturerEnd) &&
                    $newEnd->gt($lecturerStart)
            ) {

                return back()
                                ->withInput()
                                ->withErrors([
                                    'class_id' =>
                                    'This lecturer already has another class on ' .
                                    $validated['day'] .
                                    ' from ' .
                                    $lecturerStart->format('g:i A') .
                                    ' to ' .
                                    $lecturerEnd->format('g:i A') .
                                    '.'
                ]);
            }
        }


        /*
          |--------------------------------------------------------------------------
          | 7. Create schedule
          |--------------------------------------------------------------------------
         */

        ClassScheduleModel::create($validated);

        return redirect()
                        ->route('class-schedules.index')
                        ->with(
                                'success',
                                'Class schedule created successfully.'
                        );
    }

    // Show edit schedule form
    public function edit($id) {
        $schedule = ClassScheduleModel::findOrFail($id);

        $classes = ClassModel::with('course')
                ->where('status', 'Active')
                ->orderBy('course_id')
                ->orderBy('section')
                ->orderBy('class_group')
                ->get();

        return view(
                'class_schedules.edit',
                compact('schedule', 'classes')
        );
    }

    // Update schedule
    public function update(Request $request, $id) {
        $schedule = ClassScheduleModel::findOrFail($id);

        $validated = $request->validate([
            'class_id' => 'required|exists:classes,class_id',
            'day' => 'required|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
            'start_time' => 'required|date_format:H:i',
            'classroom' => 'required|string|max:30',
            'status' => 'required|in:Active,Inactive',
        ]);

        /*
          |--------------------------------------------------------------------------
          | 1. Check duplicate active class schedule
          |--------------------------------------------------------------------------
          | Ignore the schedule currently being edited.
         */

        if ($validated['status'] === 'Active') {

            $existingClassSchedule = ClassScheduleModel::where(
                            'class_id',
                            $validated['class_id']
                    )
                    ->where('status', 'Active')
                    ->where('schedule_id', '!=', $id)
                    ->first();

            if ($existingClassSchedule) {
                return back()
                                ->withInput()
                                ->withErrors([
                                    'class_id' =>
                                    'This class group already has another active schedule.'
                ]);
            }
        }


        /*
          |--------------------------------------------------------------------------
          | 2. Get selected class
          |--------------------------------------------------------------------------
         */

        $class = ClassModel::findOrFail($validated['class_id']);

        /*
          |--------------------------------------------------------------------------
          | 3. Strategy Pattern - Determine duration
          |--------------------------------------------------------------------------
         */

        $scheduleContext = new ScheduleContext();

        $scheduleContext->setStrategyBySection($class->section);

        $duration = $scheduleContext->getDuration();

        /*
          |--------------------------------------------------------------------------
          | 4. Calculate new start and end time
          |--------------------------------------------------------------------------
         */

        $newStart = \Carbon\Carbon::createFromFormat(
                'H:i',
                $validated['start_time']
        );

        $newEnd = $newStart
                ->copy()
                ->addHours($duration);

        /*
          |--------------------------------------------------------------------------
          | 5. Check classroom conflict
          |--------------------------------------------------------------------------
         */

        $existingSchedules = ClassScheduleModel::with('classInfo')
                ->where('schedule_id', '!=', $id)
                ->where('day', $validated['day'])
                ->where('classroom', $validated['classroom'])
                ->where('status', 'Active')
                ->get();

        foreach ($existingSchedules as $existingSchedule) {

            $existingClass = $existingSchedule->classInfo;

            // Use Strategy Pattern
            $scheduleContext->setStrategyBySection(
                    $existingClass->section
            );

            $existingDuration = $scheduleContext->getDuration();

            $existingStart = \Carbon\Carbon::createFromFormat(
                    'H:i:s',
                    $existingSchedule->start_time
            );

            $existingEnd = $existingStart
                    ->copy()
                    ->addHours($existingDuration);

            // Check time overlap
            if (
                    $newStart->lt($existingEnd) &&
                    $newEnd->gt($existingStart)
            ) {

                return back()
                                ->withInput()
                                ->withErrors([
                                    'classroom' =>
                                    'This classroom is already occupied on ' .
                                    $validated['day'] .
                                    ' from ' .
                                    $existingStart->format('g:i A') .
                                    ' to ' .
                                    $existingEnd->format('g:i A') .
                                    '.'
                ]);
            }
        }


        /*
          |--------------------------------------------------------------------------
          | 6. Check lecturer conflict
          |--------------------------------------------------------------------------
         */

        $lecturerSchedules = ClassScheduleModel::with('classInfo')
                ->where('schedule_id', '!=', $id)
                ->where('day', $validated['day'])
                ->where('status', 'Active')
                ->whereHas('classInfo', function ($query) use ($class) {
                    $query->where(
                            'lecturer_id',
                            $class->lecturer_id
                    );
                })
                ->get();

        foreach ($lecturerSchedules as $lecturerSchedule) {

            $lecturerClass = $lecturerSchedule->classInfo;

            // Use Strategy Pattern
            $scheduleContext->setStrategyBySection(
                    $lecturerClass->section
            );

            $lecturerDuration = $scheduleContext->getDuration();

            $lecturerStart = \Carbon\Carbon::createFromFormat(
                    'H:i:s',
                    $lecturerSchedule->start_time
            );

            $lecturerEnd = $lecturerStart
                    ->copy()
                    ->addHours($lecturerDuration);

            // Check lecturer time overlap
            if (
                    $newStart->lt($lecturerEnd) &&
                    $newEnd->gt($lecturerStart)
            ) {

                return back()
                                ->withInput()
                                ->withErrors([
                                    'class_id' =>
                                    'This lecturer already has another class on ' .
                                    $validated['day'] .
                                    ' from ' .
                                    $lecturerStart->format('g:i A') .
                                    ' to ' .
                                    $lecturerEnd->format('g:i A') .
                                    '.'
                ]);
            }
        }


        /*
          |--------------------------------------------------------------------------
          | 7. Update schedule
          |--------------------------------------------------------------------------
         */

        $schedule->update($validated);

        return redirect()
                        ->route('class-schedules.index')
                        ->with(
                                'success',
                                'Class schedule updated successfully.'
                        );
    }

    // Delete schedule
    public function delete($id) {
        $schedule = ClassScheduleModel::findOrFail($id);

        $schedule->delete();

        return redirect()
                        ->route('class-schedules.index')
                        ->with(
                                'success',
                                'Class schedule deleted successfully.'
                        );
    }
}
