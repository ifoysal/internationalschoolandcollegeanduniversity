<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsLeadershipMessage extends UlidModel
{
    use SoftDeletes;
    use Publishable;

    protected $table = 'cms_leadership_messages';

    protected $fillable = ['institution_id', 'person_name', 'designation_en', 'designation_bn', 'photo_id', 'intro_en', 'intro_bn', 'message_en', 'message_bn', 'person_user_id', 'page_slug', 'status', 'published_at', 'expires_at', 'created_by', 'approved_by'];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime', 'expires_at' => 'datetime',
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

    public function person(): BelongsTo
    {
        return $this->belongsTo(User::class, 'person_user_id');
    }
}
