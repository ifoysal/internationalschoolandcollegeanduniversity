<?php

namespace App\Models;

class EmployeeDocument extends UlidModel
{
    protected $table = "employee_documents";

    protected $guarded = [];

    public function employee(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Employee::class); }

    public function file(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(FileUpload::class, "file_id"); }
    protected $casts = ["expires_on" => "date"];
}
