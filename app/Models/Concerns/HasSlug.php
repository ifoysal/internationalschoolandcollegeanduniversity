<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait HasSlug
{
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->where($field ?? 'slug', $value)
            ->orWhere($this->getKeyName(), $value)
            ->first();
    }

    protected static function bootHasSlug(): void
    {
        static::creating(function (Model $model) {
            if (empty($model->slug)) {
                $model->slug = static::uniqueSlug($model);
            }
        });

        static::updating(function (Model $model) {
            if ($model->isDirty('slug') && empty($model->slug)) {
                $model->slug = static::uniqueSlug($model);
            }
        });
    }

    protected static function uniqueSlug(Model $model): string
    {
        $source = $model->name_en ?? $model->title ?? $model->name ?? 'item';
        $base = Str::slug($source) ?: 'item';
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
