<?php

namespace App\Services\Enrollment;

use App\Models\ClassModel;
use App\Models\ClassScheduleModel;
use App\Models\CourseModel;
use App\Models\EnrollmentPlan;
use App\Models\EnrollmentSelection;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollmentConfirmationService {

    public function __construct(
            private EnrollmentFacade $facade,
            private EnrollmentDataService $driver
    ) {
        
    }

    private function planKey(User $student): array {
        $this->driver->assertStudentContext($student);

        return [
            'student_id' => $student->id,
            ...$this->driver->getStudentTerm(),
        ];
    }

    public function review(User $student): array {
        $overview = $this->facade->getEnrollmentOverview($student);

        $plan = EnrollmentPlan::where(
                        $this->planKey($student)
                )->first();

        return $this->buildReview($student, $plan, $overview);
    }

    public function confirm(User $student, string $reviewToken): void {
        DB::transaction(function () use ($student, $reviewToken) {
            // Serialize enrollment changes from the same student.
            $student = User::whereKey($student->id)
                    ->lockForUpdate()
                    ->firstOrFail();

            abort_unless(
                    $student->role === 'student' && $student->account_status === 'active',
                    403
            );

            $plan = EnrollmentPlan::where($this->planKey($student))
                    ->lockForUpdate()
                    ->first();

            if (!$plan) {
                throw ValidationException::withMessages([
                            'enrollment' =>
                            'Select your classes before confirming.',
                ]);
            }

            // Repeated submissions do not consume seats twice.
            if ($plan->isConfirmed()) {
                return;
            }

            $selections = $plan->selections()
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

            $classIds = $selections->pluck('class_id')
                    ->unique()
                    ->sort()
                    ->values();

            // Use a consistent lock order for competing requests.
            $classes = ClassModel::whereIn('class_id', $classIds)
                    ->orderBy('class_id')
                    ->lockForUpdate()
                    ->get();

            ClassScheduleModel::whereIn('class_id', $classIds)
                    ->orderBy('schedule_id')
                    ->lockForUpdate()
                    ->get();

            CourseModel::whereIn(
                            'course_id',
                            $selections->pluck('course_id')
                    )
                    ->orderBy('course_id')
                    ->lockForUpdate()
                    ->get();

            User::whereIn(
                            'id',
                            $classes->pluck('lecturer_id')->unique()
                    )
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

            // Recheck everything after acquiring the locks.
            $overview = $this->facade->getEnrollmentOverview($student);
            $review = $this->buildReview($student, $plan, $overview);

            if ($review['issues']) {
                throw ValidationException::withMessages([
                            'enrollment' => $review['issues'],
                ]);
            }

            // Detect changes made after the review page was loaded.
            if (!hash_equals($review['review_token'], $reviewToken)) {
                throw ValidationException::withMessages([
                            'enrollment' =>
                            'Your plan or class details changed. '
                            . 'Review the timetable again before confirming.',
                ]);
            }

            if ($plan->isExpired()) {
                throw ValidationException::withMessages([
                            'enrollment' =>
                            'Your reservation expired. '
                            . 'Select your classes again.',
                ]);
            }

            $snapshot = [
                'slots' => $review['slots'],
                'credit_hours' => $review['credit_hours'],
                'study_year' => $review['study_year'],
                'semester' => $review['semester'],
                'minimum_credit_hours' =>
                $review['minimum_credit_hours'],
                'maximum_credit_hours' =>
                $review['maximum_credit_hours'],
            ];

            $plan->status = EnrollmentPlan::STATUS_CONFIRMED;
            $plan->confirmed_at = now();
            $plan->confirmed_credit_hours = $review['credit_hours'];
            $plan->timetable_snapshot = $snapshot;
            $plan->expires_at = null;
            $plan->save();
        }, 3);
    }

    private function buildReview(
            User $student,
            ?EnrollmentPlan $plan,
            array $overview
    ): array {
        $base = [
            'study_year' => $overview['study_year'],
            'semester' => $overview['semester'],
            'minimum_credit_hours' =>
            $overview['minimum_credit_hours'],
            'maximum_credit_hours' =>
            $overview['maximum_credit_hours'],
        ];

        // Confirmed timetables use their saved snapshot.
        if ($plan?->isConfirmed()) {
            $snapshot = $plan->timetable_snapshot ?? [];

            return array_merge($base, $snapshot, [
                'slots' => $snapshot['slots'] ?? [],
                'credit_hours' => $plan->confirmed_credit_hours ?? 0,
                'plan_confirmed' => true,
                'confirmed_at' =>
                $plan->confirmed_at?->format('d M Y, g:i A'),
                'expires_at' => null,
                'issues' => isset($snapshot['slots']) ? [] : [
            'The saved timetable is unavailable. '
            . 'Please contact the administrator.',
                ],
                'review_token' => '',
                'can_confirm' => false,
            ]);
        }

        $issues = [];

        if (!$overview['enrollment_eligible']) {
            $issues[] = 'Your account is restricted from enrolling.';
        }

        if (!$plan || $plan->status !== EnrollmentPlan::STATUS_DRAFT) {
            $issues[] = 'No draft enrollment plan is available.';
        }

        if (!$plan?->expires_at || $plan->isExpired()) {
            $issues[] = 'No active reservation remains. '
                    . 'Select your classes again.';
        }

        $selections = $plan ? $plan->selections()
                        ->with(['course', 'classInfo.lecturer'])
                        ->orderBy('id')
                        ->get() : collect();

        if ($selections->isEmpty()) {
            $issues[] = 'No classes have been selected.';
        }

        $schedules = ClassScheduleModel::whereIn(
                        'class_id',
                        $selections->pluck('class_id')
                )
                ->where('status', 'Active')
                ->whereNotNull('start_date')
                ->orderBy('schedule_id')
                ->get()
                ->groupBy('class_id');

        // Exclude this student's plan when checking remaining capacity.
        $otherOccupancy = EnrollmentSelection::holdingSeats()
                ->whereIn('class_id', $selections->pluck('class_id'))
                ->where('enrollment_plan_id', '!=', $plan?->id ?? 0)
                ->selectRaw('class_id, COUNT(*) AS total')
                ->groupBy('class_id')
                ->pluck('total', 'class_id');

        $creditHours = 0;

        foreach ($overview['courses'] as $course) {
            $chosen = $selections->where(
                    'course_id',
                    $course->course_id
            );

            if ($chosen->isNotEmpty()) {
                // Count each selected course only once.
                $creditHours += $course->credit_hour;
            }

            // Main courses are compulsory.
            // Electives need complete selections only when chosen.
            if (
                    $course->course_type !== 'Main Course' && $chosen->isEmpty()
            ) {
                continue;
            }

            $required = $this->driver->getRequiredSections(
                    $course->course_code
            );

            if (!$required) {
                $issues[] = "{$course->course_code}: "
                        . 'class requirements are unavailable.';
            }

            foreach ($required as $section) {
                if ($chosen->where('section', $section)->count() !== 1) {
                    $issues[] = "{$course->course_code}: "
                            . "select exactly one {$section} group.";
                }
            }
        }

        $minimum = $overview['minimum_credit_hours'];
        $maximum = $overview['maximum_credit_hours'];

        if ($creditHours < $minimum || $creditHours > $maximum) {
            $issues[] = "Select {$minimum}-{$maximum} course credits; "
                    . "your plan contains {$creditHours}.";
        }

        $slots = [];

        foreach ($selections as $selection) {
            $course = $overview['courses']->firstWhere(
                    'course_id',
                    $selection->course_id
            );

            $class = $selection->classInfo;

            $label = ($selection->course?->course_code ?? 'Unknown course')
                    . ' ' . $selection->section;

            $matches = $schedules->get(
                    $selection->class_id,
                    collect()
            );

            if (
                    !$course || !$class || $class->course_id != $selection->course_id || $class->section !== $selection->section || !in_array(
                            $selection->section,
                            $this->driver->getRequiredSections(
                                    $course->course_code
                            ),
                            true
                    )
            ) {
                $issues[] = "{$label}: this selection is no longer valid "
                        . 'for your term.';

                continue;
            }

            if (
                    $class->status !== 'Active' || $class->lecturer?->role !== 'lecturer' || $class->lecturer?->account_status !== 'active' || $matches->count() !== 1
            ) {
                $issues[] = "{$label} {$class->class_group}: "
                        . 'class, lecturer or schedule is unavailable.';

                continue;
            }

            $occupied = (int) $otherOccupancy->get(
                            $class->class_id,
                            0
                    );

            if ($occupied >= $class->capacity) {
                $issues[] = "{$label} {$class->class_group}: "
                        . 'capacity is no longer sufficient.';
            }

            $schedule = $matches->first();
            $start = Carbon::parse($schedule->start_time);
            $startMinutes = $start->hour * 60 + $start->minute;
            $endMinutes = $startMinutes + $class->duration * 60;
            $startDate = Carbon::parse($schedule->start_date);

            if (
                    $class->duration <= 0 || $endMinutes > 1440 || $schedule->day !== $startDate->format('l')
            ) {
                $issues[] = "{$label}: the schedule needs correction "
                        . 'by the administrator.';

                continue;
            }

            $slots[] = [
                'class_id' => (int) $class->class_id,
                'schedule_id' => (int) $schedule->schedule_id,
                'course_id' => (int) $course->course_id,
                'course_code' => $course->course_code,
                'course_name' => $course->course_name,
                'section' => $class->section,
                'class_group' => $class->class_group,
                'lecturer_name' => $class->lecturer->name,
                'day' => $schedule->day,
                'start_minutes' => $startMinutes,
                'end_minutes' => $endMinutes,
                'start_time' => $start->format('g:i A'),
                'end_time' => $start->copy()
                        ->addHours($class->duration)
                        ->format('g:i A'),
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $startDate->copy()
                        ->addWeeks(12)
                        ->format('Y-m-d'),
                'classroom' => $schedule->classroom,
            ];
        }

        // Recheck clashes, including changes made by administrators.
        for ($i = 0; $i < count($slots); $i++) {
            for ($j = $i + 1; $j < count($slots); $j++) {
                $a = $slots[$i];
                $b = $slots[$j];

                if (
                        $a['day'] === $b['day'] && $a['start_date'] <= $b['end_date'] && $b['start_date'] <= $a['end_date'] && $a['start_minutes'] < $b['end_minutes'] && $b['start_minutes'] < $a['end_minutes']
                ) {
                    $issues[] = "{$a['course_code']} {$a['section']} "
                            . "{$a['class_group']} clashes with "
                            . "{$b['course_code']} {$b['section']} "
                            . "{$b['class_group']}.";
                }
            }
        }

        // This detects a stale review page; CSRF is handled separately.
        $reviewToken = hash('sha256', json_encode([
            'plan_id' => $plan?->id,
            'expires_at' => $plan?->expires_at?->toIso8601String(),
            'selection_ids' => $selections->pluck('id')->all(),
            'slots' => $slots,
            'credit_hours' => $creditHours,
            ...$base,
                        ], JSON_THROW_ON_ERROR));

        return array_merge($base, [
            'slots' => $slots,
            'credit_hours' => $creditHours,
            'plan_confirmed' => false,
            'confirmed_at' => null,
            'expires_at' => $plan?->expires_at?->toIso8601String(),
            'issues' => array_values(array_unique($issues)),
            'review_token' => $reviewToken,
            'can_confirm' => count($issues) === 0,
        ]);
    }
}
