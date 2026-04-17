<?php

use App\Enums\RoleName;
use App\Models\Entity;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

beforeEach(function (): void {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

function seedRolesAndPermissions(): void
{
    app(RolesAndPermissionsSeeder::class)->run();
    app(PermissionRegistrar::class)->forgetCachedPermissions();
}

/**
 * Create a user with the given role and optional entity scope.
 *
 * @param  array<int, Entity|int>  $entities
 */
function userWithRole(RoleName $role, bool $isGlobal = true, array $entities = []): User
{
    seedRolesAndPermissions();

    $user = User::factory()->create([
        'is_global' => $isGlobal,
    ]);

    $user->assignRole($role->value);

    if (! $isGlobal) {
        $user->entities()->sync(
            collect($entities)
                ->map(fn (Entity|int $entity): int => $entity instanceof Entity ? $entity->id : (int) $entity)
                ->all(),
        );
    }

    return $user;
}
