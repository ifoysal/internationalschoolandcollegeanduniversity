<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsMedia extends UlidModel
{
    use SoftDeletes;

    protected $table = 'cms_media';

    protected $fillable = ['institution_id', 'file_upload_id', 'kind', 'disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'width', 'height', 'alt_en', 'alt_bn', 'caption_en', 'caption_bn', 'credit', 'visibility', 'usage_count', 'created_by'];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer', 'width' => 'integer', 'height' => 'integer', 'usage_count' => 'integer',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function fileUpload(): BelongsTo
    {
        return $this->belongsTo(FileUpload::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
