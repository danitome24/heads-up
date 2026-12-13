<?php

namespace Database\Factories;

use App\Enums\MaintenanceStatus;
use App\Models\Maintenance;
use App\Models\System;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Maintenance>
 */
class MaintenanceFactory extends Factory
{
    /**
     * A scheduled maintenance starting tomorrow, for two hours.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = now()->addDay()->startOfHour();

        return [
            'system_id' => System::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'status' => MaintenanceStatus::Scheduled,
            'scheduled_start' => $start,
            'estimated_end' => $start->addHours(2),
        ];
    }

    /**
     * The default: not started yet.
     */
    public function scheduled(): static
    {
        return $this->state(fn () => ['status' => MaintenanceStatus::Scheduled]);
    }

    /**
     * Started an hour ago, ending in an hour.
     */
    public function inProgress(): static
    {
        return $this->state(fn () => [
            'status' => MaintenanceStatus::InProgress,
            'scheduled_start' => now()->subHour(),
            'estimated_end' => now()->addHour(),
            'started_at' => now()->subHour(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => MaintenanceStatus::Completed,
            'scheduled_start' => now()->subHours(3),
            'estimated_end' => now()->subHour(),
            'started_at' => now()->subHours(3),
            'completed_at' => now()->subHour(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => MaintenanceStatus::Cancelled,
            'cancelled_at' => now(),
        ]);
    }
}
