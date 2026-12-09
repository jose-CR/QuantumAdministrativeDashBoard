<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Gestion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Gestion>
 */
class GestionFactory extends Factory
{
    protected $model = Gestion::class;

    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'persona' => 'Vendedor de pruebas',
            'numero_telefono' => '7777-7777',
            'comentario' => fake()->sentence(8),
        ];
    }
}
