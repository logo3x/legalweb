<?php

namespace Database\Factories;

use App\Models\MarketingLead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MarketingLead>
 */
class MarketingLeadFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->name(),
            'source' => 'calculadora-terminos',
            'consent_at' => now(),
            'consent_text' => MarketingLead::CONSENT_TEXT,
            'ip_address' => fake()->ipv4(),
            'uses_count' => 1,
            'last_used_at' => now(),
        ];
    }

    public function unsubscribed(): static
    {
        return $this->state(fn (): array => ['unsubscribed_at' => now()]);
    }
}
