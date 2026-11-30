<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LibraryMembership extends UlidModel
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'issued_on' => 'date',
        'expires_on' => 'date',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(LibraryBranch::class, 'library_branch_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function issues(): HasMany
    {
        return $this->hasMany(BookIssue::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(BookReservation::class);
    }

    public function fines(): HasMany
    {
        return $this->hasMany(LibraryFine::class);
    }

    public function displayName(): string
    {
        if ($this->member_type === 'student' && $this->student) {
            return $this->student->user?->profile?->full_name_en
                ?? $this->student->user?->email
                ?? $this->student->student_no;
        }

        return $this->user?->profile?->full_name_en
            ?? $this->user?->email
            ?? $this->membership_no;
    }
}
