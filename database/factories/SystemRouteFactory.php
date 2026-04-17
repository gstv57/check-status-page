<?php

namespace Database\Factories;

use App\Models\System;
use App\Models\SystemRoute;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SystemRoute>
 */
class SystemRouteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'system_id' => System::factory(),
            'name' => fake()->unique()->slug().'.index',
            'path' => '/'.fake()->unique()->slug(),
        ];
    }
}
