<?php

namespace App\Models;

class AcademicCalendarEvent extends UlidModel
{
    protected $table = 'academic_calendar_events';

    protected $fillable = ['campus_id', 'academic_year_id', 'title', 'type', 'starts_on', 'ends_on'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }
}