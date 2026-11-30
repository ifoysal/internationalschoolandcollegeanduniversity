<?php

namespace App\Models;

class AdmissionMeritListItem extends UlidModel
{
    protected $table = 'admission_merit_list_items';

    protected $fillable = ['list_id', 'application_id', 'rank', 'quota_type'];

    protected function casts(): array
    {
        return ['rank' => 'integer'];
    }
}
