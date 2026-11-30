<?php

namespace App\Models;

class SubjectPrerequisite extends UlidModel
{
    protected $table = 'subject_prerequisites';

    protected $fillable = ['subject_id', 'prerequisite_subject_id', 'min_grade'];

    protected function casts(): array
    {
        return [];
    }
}