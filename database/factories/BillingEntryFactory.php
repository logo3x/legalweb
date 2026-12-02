<?php

namespace Database\Factories;

use App\Models\BillingEntry;
use App\Models\LegalCase;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BillingEntry>
 */
class BillingEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'legal_case_id' => LegalCase::factory(),
            'user_id' => User::factory(),
            'type' => 'concepto',
            'description' => fake()->sentence(4),
            'hours' => null,
            'rate_per_hour' => null,
            'amount' => fake()->numberBetween(1, 20) * 50000,
            'entry_date' => fake()->dateTimeBetween('-2 months', 'now'),
            'is_billable' => true,
            'is_billed' => false,
        ];
    }

    /**
     * Hora de trabajo con tarifa.
     */
    public function hours(float $hours = 2, int $rate = 150000): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'hora',
            'hours' => $hours,
            'rate_per_hour' => $rate,
            'amount' => $hours * $rate,
        ]);
    }
}
