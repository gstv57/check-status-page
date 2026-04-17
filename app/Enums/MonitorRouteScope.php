<?php

namespace App\Enums;

enum MonitorRouteScope: string
{
    /**
     * Run against every active route from the entity's system.
     */
    case All = 'all';

    /**
     * Run against an explicit subset of routes.
     */
    case Selected = 'selected';

    /**
     * Get the human-readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::All => 'Todas as rotas do sistema',
            self::Selected => 'Somente rotas selecionadas',
        };
    }
}
