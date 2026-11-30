<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsEvent extends UlidModel
{
    use HasSlug;
    use SoftDeletes;
    use Publishable;

    protected $table = 'cms_events';

    protected $fillable = [
        'institution_id', 'campus_id', 'cover_image_id', 'slug',
        'title_en', 'title_bn', 'description_en', 'description_bn',
        'venue_en', 'venue_bn', 'event_type', 'starts_at', 'ends_at',
        'status', 'published_at', 'expires_at', 'created_by', 'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime', 'ends_at' => 'datetime',
            'published_at' => 'datetime', 'expires_at' => 'datetime',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function coverImage(): BelongsTo
    {
        return $this->belongsTo(CmsMedia::class, 'cover_image_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function revisions(): MorphMany
    {
        return $this->morphMany(CmsContentRevision::class, 'revisionable');
    }
}
