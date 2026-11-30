<?php

namespace Database\Seeders;

use App\Models\ExamType;
use Illuminate\Database\Seeder;

class ExamTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['code' => 'MID', 'name_en' => 'Midterm Examination', 'name_bn' => 'মধ্যবর্তী পরীক্ষা'],
            ['code' => 'FINAL', 'name_en' => 'Final Examination', 'name_bn' => 'চূড়ান্ত পরীক্ষা'],
            ['code' => 'CT', 'name_en' => 'Class Test', 'name_bn' => 'ক্লাস টেস্ট'],
            ['code' => 'ASSIGN', 'name_en' => 'Assignment / Quiz', 'name_bn' => 'অ্যাসাইনমেন্ট / কুইজ'],
            ['code' => 'PRACT', 'name_en' => 'Practical Examination', 'name_bn' => 'ব্যবহারিক পরীক্ষা'],
        ];

        foreach ($types as $type) {
            ExamType::updateOrCreate(['code' => $type['code']], $type);
        }
    }
}
