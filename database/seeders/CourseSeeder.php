<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('courses')->insert([
            [
                'course_code' => 'BMIT3173',
                'course_name' => 'Interactive Programming',
                'course_type' => 'Main Course',
                'credit_hour' => 3,
            ],
            [
                'course_code' => 'BMIT3571',
                'course_name' => 'Introduction to Programming',
                'course_type' => 'Main Course',
                'credit_hour' => 3,
            ],
        ]);
    }
}