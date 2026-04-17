<?php

namespace App\Enums;

enum MonitorRunStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Completed = 'completed';
    case Partial = 'partial';
    case Failed = 'failed';

    /**
     * Get the human-readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Running => 'Em execução',
            self::Completed => 'Concluído',
            self::Partial => 'Parcial',
            self::Failed => 'Falhou',
        };
    }

    /**
     * Get the Flux badge color.
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::Pending => 'zinc',
            self::Running => 'sky',
            self::Completed => 'emerald',
            self::Partial => 'amber',
            self::Failed => 'rose',
        };
    }
}
