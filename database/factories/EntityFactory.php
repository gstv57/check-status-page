<?php

namespace Database\Factories;

use App\Models\Entity;
use App\Models\System;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Entity>
 */
class EntityFactory extends Factory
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
            'name' => fake()->unique()->company(),
            'url' => rtrim(fake()->unique()->url(), '/'),
        ];
    }
}
