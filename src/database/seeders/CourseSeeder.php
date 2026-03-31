<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('Seeding courses...');

        $ccisId = DB::table('departments')->where('code', 'CCIS')->value('id');

        // Courses referenced in subjects and student_profiles from the dump.
        // The dump had no INSERT INTO courses, so we derive them from the data.
        $courses = [
            [
                'course_code'  => 'BSIT',
                'course_name'  => 'Bachelor of Science in Information Technology',
                'department_id' => $ccisId,
                'year_levels'  => '1,2,3,4',
                'semester'     => '2nd Semester',
                'school_year'  => '2025-2026',
                'is_active'    => true,
                'created_at'   => now(),
                'updated_at'   => now(),
            ],
            [
                'course_code'  => 'BSCS',
                'course_name'  => 'Bachelor of Science in Computer Science',
                'department_id' => $ccisId,
                'year_levels'  => '1,2,3,4',
                'semester'     => '2nd Semester',
                'school_year'  => '2025-2026',
                'is_active'    => true,
                'created_at'   => now(),
                'updated_at'   => now(),
            ],
        ];

        foreach ($courses as $course) {
            DB::table('courses')->insertOrIgnore($course);
        }

        $this->command->info('Seeded ' . count($courses) . ' courses.');
    }
}
