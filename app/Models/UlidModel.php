<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

abstract class UlidModel extends Model
{
    use HasUlids;

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var array<string, bool> table => has institution_id column */
    private static array $institutionColumnCache = [];

    protected static function booted(): void
    {
        // Tenant scope: when an authenticated user is present, constrain
        // queries on tables carrying institution_id to that institution.
        // NULL institution_id rows are treated as shared/global catalog
        // data (roles, payment gateways, methods) and remain visible.
        // Unauthenticated contexts (login, callbacks, jobs, seeders)
        // are unaffected. The scope only applies once the guard holds a
        // resolved user: while the session guard is fetching the user,
        // auth()->user() here would recurse into this model's query.
        static::addGlobalScope('institution', function (Builder $builder) {
            $guard = auth()->guard();
            if (! $guard->hasUser()) {
                return;
            }

            $institutionId = $guard->user()?->institution_id;
            if ($institutionId === null) {
                return;
            }

            $model = $builder->getModel();
            $table = $model->getTable();

            if (! array_key_exists($table, self::$institutionColumnCache)) {
                self::$institutionColumnCache[$table] = Schema::hasColumn($table, 'institution_id');
            }

            if (self::$institutionColumnCache[$table]) {
                $builder->where(function (Builder $q) use ($table, $institutionId) {
                    $q->where($table.'.institution_id', $institutionId)
                        ->orWhereNull($table.'.institution_id');
                });
            }
        });
    }

    /**
     * Prevent accidental primary-key mass assignment. Subclasses that
     * declare their own $guarded/$fillable still benefit because fill()
     * runs regardless of the guarding strategy.
     */
    public function fill(array $attributes)
    {
        unset($attributes[$this->getKeyName()]);

        return parent::fill($attributes);
    }
}
