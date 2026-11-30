<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoutinePeriod extends UlidModel
{
    protected $table = 'routine_periods';

    protected $guarded = [];


    protected function casts(): array { return ["starts_at" => "datetime:H:i", "ends_at" => "datetime:H:i"]; }
    public function routine(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(ClassRoutine::class, "routine_id"); }
    public function subject(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Subject::class); }
    public function employee(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Employee::class); }
    public function room(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Room::class); }
}
