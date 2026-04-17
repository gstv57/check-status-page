<?php

namespace App\Models;

use App\Enums\MonitorRunStatus;
use Database\Factories\MonitorRunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'monitor_id',
    'batch_id',
    'status',
    'base_url',
    'total_routes',
    'success_count',
    'failure_count',
    'average_response_time_ms',
    'error_message',
    'started_at',
    'finished_at',
])]
class MonitorRun extends Model
{
    /** @use HasFactory<MonitorRunFactory> */
    use HasFactory;

    /**
     * Get the monitor that owns the run.
     */
    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class)->withTrashed();
    }

    /**
     * Get the route results associated with the run.
     */
    public function results(): HasMany
    {
        return $this->hasMany(MonitorResult::class);
    }

    /**
     * Scope the query to runs accessible by the given user.
     */
    public function scopeAccessibleBy(Builder $query, User $user): void
    {
        if ($user->isGlobal()) {
            return;
        }

        $query->whereHas('monitor', fn (Builder $monitorQuery) => $monitorQuery->accessibleBy($user));
    }

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MonitorRunStatus::class,
            'total_routes' => 'integer',
            'success_count' => 'integer',
            'failure_count' => 'integer',
            'average_response_time_ms' => 'integer',
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
        ];
    }
}
