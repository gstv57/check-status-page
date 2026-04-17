<?php

namespace App\Enums;

enum PermissionName: string
{
    case DashboardView = 'dashboard.view';
    case AuditsView = 'audits.view';

    case SystemsViewAny = 'systems.view-any';
    case SystemsCreate = 'systems.create';
    case SystemsUpdate = 'systems.update';
    case SystemsDelete = 'systems.delete';
    case SystemsRestore = 'systems.restore';
    case SystemsForceDelete = 'systems.force-delete';

    case SystemRoutesViewAny = 'system-routes.view-any';
    case SystemRoutesCreate = 'system-routes.create';
    case SystemRoutesUpdate = 'system-routes.update';
    case SystemRoutesDelete = 'system-routes.delete';
    case SystemRoutesRestore = 'system-routes.restore';
    case SystemRoutesForceDelete = 'system-routes.force-delete';
    case SystemRoutesImport = 'system-routes.import';

    case EntitiesViewAny = 'entities.view-any';
    case EntitiesCreate = 'entities.create';
    case EntitiesUpdate = 'entities.update';
    case EntitiesDelete = 'entities.delete';
    case EntitiesRestore = 'entities.restore';
    case EntitiesForceDelete = 'entities.force-delete';

    case MonitorsViewAny = 'monitors.view-any';
    case MonitorsCreate = 'monitors.create';
    case MonitorsUpdate = 'monitors.update';
    case MonitorsDelete = 'monitors.delete';
    case MonitorsRestore = 'monitors.restore';
    case MonitorsForceDelete = 'monitors.force-delete';
    case MonitorsRun = 'monitors.run';

    case MonitorRunsViewAny = 'monitor-runs.view-any';
    case MonitorRunsView = 'monitor-runs.view';

    /**
     * Get all permission names as strings.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
