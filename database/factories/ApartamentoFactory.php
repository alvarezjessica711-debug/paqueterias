<?php

namespace Database\Factories;

use App\Models\Apartamento;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @deprecated Use CasaFactory. */
class ApartamentoFactory extends Factory
{
    protected $model = Apartamento::class;

    public function definition(): array
    {
        return [
            'codigo' => 'LEG-'.fake()->unique()->numerify('####'),
            'activo' => true,
        ];
    }
}
