<?php

namespace Database\Factories;

use App\Models\CollectionAccount;
use App\Models\Firm;
use App\Models\LegalCase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CollectionAccount>
 */
class CollectionAccountFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'firm_id' => Firm::factory(),
            'legal_case_id' => LegalCase::factory(),
            'number' => fake()->unique()->numberBetween(1, 9999),
            'issued_on' => now(),
            'due_on' => now()->addDays(15),
            'concept' => 'Honorarios profesionales',
            'total' => 1000000,
            'status' => 'emitida',
            'issuer' => ['name' => fake()->company(), 'document' => 'NIT 900123456-7'],
            'customer' => ['name' => fake()->name(), 'document' => 'CC 1020345678'],
            'lines' => [['date' => now()->toDateString(), 'type' => 'concepto', 'description' => 'Honorarios', 'hours' => null, 'amount' => 1000000]],
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pagada',
            'paid_at' => now(),
        ]);
    }
}
