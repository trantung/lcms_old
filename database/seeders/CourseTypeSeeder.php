<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\CourseType;

class CourseTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $courseTypes = [
            [
                'name' => 'IELTS Cơ bản (4.0 - 5.5)',
                'code' => 'IELTS_BASIC',
                'description' => 'Khóa học IELTS dành cho người mới bắt đầu, band điểm từ 4.0 - 5.5',
                'sort_order' => 1,
                'is_active' => true
            ],
            [
                'name' => 'IELTS Trung cấp (5.5 - 7.0)',
                'code' => 'IELTS_INTERMEDIATE',
                'description' => 'Khóa học IELTS trung cấp, band điểm từ 5.5 - 7.0',
                'sort_order' => 2,
                'is_active' => true
            ],
            [
                'name' => 'IELTS Nâng cao (7.0+)',
                'code' => 'IELTS_ADVANCED',
                'description' => 'Khóa học IELTS nâng cao, band điểm từ 7.0 trở lên',
                'sort_order' => 3,
                'is_active' => true
            ]
        ];

        foreach ($courseTypes as $courseType) {
            CourseType::updateOrCreate(
                ['code' => $courseType['code']],
                $courseType
            );
        }
    }
}