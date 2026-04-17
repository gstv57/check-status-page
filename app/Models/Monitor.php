<?php

namespace App\Models;

use App\Enums\MonitorMode;
use App\Enums\MonitorRouteScope;
use App\Enums\MonitorScheduleType;
use Carbon\CarbonImmutable;
use Database\Factories\MonitorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

#[Fillable([
    'entity_id',
    'name',
    'mode',
    'local_base_url',
    'schedule_type',
    'route_scope',
    'interval_minutes',
    'timeout_seconds',
    'request_delay_ms',
    'expected_status_from',
    'expected_status_to',
    'is_active',
    'next_run_at',
    'last_run_started_at',
    'last_run_finished_at',
])]
class Monitor extends Model implements Auditable
{
    /** @use HasFactory<MonitorFactory> */
    use AuditableTrait, HasFactory, SoftDeletes;

    protected $auditInclude = [
        'entity_id',
        'name',
        'mode',
        'local_base_url',
        'schedule_type',
        'route_scope',
        'interval_minutes',
        'timeout_seconds',
        'request_delay_ms',
        'expected_status_from',
        'expected_status_to',
        'is_active',
    ];

    /**
     * Get the entity that owns the monitor.
     */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class)->withTrashed();
    }

    /**
     * Get the specific routes selected for this monitor.
     * Empty = run all routes from the entity's system.
     */
    public function selectedRoutes(): BelongsToMany
    {
        return $this->belongsToMany(SystemRoute::class, 'monitor_system_route');
    }

    /**
     * Get all runs associated with the monitor.
     */
    public function runs(): HasMany
    {
        return $this->hasMany(MonitorRun::class);
    }

    /**
     * Get the latest run associated with the monitor.
     */
    public function latestRun(): HasOne
    {
        return $this->hasOne(MonitorRun::class)->latestOfMany('started_at');
    }

    /**
     * Scope the query to monitors accessible by the given user.
     */
    public function scopeAccessibleBy(Builder $query, User $user): void
    {
        if ($user->isGlobal()) {
            return;
        }

        $query->whereIn('entity_id', $user->accessibleEntityIds());
    }

    /**
     * Scope the query to recurring monitors that are due.
     */
    public function scopeDueRecurring(Builder $query, CarbonImmutable $now): void
    {
        $query
            ->where('is_active', true)
            ->where('schedule_type', MonitorScheduleType::Recurring->value)
            ->whereNotNull('next_run_at')
            ->where('next_run_at', '<=', $now);
    }

    /**
     * Determine whether the monitor runs against a local base URL.
     */
    public function usesLocalBaseUrl(): bool
    {
        return $this->mode === MonitorMode::Local;
    }

    /**
     * Determine whether the monitor is recurring.
     */
    public function isRecurring(): bool
    {
        return $this->schedule_type === MonitorScheduleType::Recurring;
    }

    /**
     * Determine whether the monitor uses an explicit route subset.
     */
    public function usesSelectedRoutes(): bool
    {
        return $this->route_scope === MonitorRouteScope::Selected;
    }

    /**
     * Get the human-readable route scope label.
     */
    public function routeScopeLabel(): string
    {
        return $this->route_scope->label();
    }

    /**
     * Resolve the base URL used by the monitor.
     */
    public function resolvedBaseUrl(): string
    {
        $baseUrl = $this->usesLocalBaseUrl()
            ? (string) $this->local_base_url
            : (string) $this->entity->url;

        return rtrim($baseUrl, '/');
    }

    /**
     * Get the human-readable interval label.
     */
    public function intervalLabel(): string
    {
        if (! $this->isRecurring() || ! $this->interval_minutes) {
            return 'Sob demanda';
        }

        return config('monitoring.interval_options')[$this->interval_minutes]
            ?? sprintf('A cada %d minutos', $this->interval_minutes);
    }

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mode' => MonitorMode::class,
            'schedule_type' => MonitorScheduleType::class,
            'route_scope' => MonitorRouteScope::class,
            'is_active' => 'boolean',
            'interval_minutes' => 'integer',
            'timeout_seconds' => 'integer',
            'expected_status_from' => 'integer',
            'expected_status_to' => 'integer',
            'next_run_at' => 'immutable_datetime',
            'last_run_started_at' => 'immutable_datetime',
            'last_run_finished_at' => 'immutable_datetime',
        ];
    }
}
