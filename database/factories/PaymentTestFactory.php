<?php

namespace Database\Factories;

use App\Models\PaymentTest;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PaymentTest>
 */
class PaymentTestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => 'LEGALWEB-TEST-'.now()->timestamp.'-'.Str::lower(Str::random(6)),
            'amount_in_cents' => 150000,
            'environment' => 'test',
            'status' => 'pending',
        ];
    }
}
