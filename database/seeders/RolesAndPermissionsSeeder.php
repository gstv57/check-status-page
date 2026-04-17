<?php

namespace Database\Seeders;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $guard = config('auth.defaults.guard', 'web');

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        collect(PermissionName::values())
            ->each(fn (string $permission) => Permission::findOrCreate($permission, $guard));

        $rolePermissions = [
            RoleName::SuperAdmin->value => PermissionName::values(),
            RoleName::ClientAdmin->value => PermissionName::values(),
            RoleName::CatalogManager->value => [
                PermissionName::DashboardView->value,
                PermissionName::SystemsViewAny->value,
                PermissionName::SystemsCreate->value,
                PermissionName::SystemsUpdate->value,
                PermissionName::SystemsDelete->value,
                PermissionName::SystemRoutesViewAny->value,
                PermissionName::SystemRoutesCreate->value,
                PermissionName::SystemRoutesUpdate->value,
                PermissionName::SystemRoutesDelete->value,
                PermissionName::SystemRoutesImport->value,
                PermissionName::EntitiesViewAny->value,
                PermissionName::EntitiesCreate->value,
                PermissionName::EntitiesUpdate->value,
                PermissionName::EntitiesDelete->value,
            ],
            RoleName::MonitorManager->value => [
                PermissionName::DashboardView->value,
                PermissionName::EntitiesViewAny->value,
                PermissionName::MonitorsViewAny->value,
                PermissionName::MonitorsCreate->value,
                PermissionName::MonitorsUpdate->value,
                PermissionName::MonitorsDelete->value,
                PermissionName::MonitorsRun->value,
                PermissionName::MonitorRunsViewAny->value,
                PermissionName::MonitorRunsView->value,
            ],
            RoleName::OperationsViewer->value => [
                PermissionName::DashboardView->value,
                PermissionName::EntitiesViewAny->value,
                PermissionName::MonitorsViewAny->value,
                PermissionName::MonitorRunsViewAny->value,
                PermissionName::MonitorRunsView->value,
            ],
            RoleName::Auditor->value => [
                PermissionName::DashboardView->value,
                PermissionName::AuditsView->value,
                PermissionName::SystemsViewAny->value,
                PermissionName::SystemRoutesViewAny->value,
                PermissionName::EntitiesViewAny->value,
                PermissionName::MonitorsViewAny->value,
                PermissionName::MonitorRunsViewAny->value,
                PermissionName::MonitorRunsView->value,
            ],
        ];

        foreach ($rolePermissions as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, $guard);
            $role->syncPermissions($permissions);
        }

        User::query()
            ->whereDoesntHave('roles')
            ->orderBy('id')
            ->get()
            ->each(function (User $user): void {
                if (! $user->isGlobal()) {
                    $user->forceFill(['is_global' => true])->saveQuietly();
                }

                $user->assignRole(RoleName::ClientAdmin->value);
            });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
