<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsFaq extends UlidModel
{
    use SoftDeletes;

    protected $table = 'cms_faqs';

    protected $fillable = ['institution_id', 'scope_type', 'scope_id', 'question_en', 'question_bn', 'answer_en', 'answer_bn', 'sort_order', 'is_visible', 'status'];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer', 'is_visible' => 'boolean',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }
}
