<?php

namespace App\Services\Enrollment;

use App\Models\ClassScheduleModel;
use App\Models\CourseModel;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollmentDataService {

    public function __construct(
            private EnrollmentStudentClient $students,
            private EnrollmentCourseClient $courses,
            private EnrollmentScheduleClient $schedules
    ) {
        
    }

    public function getStudentProfile(): array {
        return $this->students->current();
    }

    public function getStudentTerm(): array {
        $profile = $this->getStudentProfile();

        return [
            'study_year' => $profile['student_year'],
            'semester' => $profile['student_semester'],
        ];
    }

    public function assertStudentContext(User $student): void {
        $profile = $this->students->forStudent($student);

        if (
                DB::transactionLevel() > 0 && (
                (int) $student->student_year !== $profile['student_year'] || (int) $student->student_semester !== $profile['student_semester'] || (bool) $student->enrollment_eligible !== $profile['enrollment_eligible']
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
            return CourseModel::forAcademicTerm($year, $semester)
                            ->orderBy('course_code')
                            ->get();
        }

        return $this->courses->forTerm($year, $semester);
    }

    public function getSchedulesForCourse(
            int $courseId,
            string $section
    ): Collection {
        if (DB::transactionLevel() > 0) {
            return ClassScheduleModel::with('classInfo.lecturer')
                            ->where('status', 'Active')
                            ->whereNotNull('start_date')
                            ->whereHas(
                                    'classInfo',
                                    function ($query) use ($courseId, $section) {
                                        $query->where('course_id', $courseId)
                                                ->where('section', $section)
                                                ->where('status', 'Active')
                                                ->whereHas('lecturer', function ($query) {
                                                    $query->where('role', 'lecturer')
                                                            ->where('account_status', 'active');
                                                });
                                    }
                            )
                            ->orderBy('start_date')
                            ->orderBy('start_time')
                            ->get();
        }

        return $this->schedules->active()
                        ->filter(fn($schedule) =>
                                $schedule->classInfo->course_id === $courseId && $schedule->classInfo->section === $section && $schedule->classInfo->status === 'Active' && $schedule->classInfo->lecturer->role === 'lecturer' && $schedule->classInfo->lecturer->account_status === 'active'
                        )
                        ->values();
    }

    public function getSchedulesForClasses(
            iterable $classIds
    ): Collection {
        $ids = collect($classIds)
                ->map(fn($id) => (int) $id)
                ->unique()
                ->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        if (DB::transactionLevel() > 0) {
            return ClassScheduleModel::with('classInfo.course')
                            ->whereIn('class_id', $ids)
                            ->where('status', 'Active')
                            ->whereNotNull('start_date')
                            ->orderBy('schedule_id')
                            ->get();
        }

        return $this->schedules->active()
                        ->whereIn('class_id', $ids->all())
                        ->values();
    }

    public function getRequiredSections(string $courseCode): array {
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
