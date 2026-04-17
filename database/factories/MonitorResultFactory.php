<?php

namespace Database\Factories;

use App\Models\MonitorResult;
use App\Models\MonitorRun;
use App\Models\SystemRoute;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MonitorResult>
 */
class MonitorResultFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'monitor_run_id' => MonitorRun::factory(),
            'system_route_id' => SystemRoute::factory(),
            'route_name' => fake()->slug().'.index',
            'path' => '/'.fake()->slug(),
            'full_url' => fake()->url(),
            'status_code' => 200,
            'response_time_ms' => fake()->numberBetween(30, 800),
            'is_success' => true,
            'started_at' => now(),
            'finished_at' => now()->addMilliseconds(fake()->numberBetween(30, 800)),
            'final_url' => fake()->url(),
            'error_type' => null,
            'error_message' => null,
        ];
    }
}
