<?php

namespace App\Services\Enrollment;

use App\Models\CourseModel;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollmentDataService
{
    public function __construct(
        private EnrollmentStudentClient $students,
        private EnrollmentCourseClient $courses
    ) {}

    public function getStudentProfile(): array
    {
        return $this->students->current();
    }

    public function getStudentTerm(): array
    {
        $profile = $this->getStudentProfile();

        return [
            'study_year' => $profile['student_year'],
            'semester' => $profile['student_semester'],
        ];
    }

    public function assertStudentContext(User $student): void
    {
        $profile = $this->students->forStudent($student);

        if (
            DB::transactionLevel() > 0
            && (
                (int) $student->student_year
                    !== $profile['student_year']
                || (int) $student->student_semester
                    !== $profile['student_semester']
                || (bool) $student->enrollment_eligible
                    !== $profile['enrollment_eligible']
            )
        ) {
            throw ValidationException::withMessages([
                'enrollment' =>
                    'Your student details changed. '
                    . 'Reload enrollment and try again.',
            ]);
        }
    }

    public function getAvailableCourses(
        int $year,
        int $semester
    ): Collection {
        if (DB::transactionLevel() > 0) {
            // Check current records during reservation/confirmation.
            // Never call another server while holding seat locks.
            return CourseModel::forAcademicTerm($year, $semester)
                ->orderBy('course_code')
                ->get();
        }

        // Display and review pages consume the course API.
        return $this->courses->forTerm($year, $semester);
    }

    public function getRequiredSections(string $courseCode): array
    {
        // Existing class-type rules retained for this step.
        return match ($courseCode) {
            'BMCS2003', 'BMIT2233', 'BMIT3325', 'BMCS4431'
                => ['Lecture', 'Practical', 'Tutorial'],

            'MPU4421', 'MPU1221'
                => ['Lecture', 'Tutorial'],

            'COCU4492'
                => ['Practical', 'Tutorial'],

            default => [],
        };
    }
}