<?php

use App\Models\Casa;
use App\Models\Paquete;
use App\Models\Residente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a resident sees only their own packages in the personal views', function () {
    $residente = Residente::factory()->create(['nombre' => 'María Fernanda López']);
    $otroResidente = Residente::factory()->create(['nombre' => 'Otro Residente']);
    $casa = Casa::factory()->create();
    $otroCasa = Casa::factory()->create();
    $residente->casas()->attach($casa);
    $otroResidente->casas()->attach($otroCasa);
    $user = User::factory()->create([
        'rol' => 'residente',
        'residente_id' => $residente->id,
    ]);

    Paquete::query()->create([
        'residente_id' => $residente->id,
        'casa_id' => $casa->id,
        'empresa' => 'Servientrega',
        'detalles' => 'Paquete propio',
        'estado' => 'Entregado',
        'fecha_entrega' => now(),
        'recibido_por' => 'María Fernanda López',
    ]);
    Paquete::query()->create([
        'residente_id' => $otroResidente->id,
        'casa_id' => $otroCasa->id,
        'empresa' => 'Coordinadora',
        'detalles' => 'Paquete ajeno',
        'estado' => 'Entregado',
    ]);

    $this->actingAs($user)
        ->get(route('mis-paquetes'))
        ->assertOk()
        ->assertSeeText('Paquete propio')
        ->assertSeeText('Recibido por: María Fernanda López')
        ->assertDontSeeText('Paquete ajeno');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText('Mis paquetes')
        ->assertDontSeeText('Registrar Paquete')
        ->assertDontSeeText('Configuración');

    $this->actingAs($user)
        ->get(route('historial'))
        ->assertOk()
        ->assertSeeText('Paquete propio')
        ->assertDontSeeText('Paquete ajeno');
});

test('a resident cannot access operational or administrative actions', function () {
    $user = User::factory()->create(['rol' => 'residente']);

    $this->actingAs($user)->get(route('registro-paquetes'))->assertForbidden();
    $this->actingAs($user)->get(route('consultar'))->assertForbidden();
    $this->actingAs($user)->get(route('entrega'))->assertForbidden();
    $this->actingAs($user)->get(route('residentes'))->assertForbidden();
    $this->actingAs($user)->get(route('configuracion'))->assertForbidden();
    $this->actingAs($user)->get(route('paquetes'))->assertForbidden();
    $this->actingAs($user)->post(route('paquetes.store'), [])->assertForbidden();
});
