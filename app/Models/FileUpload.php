<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FileUpload extends UlidModel
{
    use SoftDeletes;

    public const VISIBILITY_PRIVATE = 'private';
    public const VISIBILITY_PUBLIC = 'public';

    protected $fillable = [
        'uploader_id', 'disk', 'path', 'original_name', 'mime_type',
        'size_bytes', 'checksum', 'visibility', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'meta' => 'array',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploader_id');
    }
}
