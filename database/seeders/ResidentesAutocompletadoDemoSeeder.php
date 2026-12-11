<?php

namespace Database\Seeders;

use App\Models\Casa;
use App\Models\Residente;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ResidentesAutocompletadoDemoSeeder extends Seeder
{
    /**
     * Add clearly marked fictional residents only to active catalogue houses
     * that currently have no active resident. Existing people and links stay untouched.
     * Run explicitly in local/testing with: php artisan db:seed --class=ResidentesAutocompletadoDemoSeeder
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Los residentes ficticios solo se pueden cargar en local o testing.');
        }

        DB::transaction(function (): void {
            $nombresDemo = [
                'Mariana López Ramírez',
                'Laura Marcela Gómez',
                'Sebastián Ramírez Castro',
                'Andrea Valentina Ríos',
                'Mateo Alejandro Gómez',
                'Camila Sofía Pardo',
                'Daniel Esteban Ruiz',
                'Valeria Natalia Torres',
                'Nicolás Andrés Salazar',
                'Sofía Elena Cárdenas',
                'Diego Martín Carmona',
                'Isabella Paz Moreno',
                'Felipe José Alvarado',
                'Paula Daniela Sarmiento',
                'Alejandro Simón Rincón',
                'Lucía María Beltrán',
                'Javier Esteban Mora',
                'Tatiana Melissa Ortega',
                'Samuel David Peña',
                'Natalia Cristina Varela',
                'Emilio Andrés Navarro',
                'Diana Carolina Figueroa',
                'Tomás Rafael Echeverry',
                'Mónica Andrea Gutiérrez',
                'Rafael Sebastián Quintero',
            ];

            $creados = 0;
            $indice = 0;
            foreach (range('A', 'F') as $manzana) {
                foreach (range(1, 5) as $numero) {
                    $codigo = $manzana.$numero;
                    $casa = Casa::query()
                        ->where('codigo', $codigo)
                        ->where('activo', true)
                        ->first();

                    if ($casa === null || $casa->residentes()->where('residentes.activo', true)->exists()) {
                        continue;
                    }

                    $nombre = $nombresDemo[$indice % count($nombresDemo)];
                    $indice++;

                    $residente = Residente::query()->firstOrCreate(
                        ['nombre' => $nombre],
                        ['activo' => true],
                    );

                    if (! $casa->residentes()->whereKey($residente->id)->exists()) {
                        $casa->residentes()->attach($residente->id);
                    }

                    $creados++;
                }
            }

            $this->command?->info("Residentes de prueba creados para autocompletado: {$creados}; casas con asociaciones existentes no se modificaron.");
        });
    }
}
