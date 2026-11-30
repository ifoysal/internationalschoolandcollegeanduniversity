<?php

namespace Database\Seeders;

use App\Models\Curriculum;
use App\Models\EducationLevel;
use App\Models\SubjectCategory;
use App\Models\SubjectGroup;
use Illuminate\Database\Seeder;

class AcademicSeeder extends Seeder
{
    public function run(): void
    {
        $levels = [
            ['code' => 'early_years', 'name_en' => 'Early Years', 'category' => 'early_years'],
            ['code' => 'primary', 'name_en' => 'Primary', 'category' => 'primary'],
            ['code' => 'secondary', 'name_en' => 'Secondary', 'category' => 'secondary'],
            ['code' => 'higher_secondary', 'name_en' => 'Higher Secondary', 'category' => 'higher_secondary'],
            ['code' => 'undergraduate', 'name_en' => 'Undergraduate', 'category' => 'undergraduate'],
            ['code' => 'postgraduate', 'name_en' => 'Postgraduate', 'category' => 'postgraduate'],
        ];
        foreach ($levels as $l) {
            EducationLevel::updateOrCreate(['code' => $l['code']], $l);
        }

        $curricula = [
            ['code' => 'nctb', 'name_en' => 'Bangladesh National Curriculum (NCTB)', 'name_bn' => 'বাংলাদেশ জাতীয় শিক্ষাক্রম ও পাঠ্যপুস্তক'],
            ['code' => 'cambridge', 'name_en' => 'Cambridge International', 'name_bn' => 'কেমব্রিজ ইন্টারন্যাশনাল'],
            ['code' => 'edexcel', 'name_en' => 'Pearson Edexcel International', 'name_bn' => 'পিয়ার্সন এডেক্সেল ইন্টারন্যাশনাল'],
            ['code' => 'ib', 'name_en' => 'International Baccalaureate', 'name_bn' => 'ইন্টারন্যাশনাল ব্যাচেলরিয়েট'],
            ['code' => 'university', 'name_en' => 'University Credit-Based', 'name_bn' => 'বিশ্ববিদ্যালয় ক্রেডিট-ভিত্তিক'],
        ];
        foreach ($curricula as $c) {
            Curriculum::updateOrCreate(['code' => $c['code']], $c);
        }

        $categories = [
            ['name_en' => 'Compulsory', 'name_bn' => 'বাধ্যতামূলক'],
            ['name_en' => 'Elective', 'name_bn' => 'ঐচ্ছিক'],
            ['name_en' => 'Language', 'name_bn' => 'ভাষা'],
            ['name_en' => 'Science', 'name_bn' => 'বিজ্ঞান'],
            ['name_en' => 'Humanities', 'name_bn' => 'মানববিদ্যা'],
            ['name_en' => 'Business', 'name_bn' => 'ব্যবসায়'],
            ['name_en' => 'Practical / Lab', 'name_bn' => 'ব্যবহারিক / ল্যাব'],
        ];
        foreach ($categories as $c) {
            SubjectCategory::updateOrCreate(['name_en' => $c['name_en']], $c);
        }

        $groups = [
            ['name_en' => 'Science', 'name_bn' => 'বিজ্ঞান'],
            ['name_en' => 'Humanities', 'name_bn' => 'মানববিদ্যা'],
            ['name_en' => 'Business Studies', 'name_bn' => 'ব্যবসায় শিক্ষা'],
        ];
        foreach ($groups as $g) {
            SubjectGroup::updateOrCreate(['name_en' => $g['name_en']], $g);
        }
    }
}
