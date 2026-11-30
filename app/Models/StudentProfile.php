<?php

namespace App\Models;

class StudentProfile extends UlidModel
{
    protected $table = 'student_profiles';

    protected $fillable = ['student_id', 'name_en', 'name_bn', 'father_name', 'mother_name', 'dob', 'gender', 'birth_reg_no', 'nid_no', 'blood_group', 'nationality'];

    protected function casts(): array
    {
        return ['dob' => 'date'];
    }
}
