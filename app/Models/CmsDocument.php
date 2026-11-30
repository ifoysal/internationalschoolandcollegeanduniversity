<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsDocument extends UlidModel
{
    use HasSlug;
    use SoftDeletes;
    use Publishable;

    protected $table = 'cms_documents';

    protected $fillable = ['institution_id', 'title_en', 'title_bn', 'slug', 'description_en', 'description_bn', 'category', 'media_id', 'file_path', 'file_name', 'mime_type', 'size_bytes', 'audience', 'campus_id', 'education_level_id', 'status', 'published_at', 'expires_at', 'download_count', 'created_by'];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer', 'download_count' => 'integer', 'published_at' => 'datetime', 'expires_at' => 'datetime',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(CmsMedia::class, 'media_id');
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }
}
