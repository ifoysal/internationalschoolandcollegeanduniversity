<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Announcement extends UlidModel
{
    use SoftDeletes;
    use \App\Models\Concerns\HasSlug;

    protected $fillable = [
        'institution_id', 'campus_id', 'academic_year_id', 'cover_image_id', 'type',
        'slug', 'title', 'title_bn', 'body', 'body_bn', 'status',
        'published_at', 'created_by'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function coverImage(): BelongsTo
    {
        return $this->belongsTo(CmsMedia::class, 'cover_image_id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
