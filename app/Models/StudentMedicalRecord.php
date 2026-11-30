<?php

namespace App\Models;

class StudentMedicalRecord extends UlidModel
{
    protected $table = 'student_medical_records';

    protected $fillable = ['student_id', 'allergies', 'conditions', 'medications', 'notes', 'student_id'];
}
