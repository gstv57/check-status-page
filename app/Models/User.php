<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'is_global'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements Auditable
{
    /** @use HasFactory<UserFactory> */
    use AuditableTrait, HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable;

    protected $auditInclude = [
        'name',
        'email',
        'email_verified_at',
        'is_global',
    ];

    /**
     * Get the entities explicitly assigned to the user.
     */
    public function entities(): BelongsToMany
    {
        return $this->belongsToMany(Entity::class)->withTimestamps();
    }

    /**
     * Determine whether the user bypasses entity scoping.
     */
    public function isGlobal(): bool
    {
        return $this->is_global;
    }

    /**
     * Determine whether the user can access at least one entity.
     */
    public function hasAnyEntityAccess(): bool
    {
        return $this->isGlobal() || $this->entities()->exists();
    }

    /**
     * Get the list of entity IDs accessible to the user.
     *
     * @return array<int, int>
     */
    public function accessibleEntityIds(): array
    {
        return once(function (): array {
            $query = $this->isGlobal()
                ? Entity::query()->select('id')
                : $this->entities()->select('entities.id');

            return $query
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->values()
                ->all();
        });
    }

    /**
     * Determine whether the user can access the given entity.
     */
    public function hasEntityAccess(Entity|int $entity): bool
    {
        $entityId = $entity instanceof Entity ? (int) $entity->getKey() : (int) $entity;

        if ($entityId === 0) {
            return false;
        }

        return $this->isGlobal() || in_array($entityId, $this->accessibleEntityIds(), true);
    }

    /**
     * Determine whether the user can access the given monitor.
     */
    public function canAccessMonitor(Monitor $monitor): bool
    {
        return $this->hasEntityAccess($monitor->entity_id);
    }

    /**
     * Determine whether the user can access the given monitor run.
     */
    public function canAccessMonitorRun(MonitorRun $monitorRun): bool
    {
        return $this->canAccessMonitor($monitorRun->monitor);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_global' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }
}
