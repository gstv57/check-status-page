<?php

namespace App\Enums;

enum MonitorMode: string
{
    case Production = 'production';
    case Local = 'local';

    /**
     * Get the human-readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Production => 'Produção',
            self::Local => 'Local',
        };
    }
}
