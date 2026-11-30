<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Guardian extends UlidModel
{
    use SoftDeletes;

    protected $table = 'guardians';

    protected $fillable = ['user_id', 'name', 'phone', 'email', 'occupation', 'nid_no', 'phone'];

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function students(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Student::class, "student_guardians")->withPivot(["relation", "is_primary", "is_emergency", "can_pay", "verified_at", "ends_on"])->withTimestamps();
    }
}
