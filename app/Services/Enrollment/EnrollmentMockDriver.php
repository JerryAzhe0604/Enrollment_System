<?php

namespace App\Services\Enrollment;

use App\Models\CourseModel;

class EnrollmentMockDriver {

    // Temporary course allocation for Year 1, Semester 1.
    // These course codes come from the existing CourseSeeder.
    private array $courseCodes = [
        'BMCS2003',
        'BMIT2233',
        'BMIT3325',
        'BMCS4431',
        'MPU4421',
        'COCU4492',
        'MPU1221',
    ];

    public function getStudentTerm(): array {
        return [
            'study_year' => 1,
            'semester' => 1,
        ];
    }

    public function getAvailableCourses(int $year, int $semester) {
        // Our mock only contains Year 1, Semester 1.
        if ($year !== 1 || $semester !== 1) {
            return collect();
        }

        return CourseModel::whereIn('course_code', $this->courseCodes)
                        ->orderBy('course_code')
                        ->get();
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
