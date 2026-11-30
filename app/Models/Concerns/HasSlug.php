<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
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

    /**
     * Set the slug during insert — mirrors HasUniqueIds so it also works
     * when seeders run with model events disabled (WithoutModelEvents).
     */
    protected function performInsert(Builder $query)
    {
        if (empty($this->slug)) {
            $this->slug = static::uniqueSlug($this);
        }

        parent::performInsert($query);
    }

    protected function performUpdate(Builder $query)
    {
        if ($this->isDirty('slug') && empty($this->slug)) {
            $this->slug = static::uniqueSlug($this);
        }

        parent::performUpdate($query);
    }

    protected static function uniqueSlug(Model $model): string
    {
        $source = $model->name_en ?? $model->title ?? $model->title_en ?? $model->name ?? 'item';
        $base = Str::slug($source) ?: 'item';
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
