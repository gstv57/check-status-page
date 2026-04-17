<?php

namespace App\Models;

use Database\Factories\SystemRouteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

#[Fillable(['system_id', 'name', 'path'])]
class SystemRoute extends Model implements Auditable
{
    /** @use HasFactory<SystemRouteFactory> */
    use AuditableTrait, HasFactory, SoftDeletes;

    protected $auditInclude = [
        'system_id',
        'name',
        'path',
    ];

    /**
     * Get the system that owns the route.
     */
    public function system(): BelongsTo
    {
        return $this->belongsTo(System::class)->withTrashed();
    }

    /**
     * Get the monitors that explicitly selected this route.
     */
    public function monitors(): BelongsToMany
    {
        return $this->belongsToMany(Monitor::class, 'monitor_system_route');
    }
}
