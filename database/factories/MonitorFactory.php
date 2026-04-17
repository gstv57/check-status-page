<?php

namespace Database\Factories;

use App\Enums\MonitorMode;
use App\Enums\MonitorRouteScope;
use App\Enums\MonitorScheduleType;
use App\Models\Entity;
use App\Models\Monitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Monitor>
 */
class MonitorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $mode = fake()->randomElement(MonitorMode::cases());

        return [
            'entity_id' => Entity::factory(),
            'name' => 'Monitor '.fake()->unique()->words(2, true),
            'mode' => $mode,
            'local_base_url' => $mode === MonitorMode::Local
                ? 'http://host.docker.internal:8000'
                : null,
            'schedule_type' => MonitorScheduleType::Manual,
            'route_scope' => MonitorRouteScope::All,
            'interval_minutes' => null,
            'timeout_seconds' => config('monitoring.default_timeout_seconds'),
            'expected_status_from' => config('monitoring.default_expected_status_from'),
            'expected_status_to' => config('monitoring.default_expected_status_to'),
            'is_active' => true,
            'next_run_at' => null,
            'last_run_started_at' => null,
            'last_run_finished_at' => null,
        ];
    }

    /**
     * Indicate the monitor is local.
     */
    public function local(): static
    {
        return $this->state(fn (): array => [
            'mode' => MonitorMode::Local,
            'local_base_url' => 'http://host.docker.internal:8000',
        ]);
    }

    /**
     * Indicate the monitor is recurring.
     */
    public function recurring(int $intervalMinutes = 5): static
    {
        return $this->state(fn (): array => [
            'schedule_type' => MonitorScheduleType::Recurring,
            'interval_minutes' => $intervalMinutes,
            'next_run_at' => now(),
        ]);
    }
}
