<?php

namespace App\Models;

use Database\Factories\MonitorResultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'monitor_run_id',
    'system_route_id',
    'route_name',
    'path',
    'full_url',
    'status_code',
    'response_time_ms',
    'is_success',
    'started_at',
    'finished_at',
    'final_url',
    'error_type',
    'error_message',
    'screenshot_path',
])]
class MonitorResult extends Model
{
    /** @use HasFactory<MonitorResultFactory> */
    use HasFactory;

    /**
     * Get the run that owns the result.
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(MonitorRun::class, 'monitor_run_id');
    }

    /**
     * Get the route associated with the result.
     */
    public function route(): BelongsTo
    {
        return $this->belongsTo(SystemRoute::class, 'system_route_id')->withTrashed();
    }

    /**
     * Scope the query to results accessible by the given user.
     */
    public function scopeAccessibleBy(Builder $query, User $user): void
    {
        if ($user->isGlobal()) {
            return;
        }

        $query->whereHas('run', fn (Builder $runQuery) => $runQuery->accessibleBy($user));
    }

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'response_time_ms' => 'integer',
            'is_success' => 'boolean',
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
        ];
    }
}
