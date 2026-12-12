<?php

namespace App\Http\Controllers;

use App\Models\ClassScheduleModel;
use App\Models\ClassModel;
use App\Strategies\ScheduleContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Http\Client\ConnectionException;

class ClassScheduleController extends Controller {

    private const TOTAL_WEEKS = 13;

    /*
      |--------------------------------------------------------------------------
      | Display all schedules
      |--------------------------------------------------------------------------
     */

    public function index(Request $request) {
        // Load schedule together with course and lecturer information
        $query = ClassScheduleModel::with([
            'classInfo.course',
            'classInfo.lecturer'
        ]);

        // Admin can search schedules by lecturer name
        if ($request->filled('lecturer')) {

            $lecturer = $request->input('lecturer');

            $query->whereHas('classInfo.lecturer', function ($q) use ($lecturer) {

                $q->where(
                        'name',
                        'LIKE',
                        '%' . $lecturer . '%'
                );
            });
        }

        //Sort schedules by date and time
        $schedules = $query
                ->orderBy('start_date')
                ->orderBy('start_time')
                ->paginate(9)
                ->withQueryString();

        return view(
                'class_schedules.index',
                compact('schedules')
        );
    }

    /*
      |--------------------------------------------------------------------------
      | Show create form
      |--------------------------------------------------------------------------
     */

    public function create() {
        $classes = $this->getActiveClasses();

        return view(
                'class_schedules.create',
                compact('classes')
        );
    }

    /*
      |--------------------------------------------------------------------------
      | Store new schedule
      |--------------------------------------------------------------------------
     */

    public function store(Request $request) {
        // Validate input
        $validated = $this->validateSchedule($request);

        // Dependency Validation:
        // A class schedule cannot be made inactive
        // if students have already enrolled in the class.
        if (
                $schedule->status === 'Active' &&
                $validated['status'] === 'Inactive' &&
                $schedule->enrollments()->exists()
        ) {
            return back()
                            ->withInput()
                            ->withErrors([
                                'status' =>
                                'This class schedule cannot be made inactive because students have already enrolled in this class.'
            ]);
        }

        // Get start date and automatically determine day
        $startDate = Carbon::parse(
                $validated['start_date']
        );

        $validated['day'] = $startDate->format('l');

        // Sunday is not allowed
        if ($validated['day'] === 'Sunday') {
            return back()
                            ->withInput()
                            ->withErrors([
                                'start_date' =>
                                'Sunday is not available for class scheduling.'
            ]);
        }


        // Get selected class
        $class = ClassModel::findOrFail(
                $validated['class_id']
        );

        // Check duplicate active schedule
        $duplicateError = $this->checkDuplicateSchedule(
                $validated['class_id'],
                $validated['status']
        );

        if ($duplicateError) {
            return back()
                            ->withInput()
                            ->withErrors([
                                'class_id' => $duplicateError
            ]);
        }


        // Check classroom conflict
        $classroomError = $this->checkClassroomConflict(
                $validated,
                $class
        );

        if ($classroomError) {
            return back()
                            ->withInput()
                            ->withErrors([
                                'classroom' => $classroomError
            ]);
        }


        // Check lecturer conflict
        $lecturerError = $this->checkLecturerConflict(
                $validated,
                $class
        );

        if ($lecturerError) {
            return back()
                            ->withInput()
                            ->withErrors([
                                'class_id' => $lecturerError
            ]);
        }


        // Create schedule
        ClassScheduleModel::create($validated);

        return redirect()
                        ->route('class-schedules.index')
                        ->with(
                                'success',
                                'Class schedule created successfully for 13 weeks.'
                        );
    }

    /*
      |--------------------------------------------------------------------------
      | Show edit form
      |--------------------------------------------------------------------------
     */

    public function edit($id) {
        $schedule = ClassScheduleModel::findOrFail($id);

        $classes = $this->getActiveClasses();

        return view(
                'class_schedules.edit',
                compact('schedule', 'classes')
        );
    }

    /*
      |--------------------------------------------------------------------------
      | Update schedule
      |--------------------------------------------------------------------------
     */

    public function update(Request $request, $id) {
        $schedule = ClassScheduleModel::findOrFail($id);

        // Validate input
        $validated = $this->validateSchedule($request);

        // Get start date and automatically determine day
        $startDate = Carbon::parse(
                $validated['start_date']
        );

        $validated['day'] = $startDate->format('l');

        // Sunday is not allowed
        if ($validated['day'] === 'Sunday') {
            return back()
                            ->withInput()
                            ->withErrors([
                                'start_date' =>
                                'Sunday is not available for class scheduling.'
            ]);
        }


        // Get selected class
        $class = ClassModel::findOrFail(
                $validated['class_id']
        );

        // Check duplicate active schedule
        // Ignore the schedule currently being edited
        $duplicateError = $this->checkDuplicateSchedule(
                $validated['class_id'],
                $validated['status'],
                $id
        );

        if ($duplicateError) {
            return back()
                            ->withInput()
                            ->withErrors([
                                'class_id' => $duplicateError
            ]);
        }


        // Check classroom conflict
        $classroomError = $this->checkClassroomConflict(
                $validated,
                $class,
                $id
        );

        if ($classroomError) {
            return back()
                            ->withInput()
                            ->withErrors([
                                'classroom' => $classroomError
            ]);
        }


        // Check lecturer conflict
        $lecturerError = $this->checkLecturerConflict(
                $validated,
                $class,
                $id
        );

        if ($lecturerError) {
            return back()
                            ->withInput()
                            ->withErrors([
                                'class_id' => $lecturerError
            ]);
        }


        // Update schedule
        $schedule->update($validated);

        return redirect()
                        ->route('class-schedules.index')
                        ->with(
                                'success',
                                'Class schedule updated successfully for 13 weeks.'
                        );
    }

    /*
      |--------------------------------------------------------------------------
      | Delete schedule
      |--------------------------------------------------------------------------
     */

    public function delete($id) {
        $schedule = ClassScheduleModel::findOrFail($id);

        // Dependency Validation:
        // A class schedule cannot be deleted
        // if students have already enrolled in the class.
        if ($schedule->enrollments()->exists()) {

            return redirect()
                            ->route('class-schedules.index')
                            ->with(
                                    'error',
                                    'This class schedule cannot be deleted because students have already enrolled in this class.'
                            );
        }

        $schedule->delete();

        return redirect()
                        ->route('class-schedules.index')
                        ->with(
                                'success',
                                'Class schedule deleted successfully.'
                        );
    }

    /*
      |--------------------------------------------------------------------------
      | Validate schedule input
      |--------------------------------------------------------------------------
     */

    private function validateSchedule(Request $request) {
        return $request->validate([
                    'class_id' =>
                    'required|exists:classes,class_id',
                    'start_date' =>
                    'required|date',
                    'start_time' =>
                    'required|date_format:H:i',
                    'classroom' =>
                    'required|string|max:30',
                    'status' =>
                    'required|in:Active,Inactive',
        ]);
    }

    /*
      |--------------------------------------------------------------------------
      | Get active classes
      |--------------------------------------------------------------------------
     */

    private function getActiveClasses() {
        $url = config(
                'class_management_services.class_service.url'
        );

        $token = config(
                'class_management_services.class_service.token'
        );

        try {
            $response = Http::withToken($token)
                    ->acceptJson()
                    ->withHeaders([
                        'X-Request-ID' => (string) Str::uuid(),
                    ])
                    ->timeout(5)
                    ->get(
                            $url . '/api/classes'
                    );
        } catch (ConnectionException $exception) {
            abort(
                    503,
                    'Class Management Web Service is unavailable.'
            );
        }

        if (!$response->successful()) {
            abort(
                    503,
                    'Class Management Web Service returned an error.'
            );
        }

        $classes = $response->json('data', []);

        return collect($classes)
                        ->where('status', 'Active')
                        ->values();
    }

    /*
      |--------------------------------------------------------------------------
      | Check duplicate active schedule
      |--------------------------------------------------------------------------
     */

    private function checkDuplicateSchedule(
            $classId,
            $status,
            $ignoreScheduleId = null
    ) {
        // Inactive schedules do not need this check
        if ($status !== 'Active') {
            return null;
        }


        $query = ClassScheduleModel::where(
                        'class_id',
                        $classId
                )
                ->where('status', 'Active');

        // Used when editing
        if ($ignoreScheduleId !== null) {
            $query->where(
                    'schedule_id',
                    '!=',
                    $ignoreScheduleId
            );
        }


        if ($query->exists()) {
            return 'This class group already has an active schedule.';
        }


        return null;
    }

    /*
      |--------------------------------------------------------------------------
      | Check classroom conflict
      |--------------------------------------------------------------------------
     */

    private function checkClassroomConflict(
            array $validated,
            ClassModel $class,
            $ignoreScheduleId = null
    ) {
        // Inactive schedules do not cause conflicts
        if ($validated['status'] !== 'Active') {
            return null;
        }


        $query = ClassScheduleModel::with('classInfo')
                ->where('day', $validated['day'])
                ->where(
                        'classroom',
                        $validated['classroom']
                )
                ->where('status', 'Active');

        // Used when editing
        if ($ignoreScheduleId !== null) {
            $query->where(
                    'schedule_id',
                    '!=',
                    $ignoreScheduleId
            );
        }


        $existingSchedules = $query->get();

        // Get new schedule duration using Strategy Pattern
        $newDuration = $this->getClassDuration(
                $class->section
        );

        $newStart = Carbon::createFromFormat(
                'H:i',
                $validated['start_time']
        );

        $newEnd = $newStart
                ->copy()
                ->addHours($newDuration);

        $newStartDate = Carbon::parse(
                $validated['start_date']
        );

        $newEndDate = $this->getScheduleEndDate(
                $newStartDate
        );

        foreach ($existingSchedules as $existingSchedule) {

            $existingStartDate = Carbon::parse(
                    $existingSchedule->start_date
            );

            $existingEndDate = $this->getScheduleEndDate(
                    $existingStartDate
            );

            // If the 13-week periods do not overlap,
            // there is no conflict
            if (!$this->hasDateOverlap(
                            $newStartDate,
                            $newEndDate,
                            $existingStartDate,
                            $existingEndDate
                    )) {
                continue;
            }


            $existingDuration = $this->getClassDuration(
                    $existingSchedule->classInfo->section
            );

            $existingStart = Carbon::createFromFormat(
                    'H:i:s',
                    $existingSchedule->start_time
            );

            $existingEnd = $existingStart
                    ->copy()
                    ->addHours($existingDuration);

            if ($this->hasTimeOverlap(
                            $newStart,
                            $newEnd,
                            $existingStart,
                            $existingEnd
                    )) {
                return
                        'This classroom has a conflicting class during the 13-week schedule period from ' .
                        $existingStart->format('g:i A') .
                        ' to ' .
                        $existingEnd->format('g:i A') .
                        '.';
            }
        }


        return null;
    }

    /*
      |--------------------------------------------------------------------------
      | Check lecturer conflict
      |--------------------------------------------------------------------------
     */

    private function checkLecturerConflict(
            array $validated,
            ClassModel $class,
            $ignoreScheduleId = null
    ) {
        // Inactive schedules do not cause conflicts
        if ($validated['status'] !== 'Active') {
            return null;
        }


        $query = ClassScheduleModel::with('classInfo')
                ->where('day', $validated['day'])
                ->where('status', 'Active')
                ->whereHas(
                        'classInfo',
                        function ($query) use ($class) {
                            $query->where(
                                    'lecturer_id',
                                    $class->lecturer_id
                            );
                        }
                );

        // Used when editing
        if ($ignoreScheduleId !== null) {
            $query->where(
                    'schedule_id',
                    '!=',
                    $ignoreScheduleId
            );
        }


        $lecturerSchedules = $query->get();

        // Get new schedule duration using Strategy Pattern
        $newDuration = $this->getClassDuration(
                $class->section
        );

        $newStart = Carbon::createFromFormat(
                'H:i',
                $validated['start_time']
        );

        $newEnd = $newStart
                ->copy()
                ->addHours($newDuration);

        $newStartDate = Carbon::parse(
                $validated['start_date']
        );

        $newEndDate = $this->getScheduleEndDate(
                $newStartDate
        );

        foreach ($lecturerSchedules as $lecturerSchedule) {

            $existingStartDate = Carbon::parse(
                    $lecturerSchedule->start_date
            );

            $existingEndDate = $this->getScheduleEndDate(
                    $existingStartDate
            );

            if (!$this->hasDateOverlap(
                            $newStartDate,
                            $newEndDate,
                            $existingStartDate,
                            $existingEndDate
                    )) {
                continue;
            }


            $existingDuration = $this->getClassDuration(
                    $lecturerSchedule->classInfo->section
            );

            $existingStart = Carbon::createFromFormat(
                    'H:i:s',
                    $lecturerSchedule->start_time
            );

            $existingEnd = $existingStart
                    ->copy()
                    ->addHours($existingDuration);

            if ($this->hasTimeOverlap(
                            $newStart,
                            $newEnd,
                            $existingStart,
                            $existingEnd
                    )) {
                return
                        'This lecturer has another class at the same time during the 13-week schedule period.';
            }
        }


        return null;
    }

    /*
      |--------------------------------------------------------------------------
      | Get class duration using Strategy Pattern
      |--------------------------------------------------------------------------
     */

    private function getClassDuration($section) {
        $scheduleContext = new ScheduleContext();

        $scheduleContext->setStrategyBySection(
                $section
        );

        return $scheduleContext->getDuration();
    }

    /*
      |--------------------------------------------------------------------------
      | Calculate Week 13 end date
      |--------------------------------------------------------------------------
     */

    private function getScheduleEndDate(
            Carbon $startDate
    ) {
        return $startDate
                        ->copy()
                        ->addWeeks(
                                self::TOTAL_WEEKS - 1
                        );
    }

    /*
      |--------------------------------------------------------------------------
      | Check whether two schedule date ranges overlap
      |--------------------------------------------------------------------------
     */

    private function hasDateOverlap(
            Carbon $newStartDate,
            Carbon $newEndDate,
            Carbon $existingStartDate,
            Carbon $existingEndDate
    ) {
        return $newStartDate->lte(
                        $existingEndDate
                ) &&
                $newEndDate->gte(
                        $existingStartDate
                );
    }

    /*
      |--------------------------------------------------------------------------
      | Check whether two class times overlap
      |--------------------------------------------------------------------------
     */

    private function hasTimeOverlap(
            Carbon $newStart,
            Carbon $newEnd,
            Carbon $existingStart,
            Carbon $existingEnd
    ) {
        return $newStart->lt(
                        $existingEnd
                ) &&
                $newEnd->gt(
                        $existingStart
                );
    }

    /*
      |--------------------------------------------------------------------------
      | Lecturer Timetable
      |--------------------------------------------------------------------------
     */

    public function lecturerTimetable() {

        // Only Lecturer can access My Timetable
        if (auth()->user()->role !== 'lecturer') {
            abort(403, 'Unauthorized access.');
        }

        $lecturerId = auth()->id();

        $schedules = ClassScheduleModel::with([
                    'classInfo.course',
                    'classInfo.lecturer'
                ])
                ->where('status', 'Active')
                ->whereHas('classInfo', function ($query) use ($lecturerId) {
                    $query->where('lecturer_id', $lecturerId);
                })
                ->orderBy('start_date')
                ->orderBy('start_time')
                ->get();

        /*
          |--------------------------------------------------------------------------
          | Calculate timetable duration using Strategy Pattern
          |--------------------------------------------------------------------------
         */

        foreach ($schedules as $schedule) {

            // Get duration from Schedule Strategy
            $duration = $this->getClassDuration(
                    $schedule->classInfo->section
            );

            $start = Carbon::createFromFormat(
                    'H:i:s',
                    $schedule->start_time
            );

            // Add calculated values for timetable display
            $schedule->duration_minutes = $duration * 60;

            $schedule->display_end_time = $start
                    ->copy()
                    ->addHours($duration)
                    ->format('H:i');
        }

        return view(
                'class_schedules.timetable',
                compact('schedules')
        );
    }
}
