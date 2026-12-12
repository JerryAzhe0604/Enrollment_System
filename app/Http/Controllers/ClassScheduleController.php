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
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClassScheduleController extends Controller {

    private const TOTAL_WEEKS = 13;

    public function index(Request $request) {
        if ($request->user()->role === 'lecturer') {
            return redirect()->route('class-schedules.timetable');
        }

        $query = ClassScheduleModel::with([
            'classInfo.course',
            'classInfo.lecturer',
        ]);

        if ($request->filled('lecturer')) {
            $lecturer = $request->input('lecturer');

            $query->whereHas(
                    'classInfo.lecturer',
                    function ($query) use ($lecturer) {
                        $query->where(
                                'name',
                                'LIKE',
                                '%' . $lecturer . '%'
                        );
                    }
            );
        }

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

    public function create() {
        $classes = $this->getActiveClasses();

        return view(
                'class_schedules.create',
                compact('classes')
        );
    }

    public function store(Request $request) {

        $validated = $this->validateSchedule($request);

        $startDate = Carbon::parse(
                $validated['start_date']
        );

        $validated['day'] = $startDate->format('l');

        if ($validated['day'] === 'Sunday') {
            return back()
                            ->withInput()
                            ->withErrors([
                                'start_date' =>
                                'Sunday is not available for class scheduling.'
            ]);
        }



        $class = ClassModel::findOrFail(
                $validated['class_id']
        );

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



        ClassScheduleModel::create($validated);

        return redirect()
                        ->route('class-schedules.index')
                        ->with(
                                'success',
                                'Class schedule created successfully for 13 weeks.'
                        );
    }

    public function edit($id) {
        $schedule = ClassScheduleModel::findOrFail($id);

        $classes = $this->getActiveClasses();

        return view(
                'class_schedules.edit',
                compact('schedule', 'classes')
        );
    }

    public function update(Request $request, $id) {
        $validated = $this->validateSchedule($request);

        $validated['day'] = Carbon::parse(
                        $validated['start_date']
                )->format('l');

        if ($validated['day'] === 'Sunday') {
            throw ValidationException::withMessages([
                        'start_date' =>
                        'Sunday is not available for class scheduling.',
            ]);
        }

        $this->withLockedSchedule(
                (int) $id,
                [(int) $validated['class_id']],
                function ($schedule, $classes) use ($validated) {

                    $hasStudents = $schedule->enrollments()
                            ->holdingSeats()
                            ->exists();

                    if (
                            $hasStudents && $validated['status'] === 'Inactive'
                    ) {
                        throw ValidationException::withMessages([
                                    'status' =>
                                    'This schedule cannot be made inactive because '
                                    . 'students have active reservations or confirmed enrollments.',
                        ]);
                    }



                    if (
                            $hasStudents && (int) $schedule->class_id !== (int) $validated['class_id']
                    ) {
                        throw ValidationException::withMessages([
                                    'class_id' =>
                                    'This schedule cannot be moved to another class '
                                    . 'while students have active reservations or confirmed enrollments.',
                        ]);
                    }

                    $class = $classes->get(
                            (int) $validated['class_id']
                    );

                    $duplicateError = $this->checkDuplicateSchedule(
                            $class->class_id,
                            $validated['status'],
                            $schedule->schedule_id
                    );

                    if ($duplicateError) {
                        throw ValidationException::withMessages([
                                    'class_id' => $duplicateError,
                        ]);
                    }


                    $classroomError = $this->checkClassroomConflict(
                            $validated,
                            $class,
                            $schedule->schedule_id
                    );

                    if ($classroomError) {
                        throw ValidationException::withMessages([
                                    'classroom' => $classroomError,
                        ]);
                    }


                    $lecturerError = $this->checkLecturerConflict(
                            $validated,
                            $class,
                            $schedule->schedule_id
                    );

                    if ($lecturerError) {
                        throw ValidationException::withMessages([
                                    'class_id' => $lecturerError,
                        ]);
                    }

                    $schedule->update($validated);
                }
        );

        return redirect()
                        ->route('class-schedules.index')
                        ->with(
                                'success',
                                'Class schedule updated successfully for 13 weeks.'
                        );
    }

    public function delete($id) {
        try {
            $this->withLockedSchedule(
                    (int) $id,
                    [],
                    function ($schedule, $classes) {
                        if (
                                        $schedule->enrollments()
                                        ->holdingSeats()
                                        ->exists()
                        ) {
                            throw ValidationException::withMessages([
                                        'schedule' =>
                                        'This schedule cannot be deleted because '
                                        . 'students have active reservations or confirmed enrollments.',
                            ]);
                        }

                        $schedule->delete();
                    }
            );
        } catch (ValidationException $exception) {
            return redirect()
                            ->route('class-schedules.index')
                            ->with(
                                    'error',
                                    collect($exception->errors())
                                    ->flatten()
                                    ->first()
                            );
        }

        return redirect()
                        ->route('class-schedules.index')
                        ->with(
                                'success',
                                'Class schedule deleted successfully.'
                        );
    }

    private function withLockedSchedule(
            int $scheduleId,
            array $additionalClassIds,
            callable $action
    ) {


        $expectedClassId = (int) ClassScheduleModel::findOrFail(
                        $scheduleId
                )->class_id;

        $classIds = collect([
                    $expectedClassId,
                    ...$additionalClassIds,
                ])
                ->map(fn($id) => (int) $id)
                ->unique()
                ->sort()
                ->values()
                ->all();

        return DB::transaction(function () use (
                        $scheduleId,
                        $expectedClassId,
                        $classIds,
                        $action
                ) {


                    $classes = ClassModel::whereIn(
                                    'class_id',
                                    $classIds
                            )
                            ->orderBy('class_id')
                            ->lockForUpdate()
                            ->get()
                            ->keyBy('class_id');

                    abort_unless(
                            $classes->count() === count($classIds),
                            404
                    );

                    $schedule = ClassScheduleModel::whereKey(
                                    $scheduleId
                            )
                            ->lockForUpdate()
                            ->firstOrFail();

                    if ((int) $schedule->class_id !== $expectedClassId) {
                        throw ValidationException::withMessages([
                                    'class_id' =>
                                    'This schedule changed. Reload the page and try again.',
                        ]);
                    }

                    return $action($schedule, $classes);
                }, 3);
    }

    private function validateSchedule(Request $request) {
        return $request->validate([
                    'class_id' => 'required|exists:classes,class_id',
                    'start_date' => 'required|date',
                    'start_time' => 'required|date_format:H:i',
                    'classroom' => 'required|string|max:30',
                    'status' => 'required|in:Active,Inactive',
        ]);
    }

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

    private function checkDuplicateSchedule(
            $classId,
            $status,
            $ignoreScheduleId = null
    ) {

        if ($status !== 'Active') {
            return null;
        }


        $query = ClassScheduleModel::where(
                        'class_id',
                        $classId
                )
                ->where('status', 'Active');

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

    private function checkClassroomConflict(
            array $validated,
            ClassModel $class,
            $ignoreScheduleId = null
    ) {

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

        if ($ignoreScheduleId !== null) {
            $query->where(
                    'schedule_id',
                    '!=',
                    $ignoreScheduleId
            );
        }


        $existingSchedules = $query->get();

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

    private function checkLecturerConflict(
            array $validated,
            ClassModel $class,
            $ignoreScheduleId = null
    ) {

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

        if ($ignoreScheduleId !== null) {
            $query->where(
                    'schedule_id',
                    '!=',
                    $ignoreScheduleId
            );
        }


        $lecturerSchedules = $query->get();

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

    private function getClassDuration($section) {
        $scheduleContext = new ScheduleContext();

        $scheduleContext->setStrategyBySection(
                $section
        );

        return $scheduleContext->getDuration();
    }

    private function getScheduleEndDate(
            Carbon $startDate
    ) {
        return $startDate
                        ->copy()
                        ->addWeeks(
                                self::TOTAL_WEEKS - 1
                        );
    }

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

    public function lecturerTimetable() {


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

        foreach ($schedules as $schedule) {


            $duration = $this->getClassDuration(
                    $schedule->classInfo->section
            );

            $start = Carbon::createFromFormat(
                    'H:i:s',
                    $schedule->start_time
            );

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
