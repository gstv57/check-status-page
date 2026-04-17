<?php

namespace App\Actions\Audits;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Event;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Events\AuditCustom;

class RecordCustomAuditAction
{
    /**
     * Record a custom audit entry for an auditable model.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function __invoke(
        AuditableContract $model,
        string $event,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): void
    {
        $model->auditCustomOld = $oldValues ?? $this->snapshot($model);
        $model->auditCustomNew = $newValues ?? [];
        $model->auditEvent = $event;
        $model->isCustomEvent = true;

        try {
            Event::dispatch(new AuditCustom($model));
        } finally {
            $model->auditCustomOld = null;
            $model->auditCustomNew = null;
            $model->auditEvent = null;
            $model->isCustomEvent = false;
        }
    }

    /**
     * Build a safe snapshot using the model audit include/exclude settings.
     *
     * @return array<string, mixed>
     */
    protected function snapshot(AuditableContract $model): array
    {
        $attributes = $model->attributesToArray();
        $includedAttributes = $model->getAuditInclude();

        if ($includedAttributes !== []) {
            return Arr::only($attributes, $includedAttributes);
        }

        return Arr::except($attributes, $model->getAuditExclude());
    }
}
