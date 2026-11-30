<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends UlidModel
{
    use SoftDeletes;

    protected $table = 'students';

    protected $fillable = ['institution_id', 'user_id', 'student_no', 'status', 'admitted_on'];

    protected function casts(): array
    {
        return ['admitted_on' => 'date'];
    }

    public function institution(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function profile(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function identifiers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StudentIdentifier::class);
    }

    public function addresses(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StudentAddress::class);
    }

    public function guardianLinks(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StudentGuardian::class);
    }

    public function guardians(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, "student_guardians")->withPivot(["relation", "is_primary", "is_emergency", "can_pay", "verified_at", "ends_on"])->withTimestamps();
    }

    public function documents(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    public function previousEducation(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StudentPreviousEducation::class);
    }

    public function medicalRecords(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StudentMedicalRecord::class);
    }

    public function statusHistories(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StudentStatusHistory::class);
    }

    public function enrollments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function transfers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StudentTransfer::class);
    }
}
