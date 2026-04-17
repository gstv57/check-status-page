<?php

namespace App\Models;

use Database\Factories\SystemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

#[Fillable(['name'])]
class System extends Model implements Auditable
{
    /** @use HasFactory<SystemFactory> */
    use AuditableTrait, HasFactory, SoftDeletes;

    protected $auditInclude = [
        'name',
    ];

    /**
     * Cascade archive and restore operations to the catalog tree.
     */
    protected static function booted(): void
    {
        static::deleting(function (System $system): void {
            if ($system->isForceDeleting()) {
                return;
            }

            $system->routes()->get()->each->delete();
            $system->entities()->get()->each->delete();
        });

        static::restoring(function (System $system): void {
            $system->routes()->onlyTrashed()->restore();
            $system->entities()->onlyTrashed()->restore();
        });
    }

    /**
     * Get the entities associated with the system.
     */
    public function entities(): HasMany
    {
        return $this->hasMany(Entity::class);
    }

    /**
     * Get the routes associated with the system.
     */
    public function routes(): HasMany
    {
        return $this->hasMany(SystemRoute::class);
    }
}
