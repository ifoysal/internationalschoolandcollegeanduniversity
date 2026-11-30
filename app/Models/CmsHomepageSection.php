<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsHomepageSection extends UlidModel
{
    use SoftDeletes;

    protected $table = 'cms_homepage_sections';

    protected $fillable = ['institution_id', 'type', 'sort_order', 'title_en', 'title_bn', 'subtitle_en', 'subtitle_bn', 'body_en', 'body_bn', 'data_source', 'data_config', 'image_id', 'cta_label_en', 'cta_label_bn', 'cta_url', 'is_visible', 'starts_at', 'ends_at', 'campus_id', 'education_level_id', 'audience'];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer', 'is_visible' => 'boolean', 'data_config' => 'array', 'starts_at' => 'datetime', 'ends_at' => 'datetime',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(CmsMedia::class, 'image_id');
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }

    public function isCurrentlyVisible(): bool
    {
        if (! $this->is_visible) {
            return false;
        }
        $now = now();

        return (! $this->starts_at || $this->starts_at <= $now)
            && (! $this->ends_at || $this->ends_at > $now);
    }
}
