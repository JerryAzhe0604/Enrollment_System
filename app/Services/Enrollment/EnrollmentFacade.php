<?php

namespace App\Services\Enrollment;

use App\Models\User;
use App\Models\ClassScheduleModel;
use App\Models\EnrollmentSelection;
use Carbon\Carbon;
use App\Models\ClassModel;
use App\Models\EnrollmentPlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollmentFacade {

    private EnrollmentDataService $driver;

    public function __construct(EnrollmentDataService $driver) {
        $this->driver = $driver;
    }

    /**
     * Information displayed on the student's enrolment page.
     */
    public function getEnrollmentOverview(User $student): array {
        $this->checkStudent($student);

        $profile = $this->driver->getStudentProfile();
        $term = $this->driver->getStudentTerm();

        $courses = $this->driver->getAvailableCourses(
                $term['study_year'],
                $term['semester']
        );

        $mainCreditHours = $courses
                ->where('course_type', 'Main Course')
                ->sum('credit_hour');

        return [
            'study_year' => $term['study_year'],
            'semester' => $term['semester'],
            'courses' => $courses,
            'main_credit_hours' => $mainCreditHours,
            'minimum_credit_hours' => 16,
            'maximum_credit_hours' => 20,
            'enrollment_eligible' => $profile['enrollment_eligible'],
        ];
    }

    /**
     * Information displayed after clicking View Classes.
     */
    public function getCourseDetails(
            User $student,
            int $courseId
    ): array {
        $overview = $this->getEnrollmentOverview($student);

        // Only allow courses allocated to the student's term.
        $course = $overview['courses']->firstWhere(
                'course_id',
                $courseId
        );

        abort_unless(
                $course,
                404,
                'This course is not available for your year and semester.'
        );

        $requiredSections = $this->driver->getRequiredSections(
                $course->course_code
        );

        return [
            'course' => $course,
            'required_sections' => $requiredSections,
        ];
    }

    public function getAvailableTimeslots(
            User $student,
            int $courseId,
            string $section
    ): array {
        $details = $this->getCourseDetails($student, $courseId);

        abort_unless(
                in_array($section, $details['required_sections'], true),
                404,
                'This class type is not available for this course.'
        );

        // Available class schedules for this course and class type.
        $schedules = ClassScheduleModel::with('classInfo.lecturer')
                ->where('status', 'Active')
                ->whereNotNull('start_date')
                ->whereHas('classInfo', function ($query) use ($courseId, $section) {
                    $query->where('course_id', $courseId)
                            ->where('section', $section)
                            ->where('status', 'Active')
                            ->whereHas('lecturer', function ($query) {
                                $query->where('role', 'lecturer')
                                        ->where('account_status', 'active');
                            });
                })
                ->orderBy('start_date')
                ->orderBy('start_time')
                ->get();

        // Seats occupied by confirmed enrolments and active reservations.
        $occupiedSeats = EnrollmentSelection::holdingSeats()
                ->whereIn('class_id', $schedules->pluck('class_id'))
                ->selectRaw('class_id, COUNT(*) AS total')
                ->groupBy('class_id')
                ->pluck('total', 'class_id');

        // The current student's active plan.
        $plan = EnrollmentPlan::where($this->getPlanData($student))
                ->holdingSeats()
                ->first();

        $selectedClassIds = $plan ? $plan->selections()->pluck('class_id') : collect();

        $selectedSchedules = ClassScheduleModel::with('classInfo.course')
                ->whereIn('class_id', $selectedClassIds)
                ->where('status', 'Active')
                ->whereNotNull('start_date')
                ->get();

        $timeslots = [];

        // Check each available option separately.
        foreach ($schedules as $schedule) {
            $class = $schedule->classInfo;

            $startTime = Carbon::parse($schedule->start_time);
            $endTime = $startTime->copy()->addHours($class->duration);

            $startDate = Carbon::parse($schedule->start_date);
            $endDate = $startDate->copy()->addWeeks(12);

            $occupied = (int) $occupiedSeats->get($class->class_id, 0);
            $availableSeats = max(0, $class->capacity - $occupied);

            $status = $availableSeats > 0 ? 'available' : 'full';

            // Each option has its own list of conflicts.
            $conflicts = [];

            foreach ($selectedSchedules as $selectedSchedule) {
                $selectedClass = $selectedSchedule->classInfo;

                // A different group replaces the previous group
                // for the same course and class type.
                if (
                        $selectedClass->course_id == $courseId && $selectedClass->section === $section
                ) {
                    continue;
                }

                if ($this->schedulesClash($schedule, $selectedSchedule)) {
                    $status = 'conflict';

                    $reservedStart = Carbon::parse(
                            $selectedSchedule->start_time
                    );

                    $reservedEnd = $reservedStart->copy()
                            ->addHours($selectedClass->duration);

                    $conflicts[] = [
                        'course_id' => $selectedClass->course_id,
                        'course_code' => $selectedClass->course->course_code,
                        'course_name' => $selectedClass->course->course_name,
                        'section' => $selectedClass->section,
                        'class_group' => $selectedClass->class_group,
                        'day' => $selectedSchedule->day,
                        'start_time' => $reservedStart->format('g:i A'),
                        'end_time' => $reservedEnd->format('g:i A'),
                    ];
                }
            }

            if ($selectedClassIds->contains($class->class_id)) {
                $status = 'reserved';
            }

            $timeslots[] = [
                'class_id' => $class->class_id,
                'class_group' => $class->class_group,
                'lecturer_name' => $class->lecturer->name,
                'day' => $schedule->day,
                'start_time' => $startTime->format('g:i A'),
                'end_time' => $endTime->format('g:i A'),
                'start_date' => $startDate->format('d M Y'),
                'end_date' => $endDate->format('d M Y'),
                'classroom' => $schedule->classroom,
                'capacity' => $class->capacity,
                'occupied_seats' => $occupied,
                'available_seats' => $availableSeats,
                'status' => $status,
                'conflicts' => $conflicts,
                'can_select' => $status === 'available' && $this->driver->getStudentProfile()['enrollment_eligible'] && !($plan?->isConfirmed() ?? false),
                'can_remove' => $status === 'reserved' && !($plan?->isConfirmed() ?? false),
            ];
        }

        return [
            'course' => $details['course'],
            'required_sections' => $details['required_sections'],
            'section' => $section,
            'timeslots' => $timeslots,
            'plan_confirmed' => $plan?->isConfirmed() ?? false,
            'reservation_seconds' => $plan && !$plan->isConfirmed() ? max(
                    0,
                    (int) ceil(now()->diffInSeconds($plan->expires_at, false))
            ) : null,
        ];
    }

    /**
     * Only active student accounts may access this module.
     */
    private function checkStudent(User $student): void {
        abort_unless(
                $student->role === 'student' && $student->account_status === 'active',
                403,
                'Only active student accounts can access enrollment.'
        );

        $this->driver->assertStudentContext($student);
    }

    private function getPlanData(User $student): array {
        $term = $this->driver->getStudentTerm();

        return [
            'student_id' => $student->id,
            'study_year' => $term['study_year'],
            'semester' => $term['semester'],
        ];
    }

    private function schedulesClash(
            ClassScheduleModel $first,
            ClassScheduleModel $second
    ): bool {
        if ($first->day !== $second->day) {
            return false;
        }

        // Check whether their 13-week periods overlap.
        $firstDate = Carbon::parse($first->start_date);
        $secondDate = Carbon::parse($second->start_date);

        if (
                $firstDate->gt($secondDate->copy()->addWeeks(12)) || $secondDate->gt($firstDate->copy()->addWeeks(12))
        ) {
            return false;
        }

        // Convert times to minutes for an easy comparison.
        $firstTime = explode(':', $first->start_time);
        $secondTime = explode(':', $second->start_time);

        $firstStart = (int) $firstTime[0] * 60 + (int) $firstTime[1];
        $secondStart = (int) $secondTime[0] * 60 + (int) $secondTime[1];

        $firstEnd = $firstStart + $first->classInfo->duration * 60;
        $secondEnd = $secondStart + $second->classInfo->duration * 60;

        return $firstStart < $secondEnd && $secondStart < $firstEnd;
    }

    public function reserveSeat(User $student, int $classId): array {
        return DB::transaction(function () use ($student, $classId) {
                    // Serialize requests from the same student.
                    $student = User::whereKey($student->id)
                            ->lockForUpdate()
                            ->firstOrFail();

                    $this->checkStudent($student);

                    if (!$student->enrollment_eligible) {
                        throw ValidationException::withMessages([
                                    'enrollment' => 'Your account is restricted from enrolling.',
                        ]);
                    }

                    // Lock the class before checking its available seats.
                    $class = ClassModel::whereKey($classId)
                            ->lockForUpdate()
                            ->firstOrFail();

                    ClassScheduleModel::where('class_id', $classId)
                            ->where('status', 'Active')
                            ->lockForUpdate()
                            ->get();

                    $plan = EnrollmentPlan::firstOrCreate(
                            $this->getPlanData($student)
                    );

                    if ($plan->isConfirmed()) {
                        throw ValidationException::withMessages([
                                    'enrollment' => 'Your confirmed selections are locked.',
                        ]);
                    }

                    // Expired plans start again with no previous selections.
                    if ($plan->isExpired()) {
                        $plan->selections()->delete();
                        $plan->expires_at = null;
                        $plan->save();
                    }

                    // Reuse the same availability and clash checks as the display.
                    $data = $this->getAvailableTimeslots(
                            $student,
                            $class->course_id,
                            $class->section
                    );

                    $slot = collect($data['timeslots'])
                            ->firstWhere('class_id', $classId);

                    if (!$slot) {
                        throw ValidationException::withMessages([
                                    'enrollment' => 'This class is no longer available.',
                        ]);
                    }

                    if ($slot['status'] === 'full') {
                        throw ValidationException::withMessages([
                                    'enrollment' => 'This class is full. Choose another group.',
                        ]);
                    }

                    if ($slot['status'] === 'conflict') {
                        throw ValidationException::withMessages([
                                    'enrollment' =>
                                    'This class clashes with another selection. '
                                    . 'Remove or change that selection first.',
                        ]);
                    }

                    // Check again in case the timer expired during this request.
                    if ($plan->isExpired()) {
                        throw ValidationException::withMessages([
                                    'enrollment' =>
                                    'Your reservation expired. Refresh and select again.',
                        ]);
                    }

                    // Replace only this course's selected group for this class type.
                    $plan->selections()->updateOrCreate(
                            [
                                'course_id' => $class->course_id,
                                'section' => $class->section,
                            ],
                            [
                                'class_id' => $class->class_id,
                            ]
                    );

                    // Start the timer only for the first successful selection.
                    if ($plan->expires_at === null) {
                        $plan->expires_at = now()->addMinutes(30);
                        $plan->save();
                    }

                    return [
                        'course_id' => $class->course_id,
                        'section' => $class->section,
                    ];
                }, 3);
    }

    public function removeReservation(User $student, int $classId): array {
        return DB::transaction(function () use ($student, $classId) {
                    $student = User::whereKey($student->id)
                            ->lockForUpdate()
                            ->firstOrFail();

                    $this->checkStudent($student);

                    $class = ClassModel::whereKey($classId)
                            ->lockForUpdate()
                            ->firstOrFail();

                    $plan = EnrollmentPlan::where(
                                    $this->getPlanData($student)
                            )->first();

                    if ($plan && $plan->isConfirmed()) {
                        throw ValidationException::withMessages([
                                    'enrollment' => 'Your confirmed selections are locked.',
                        ]);
                    }

                    if ($plan) {
                        // This deletes only the current student's reservation.
                        $plan->selections()
                                ->where('class_id', $classId)
                                ->delete();

                        if (!$plan->selections()->exists()) {
                            $plan->expires_at = null;
                            $plan->save();
                        }
                    }

                    return [
                        'course_id' => $class->course_id,
                        'section' => $class->section,
                    ];
                }, 3);
    }

    public function getEnrollmentDashboard(User $student): array {
        $overview = $this->getEnrollmentOverview($student);

        // Only confirmed plans and unexpired reservations are displayed.
        $plan = EnrollmentPlan::where($this->getPlanData($student))
                ->holdingSeats()
                ->with([
                    'selections.course',
                    'selections.classInfo.lecturer',
                ])
                ->first();

        $selections = $plan?->selections ?? collect();

        $schedules = ClassScheduleModel::whereIn(
                        'class_id',
                        $selections->pluck('class_id')
                )
                ->where('status', 'Active')
                ->whereNotNull('start_date')
                ->get()
                ->keyBy('class_id');

        $rows = $selections->map(function ($selection) use (
                $schedules,
                $overview
        ) {
            $class = $selection->classInfo;
            $schedule = $schedules->get($selection->class_id);

            $course = $overview['courses']->firstWhere(
                    'course_id',
                    $selection->course_id
            );

            $required = $course ? $this->driver->getRequiredSections($course->course_code) : [];

            $usable = $class && $schedule && $class->status === 'Active' && $class->lecturer?->role === 'lecturer' && $class->lecturer?->account_status === 'active' && $class->course_id == $selection->course_id && $class->section === $selection->section && in_array($selection->section, $required, true);

            $time = 'Unavailable';

            if ($class && $schedule) {
                $start = Carbon::parse($schedule->start_time);

                $time = $start->format('g:i A')
                        . ' – '
                        . $start->copy()
                                ->addHours($class->duration)
                                ->format('g:i A');
            }

            return [
                'course_id' => (int) $selection->course_id,
                'class_id' => (int) $selection->class_id,
                'course_code' => $selection->course?->course_code ?? 'Unavailable course',
                'section' => $selection->section,
                'class_group' => $class?->class_group ?? 'Unavailable',
                'day' => $schedule?->day ?? 'Unavailable',
                'time' => $time,
                'usable' => (bool) $usable,
            ];
        });

        $progress = [];
        $completedCredits = 0;

        foreach ($overview['courses'] as $course) {
            $required = $this->driver->getRequiredSections(
                    $course->course_code
            );

            $groups = $rows
                    ->where('course_id', $course->course_id)
                    ->where('usable', true)
                    ->pluck('class_group', 'section');

            $missing = collect($required)->diff($groups->keys());

            $allSelected = count($required) > 0 && $missing->isEmpty();

            if ($allSelected) {
                // Count the course once, not once per class type.
                $completedCredits += $course->credit_hour;
            }

            $progress[$course->course_id] = [
                'required_sections' => $required,
                'groups' => $groups->all(),
                'selected_count' => count($required) - $missing->count(),
                'required_count' => count($required),
            ];
        }

        return array_merge($overview, [
            'selection_rows' => $rows,
            'course_progress' => $progress,
            'completed_course_credits' => $completedCredits,
            'plan_confirmed' => $plan?->isConfirmed() ?? false,
        ]);
    }

    public function getConfirmedEnrollments(
            int $studentId,
            int $page = 1
    ): array {
        $records = EnrollmentSelection::with('plan')
                ->whereHas('plan', function ($query) use ($studentId) {
                    $query->where('student_id', $studentId)
                            ->where('status', EnrollmentPlan::STATUS_CONFIRMED);
                })
                ->orderBy('id')
                ->paginate(100, ['*'], 'page', $page);

        $data = $records->getCollection()
                ->map(function ($selection) {
                    $plan = $selection->plan;

                    return [
                        'id' => (int) $selection->id,
                        'student_id' => (int) $plan->student_id,
                        'class_id' => (int) $selection->class_id,
                        'course_id' => (int) $selection->course_id,
                        'section' => $selection->section,
                        'status' => $plan->status,
                        'study_year' => (int) $plan->study_year,
                        'semester' => (int) $plan->semester,
                        'confirmed_at' => $plan->confirmed_at?->copy()
                                ->utc()
                                ->format('Y-m-d H:i:s'),
                    ];
                })
                ->values()
                ->all();

        return [
            'message' => 'Confirmed enrollment records retrieved.',
            'data' => $data,
            'meta' => [
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'per_page' => $records->perPage(),
                'total' => $records->total(),
            ],
        ];
    }
}
