<?php

use App\Enums\RoleName;
use App\Models\Entity;
use App\Models\System;
use App\Models\SystemRoute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('database seeder imports the executive portal data', function () {
    $routes = json_decode(file_get_contents(base_path('rotas.json')), true, 512, JSON_THROW_ON_ERROR);

    $this->seed();

    $system = System::query()->where('name', 'Portal Executivo')->first();
    $user = User::query()->where('email', 'test@example.com')->first();

    expect($system)->not->toBeNull()
        ->and(SystemRoute::query()->count())->toBe(count($routes))
        ->and(Entity::query()->where('name', 'Prefeitura de Sorocaba')->exists())->toBeTrue()
        ->and($user)->not->toBeNull()
        ->and($user->hasRole(RoleName::ClientAdmin->value))->toBeTrue();
});
