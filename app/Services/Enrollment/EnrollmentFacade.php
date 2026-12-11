<?php

namespace App\Services\Enrollment;

use App\Models\User;
use App\Models\ClassScheduleModel;
use App\Models\EnrollmentSelection;
use Carbon\Carbon;

class EnrollmentFacade {

    private EnrollmentMockDriver $driver;

    public function __construct(EnrollmentMockDriver $driver) {
        $this->driver = $driver;
    }

    /**
     * Information displayed on the student's enrolment page.
     */
    public function getEnrollmentOverview(User $student): array {
        $this->checkStudent($student);

        // Temporarily obtain academic information from the mock driver.
        $term = $this->driver->getStudentTerm();

        $courses = $this->driver->getAvailableCourses(
                $term['study_year'],
                $term['semester']
        );

        // Count each main course's credit hours once.
        $mainCreditHours = $courses
                ->where('course_type', 'Main Course')
                ->sum('credit_hour');

        return [
            'study_year' => $term['study_year'],
            'semester' => $term['semester'],
            'courses' => $courses,
            'main_credit_hours' => $mainCreditHours,
            'minimum_credit_hours' => 20,
            'maximum_credit_hours' => 23,
            'enrollment_eligible' => (bool) $student->enrollment_eligible,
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

        // The class type must belong to this course.
        abort_unless(
                in_array($section, $details['required_sections'], true),
                404,
                'This class type is not available for this course.'
        );

        // Get active schedules for the selected course and class type.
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

        // Count confirmed seats and reservations that have not expired.
        $occupiedSeats = EnrollmentSelection::holdingSeats()
                ->whereIn('class_id', $schedules->pluck('class_id'))
                ->selectRaw('class_id, COUNT(*) AS total')
                ->groupBy('class_id')
                ->pluck('total', 'class_id');

        $timeslots = [];

        foreach ($schedules as $schedule) {
            $class = $schedule->classInfo;

            $startTime = Carbon::parse($schedule->start_time);
            $endTime = $startTime->copy()->addHours($class->duration);

            $startDate = Carbon::parse($schedule->start_date);
            $endDate = $startDate->copy()->addWeeks(12);

            $occupied = (int) $occupiedSeats->get($class->class_id, 0);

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
                'available_seats' => max(0, $class->capacity - $occupied),
            ];
        }

        return [
            'course' => $details['course'],
            'required_sections' => $details['required_sections'],
            'section' => $section,
            'timeslots' => $timeslots,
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
    }
}
