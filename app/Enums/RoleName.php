<?php

namespace App\Enums;

enum RoleName: string
{
    case SuperAdmin = 'super_admin';
    case ClientAdmin = 'client_admin';
    case CatalogManager = 'catalog_manager';
    case MonitorManager = 'monitor_manager';
    case OperationsViewer = 'operations_viewer';
    case Auditor = 'auditor';

    /**
     * Get all role names as strings.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
