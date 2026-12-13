<?php

namespace Database\Factories;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\System;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Incident>
 */
class IncidentFactory extends Factory
{
    /**
     * Define the model's default state: an open incident.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'system_id' => System::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'status' => IncidentStatus::Open,
        ];
    }

    /**
     * A resolved incident.
     */
    public function resolved(?string $closingMessage = null): static
    {
        return $this->state(fn () => [
            'status' => IncidentStatus::Resolved,
            'closing_message' => $closingMessage,
            'resolved_at' => now(),
        ]);
    }
}
