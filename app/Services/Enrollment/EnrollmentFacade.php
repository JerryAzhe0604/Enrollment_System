<?php

namespace App\Services\Enrollment;

use App\Models\User;

class EnrollmentFacade
{
    private EnrollmentMockDriver $driver;

    public function __construct(EnrollmentMockDriver $driver)
    {
        $this->driver = $driver;
    }

    /**
     * Information displayed on the student's enrolment page.
     */
    public function getEnrollmentOverview(User $student): array
    {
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

    /**
     * Only active student accounts may access this module.
     */
    private function checkStudent(User $student): void
    {
        abort_unless(
            $student->role === 'student'
                && $student->account_status === 'active',
            403,
            'Only active student accounts can access enrollment.'
        );
    }
}