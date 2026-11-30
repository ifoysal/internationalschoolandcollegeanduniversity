<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsContentRevision extends UlidModel
{

    protected $table = 'cms_content_revisions';

    public $timestamps = false;

    protected $fillable = ['revisionable_type', 'revisionable_id', 'version_no', 'snapshot', 'editor_id', 'reason'];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array', 'version_no' => 'integer', 'created_at' => 'datetime',
        ];
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editor_id');
    }
}
