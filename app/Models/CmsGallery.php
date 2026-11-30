<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsGallery extends UlidModel
{
    use HasSlug;
    use SoftDeletes;

    protected $table = 'cms_galleries';

    protected $fillable = ['institution_id', 'title_en', 'title_bn', 'slug', 'description_en', 'description_bn', 'cover_image_id', 'campus_id'];

    protected function casts(): array
    {
        return [];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function coverImage(): BelongsTo
    {
        return $this->belongsTo(CmsMedia::class, 'cover_image_id');
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CmsGalleryItem::class, 'gallery_id')->orderBy('sort_order');
    }
}
