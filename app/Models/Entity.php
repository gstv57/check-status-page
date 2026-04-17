<?php

namespace App\Models;

use Database\Factories\EntityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

#[Fillable(['system_id', 'name', 'url'])]
class Entity extends Model implements Auditable
{
    /** @use HasFactory<EntityFactory> */
    use AuditableTrait, HasFactory, SoftDeletes;

    protected $auditInclude = [
        'system_id',
        'name',
        'url',
    ];

    /**
     * Cascade archive and restore operations to monitors.
     */
    protected static function booted(): void
    {
        static::deleting(function (Entity $entity): void {
            if ($entity->isForceDeleting()) {
                return;
            }

            $entity->monitors()->get()->each->delete();
        });

        static::restoring(function (Entity $entity): void {
            $entity->monitors()->onlyTrashed()->restore();
        });
    }

    /**
     * Get the system that owns the entity.
     */
    public function system(): BelongsTo
    {
        return $this->belongsTo(System::class)->withTrashed();
    }

    /**
     * Get the monitors associated with the entity.
     */
    public function monitors(): HasMany
    {
        return $this->hasMany(Monitor::class);
    }

    /**
     * Scope the query to entities accessible by the given user.
     */
    public function scopeAccessibleBy(Builder $query, User $user): void
    {
        if ($user->isGlobal()) {
            return;
        }

        $query->whereKey($user->accessibleEntityIds());
    }
}
