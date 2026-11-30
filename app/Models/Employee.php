<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends UlidModel
{
    use SoftDeletes;

    protected $table = 'employees';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['joined_on' => 'date'];
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function designation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function assignments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TeacherAssignment::class);
    }
    public function salaryAssignments(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(EmployeeSalaryAssignment::class); }
    public function contracts(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(EmployeeContract::class); }
    public function documents(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(EmployeeDocument::class); }
    public function clearances(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(EmployeeClearance::class); }
    public function leaveBalances(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(EmployeeLeaveBalance::class); }
}
