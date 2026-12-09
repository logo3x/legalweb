<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'document_type' => fake()->randomElement(['CC', 'CE', 'NIT', 'PP', 'TI']),
            'document_number' => fake()->unique()->numerify('##########'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('3#########'),
            'address' => fake()->address(),
            'city' => fake()->randomElement(['Bogotá', 'Medellín', 'Cali', 'Barranquilla', 'Cartagena', 'Bucaramanga']),
            'notes' => fake()->optional()->sentence(),
            'user_id' => User::factory(),
            // En la app viene activa; en pruebas se activa solo donde se necesita (evita consultas a la Rama).
            'process_monitoring_enabled' => false,
        ];
    }
}
