<?php

namespace App\Enums;

enum MonitorScheduleType: string
{
    case Manual = 'manual';
    case Recurring = 'recurring';

    /**
     * Get the human-readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Recurring => 'Recorrente',
        };
    }
}
