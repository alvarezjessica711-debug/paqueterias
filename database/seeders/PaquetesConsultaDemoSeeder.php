<?php

namespace Database\Seeders;

use App\Models\Casa;
use App\Models\Paquete;
use App\Models\Residente;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PaquetesConsultaDemoSeeder extends Seeder
{
    /**
     * Seed optional fake packages for local search testing.
     * Run explicitly with: php artisan db:seed --class=PaquetesConsultaDemoSeeder
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Los datos de consulta de demostración solo se pueden cargar en local o testing.');
        }

        DB::transaction(function (): void {
            // The catalogue migration provides these records. Validate rather
            // than create or rewrite houses so existing links stay untouched.
            foreach (range('A', 'F') as $manzana) {
                foreach (range(1, 5) as $numero) {
                    $codigo = $manzana.$numero;
                    if (! DB::table('casas')->where('codigo', $codigo)->exists()) {
                        throw new RuntimeException("No existe la casa {$codigo}; ejecuta primero las migraciones pendientes.");
                    }
                }
            }

            $residentes = [
                'A1' => ['Valentina Juliana Ríos Cárdenas', 'Laura Sofía Méndez Restrepo'],
                'A2' => ['Santiago Andrés Pardo Vélez'],
                'B1' => ['Bruno Esteban Salazar Gómez'],
                'B2' => ['Juliana Marcela Acosta Rincón'],
                'C1' => ['Nora Isabel Castillo Mejía'],
                'C2' => ['Tomás Alejandro Herrera Osorio'],
                'D1' => ['Sara Lucía Beltrán Giraldo'],
                'D2' => ['Nicolás David Vega Montoya'],
                'E1' => ['Gabriela Fernanda Ortiz Salazar'],
                'E2' => ['Mateo Sebastián Cárdenas Ruiz'],
                'F1' => ['Isabella Camila Cruz Pineda'],
                'F2' => ['Samuel Felipe Rojas Quintero'],
            ];

            foreach ($residentes as $codigo => $nombres) {
                $casa = Casa::query()->where('codigo', $codigo)->firstOrFail();
                foreach ($nombres as $nombre) {
                    $residente = Residente::query()->firstOrCreate(['nombre' => $nombre], ['activo' => true]);
                    $residente->casas()->syncWithoutDetaching([$casa->id]);
                }
            }

            // These fixture timestamps are Colombia wall time, inserted directly into SQLite.
            $paquetesDemo = [
                ['A1', 'Valentina Juliana Ríos Cárdenas', 'Coordinadora', 'Pendiente', '2026-09-01 09:15:00'],
                ['A1', 'Laura Sofía Méndez Restrepo', 'Servientrega', 'Entregado', '2026-09-02 10:30:00'],
                ['A2', 'Santiago Andrés Pardo Vélez', 'Inter Rapidísimo', 'Pendiente', '2026-09-03 11:45:00'],
                ['B1', 'Bruno Esteban Salazar Gómez', 'Envía', 'Pendiente', '2026-09-04 08:20:00'],
                ['B1', 'Bruno Esteban Salazar Gómez', 'TCC', 'Entregado', '2026-09-05 13:00:00'],
                ['B2', 'Juliana Marcela Acosta Rincón', 'DHL', 'Pendiente', '2026-09-06 14:10:00'],
                ['C1', 'Nora Isabel Castillo Mejía', 'Coordinadora', 'Pendiente', '2026-09-07 09:40:00'],
                ['C1', 'Nora Isabel Castillo Mejía', 'FedEx', 'Entregado', '2026-09-08 16:25:00'],
                ['C2', 'Tomás Alejandro Herrera Osorio', 'Servientrega', 'Pendiente', '2026-09-09 12:05:00'],
                ['D1', 'Sara Lucía Beltrán Giraldo', 'Mercado Libre', 'Entregado', '2026-09-10 10:00:00'],
                ['D2', 'Nicolás David Vega Montoya', 'Coordinadora', 'Pendiente', '2026-09-11 15:30:00'],
                ['E1', 'Gabriela Fernanda Ortiz Salazar', 'TCC', 'Pendiente', '2026-09-12 08:45:00'],
                ['E2', 'Mateo Sebastián Cárdenas Ruiz', 'Envía', 'Entregado', '2026-09-13 11:10:00'],
                ['F1', 'Isabella Camila Cruz Pineda', 'DHL', 'Pendiente', '2026-09-14 13:55:00'],
                ['F2', 'Samuel Felipe Rojas Quintero', 'Inter Rapidísimo', 'Pendiente', '2026-09-15 09:25:00'],
            ];

            $creados = 0;
            $vigilanteId = DB::table('users')->where('rol', 'vigilante')->where('activo', true)->value('id');
            foreach ($paquetesDemo as [$codigo, $nombre, $empresa, $estado, $fecha]) {
                $residente = Residente::query()->where('nombre', $nombre)->firstOrFail();
                $casa = $residente->casas()->where('codigo', $codigo)->firstOrFail();
                $entregado = $estado === 'Entregado';

                DB::table('paquetes')->insert([
                    'residente_id' => $residente->id,
                    'casa_id' => $casa->id,
                    'empresa' => $empresa,
                    'destinatario' => $nombre,
                    'direccion' => $codigo,
                    'detalles' => 'Dato ficticio para probar consultas; no es un registro real de entrega.',
                    'estado' => $estado,
                    'fecha_entrega' => $entregado ? $fecha : null,
                    'recibido_por' => $entregado ? $nombre : null,
                    'entregado_por' => $entregado ? $vigilanteId : null,
                    'firma' => null,
                    'created_at' => $fecha,
                    'updated_at' => $fecha,
                ]);
                $creados++;
            }

            $this->command?->info("Paquetes ficticios de consulta creados: {$creados}.");
        });
    }
}
