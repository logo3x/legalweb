<?php

namespace Database\Factories;

use App\Models\Prospect;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Prospect>
 */
class ProspectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'type' => 'abogado',
            'city' => 'Bucaramanga',
            'specialty' => 'Civil y familia',
            'channel' => 'linkedin',
            'profile_url' => 'https://www.linkedin.com/in/'.fake()->unique()->userName(),
            'status' => 'por_contactar',
        ];
    }

    public function institution(string $type = 'colegio'): static
    {
        return $this->state(fn (): array => [
            'type' => $type,
            'organization' => 'Colegio de Abogados de '.fake()->city(),
            'channel' => 'correo',
            'profile_url' => null,
            'email' => fake()->unique()->safeEmail(),
        ]);
    }

    public function contacted(int $times = 1, ?string $nextFollowUp = null): static
    {
        return $this->state(fn (): array => [
            'status' => 'contactado',
            'contact_count' => $times,
            'last_contacted_at' => now()->subDays(5),
            'next_follow_up_at' => $nextFollowUp ?? today()->toDateString(),
        ]);
    }
}
