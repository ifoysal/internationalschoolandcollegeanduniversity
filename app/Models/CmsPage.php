<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsPage extends UlidModel
{
    use HasSlug;
    use SoftDeletes;
    use Publishable;

    protected $table = 'cms_pages';

    protected $fillable = ['institution_id', 'type', 'parent_id', 'slug', 'title_en', 'title_bn', 'excerpt_en', 'excerpt_bn', 'body_en', 'body_bn', 'template', 'sort_order', 'status', 'published_at', 'expires_at', 'seo_title_en', 'seo_title_bn', 'seo_description_en', 'seo_description_bn', 'cover_image_id', 'campus_id', 'education_level_id', 'created_by', 'approved_by'];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer', 'published_at' => 'datetime', 'expires_at' => 'datetime',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(CmsPage::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(CmsPage::class, 'parent_id')->orderBy('sort_order');
    }

    public function coverImage(): BelongsTo
    {
        return $this->belongsTo(CmsMedia::class, 'cover_image_id');
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function revisions(): MorphMany
    {
        return $this->morphMany(CmsContentRevision::class, 'revisionable');
    }
}
