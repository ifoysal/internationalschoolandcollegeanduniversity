<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSession extends UlidModel
{
    protected $table = 'attendance_sessions';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['session_date' => 'date'];
    }

    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Campus::class); }
    public function section(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Section::class); }
    public function subject(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Subject::class); }
    public function employee(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Employee::class); }
    public function records(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(StudentAttendance::class, "session_id"); }
}
