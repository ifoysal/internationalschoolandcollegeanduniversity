<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsTestimonial extends UlidModel
{
    use SoftDeletes;
    use Publishable;

    protected $table = 'cms_testimonials';

    protected $fillable = ['institution_id', 'person_name', 'role', 'quote_en', 'quote_bn', 'photo_id', 'is_verified', 'status', 'published_at', 'expires_at', 'created_by', 'approved_by'];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean', 'published_at' => 'datetime', 'expires_at' => 'datetime',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(CmsMedia::class, 'photo_id');
    }
}
