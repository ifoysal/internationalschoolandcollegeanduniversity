<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsRedirect extends UlidModel
{

    protected $table = 'cms_redirects';

    protected $fillable = ['institution_id', 'from_path', 'to_path', 'route_name', 'status_code', 'is_active', 'hits'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean', 'status_code' => 'integer', 'hits' => 'integer',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }
}
