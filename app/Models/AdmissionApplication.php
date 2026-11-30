<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class AdmissionApplication extends UlidModel
{
    use SoftDeletes;

    public const STATUSES = [
        'submitted', 'under_review', 'shortlisted', 'approved',
        'rejected', 'offered', 'waitlisted', 'enrolled', 'withdrawn',
    ];

    protected $table = 'admission_applications';

    protected $fillable = ['reference', 'session_id', 'circular_id', 'applicant_name', 'applicant_dob', 'guardian_phone', 'guardian_name', 'status', 'student_id', 'duplicate_flag', 'guardian_phone'];

    protected function casts(): array
    {
        return ['applicant_dob' => 'date', 'duplicate_flag' => 'boolean'];
    }

    public function session(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AdmissionSession::class, "session_id");
    }

    public function circular(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AdmissionCircular::class);
    }

    public function student(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function documents(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AdmissionDocument::class, "application_id");
    }

    public function reviews(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AdmissionReview::class, "application_id");
    }

    public function testResults(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AdmissionTestResult::class, "application_id");
    }

    public function interviews(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AdmissionInterview::class, "application_id");
    }

    public function offers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AdmissionOffer::class, "application_id");
    }

    public function waitlistEntries(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AdmissionWaitlist::class, "application_id");
    }
}
