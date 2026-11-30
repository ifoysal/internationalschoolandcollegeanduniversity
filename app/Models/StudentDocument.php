<?php

namespace App\Models;

class StudentDocument extends UlidModel
{
    protected $table = 'student_documents';

    protected $fillable = ['student_id', 'type', 'file_id', 'verified_by', 'verified_at'];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }
}
