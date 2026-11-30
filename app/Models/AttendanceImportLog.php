<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceImportLog extends UlidModel
{
    protected $table = 'attendance_import_logs';

    protected $guarded = [];


    public function device(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(AttendanceDevice::class, "device_id"); }
    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Campus::class); }
    public function importedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, "imported_by"); }
}
