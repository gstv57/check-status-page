<?php

namespace Database\Factories;

use App\Enums\MonitorRunStatus;
use App\Models\Monitor;
use App\Models\MonitorRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MonitorRun>
 */
class MonitorRunFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'monitor_id' => Monitor::factory(),
            'batch_id' => null,
            'status' => MonitorRunStatus::Pending,
            'base_url' => 'https://example.com',
            'total_routes' => 0,
            'success_count' => 0,
            'failure_count' => 0,
            'average_response_time_ms' => null,
            'error_message' => null,
            'started_at' => now(),
            'finished_at' => null,
        ];
    }
}
