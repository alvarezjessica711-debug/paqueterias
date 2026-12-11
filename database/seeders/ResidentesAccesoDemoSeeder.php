<?php

namespace Database\Seeders;

use App\Models\Residente;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class ResidentesAccesoDemoSeeder extends Seeder
{
    public const PASSWORD_DEMO = 'ResidenteDemo#2026-SRM';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Las cuentas ficticias de residentes solo se pueden crear en local o testing.');
        }

        DB::transaction(function (): void {
            Residente::query()
                ->where('activo', true)
                ->with('user')
                ->orderBy('id')
                ->get()
                ->each(function (Residente $residente): void {
                    if ($residente->user !== null) {
                        return;
                    }

                    $emailBase = 'residente-'.$residente->id.'@demo.valledesanremo.test';
                    $email = $emailBase;
                    $sufijo = 1;

                    while (User::query()->where('email', $email)->exists()) {
                        $email = 'residente-'.$residente->id.'-'.$sufijo.'@demo.valledesanremo.test';
                        $sufijo++;
                    }

                    User::query()->create([
                        'name' => $residente->nombre,
                        'email' => $email,
                        'password' => Hash::make(self::PASSWORD_DEMO),
                        'rol' => 'residente',
                        'residente_id' => $residente->id,
                        'activo' => true,
                    ]);
                });
        });
    }
}
