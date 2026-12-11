<?php

use App\Models\Casa;
use App\Models\Paquete;
use App\Models\Residente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the dashboard displays the resident assigned to a package', function () {
    $residente = Residente::factory()->create([
        'nombre' => 'María Fernanda López',
    ]);
    $user = User::factory()->create([
        'rol' => 'residente',
        'residente_id' => $residente->id,
    ]);
    $casa = Casa::factory()->create(['codigo' => 'C10']);
    $residente->casas()->attach($casa);

    Paquete::query()->create([
        'residente_id' => $residente->id,
        'casa_id' => $casa->id,
        'empresa' => 'Servientrega',
        'detalles' => 'Caja mediana',
        'estado' => 'Pendiente',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText('Hola, '.$user->name)
        ->assertSeeText('Residente')
        ->assertSeeText('María Fernanda López')
        ->assertSeeText('C10');
});
