<?php

namespace Database\Seeders;

use App\Models\Residente;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $maria = Residente::query()->where('nombre', 'Mariana López Ramírez')->first();

        User::query()->updateOrCreate(
            ['email' => 'juan.piedradita@valledesanremo.test'],
            [
                'name' => 'Juan Piedradita',
                'password' => Hash::make('ValleSanRemo2026!'),
                'rol' => 'admin',
                'residente_id' => null,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'vigilante@valledesanremo.test'],
            [
                'name' => 'Evelin Arias',
                'password' => Hash::make('ValleSanRemo2026!'),
                'rol' => 'vigilante',
                'residente_id' => null,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Carlos Andrés Ramírez',
                'password' => Hash::make('ValleSanRemo2026!'),
                'rol' => 'vigilante',
                'residente_id' => null,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'vigilante.prueba@example.test'],
            [
                'name' => 'Andrés Felipe Torres',
                'password' => Hash::make('ValleSanRemo2026!'),
                'rol' => 'vigilante',
                'residente_id' => null,
            ],
        );

        if ($maria) {
            User::query()->updateOrCreate(
                ['email' => 'maria.lopez@valledesanremo.test'],
                [
                    'name' => $maria->nombre,
                    'password' => Hash::make('ValleSanRemo2026!'),
                    'rol' => 'residente',
                    'residente_id' => $maria->id,
                ],
            );
        }
    }
}
