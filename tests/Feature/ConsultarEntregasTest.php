<?php

use App\Models\Casa;
use App\Models\Paquete;
use App\Models\Residente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function paqueteConsulta(Residente $residente, Casa $casa, string $destinatario, string $estado = 'Pendiente'): Paquete
{
    return Paquete::query()->create([
        'residente_id' => $residente->id,
        'casa_id' => $casa->id,
        'empresa' => 'Mensajería de prueba',
        'destinatario' => $destinatario,
        'estado' => $estado,
    ]);
}

test('vigilante can search pending packages by full house code, resident full name and recipient name', function () {
    $vigilante = User::factory()->create(['rol' => 'vigilante']);
    $residenteA = Residente::factory()->create(['nombre' => 'Valentina Ríos']);
    $residenteB = Residente::factory()->create(['nombre' => 'Bruno Salazar']);
    $casaA1 = Casa::query()->where('codigo', 'A1')->firstOrFail();
    $casaB1 = Casa::query()->where('codigo', 'B1')->firstOrFail();
    $residenteA->casas()->attach($casaA1);
    $residenteB->casas()->attach($casaB1);

    paqueteConsulta($residenteA, $casaA1, 'Valentina Ríos');
    paqueteConsulta($residenteA, $casaA1, 'Ana López');
    paqueteConsulta($residenteB, $casaB1, 'Bruno Salazar');
    paqueteConsulta($residenteB, $casaB1, 'Pedro García', 'Entregado');

    $this->actingAs($vigilante)->get(route('consultar', ['busqueda' => 'A1']))
        ->assertOk()->assertSeeText('Valentina Ríos')->assertSeeText('Ana López')->assertDontSeeText('Bruno Salazar');

    $this->actingAs($vigilante)->get(route('consultar', ['busqueda' => 'Valentina Ríos']))
        ->assertOk()->assertSeeText('Valentina Ríos')->assertSeeText('Ana López')->assertDontSeeText('Bruno Salazar');

    $this->actingAs($vigilante)->get(route('consultar', ['busqueda' => 'B1']))
        ->assertOk()->assertSeeText('Bruno Salazar')->assertDontSeeText('Pedro García')->assertDontSeeText('Valentina Ríos');

    $this->actingAs($vigilante)->get(route('consultar', ['busqueda' => 'Ana López']))
        ->assertOk()->assertSeeText('Ana López')->assertDontSeeText('Valentina Ríos');
});

test('consultar form submits with enter, clear returns initial list, and no match has an empty message', function () {
    $vigilante = User::factory()->create(['rol' => 'vigilante']);
    $residente = Residente::factory()->create(['nombre' => 'Amalia Prueba']);
    $casa = Casa::query()->where('codigo', 'F5')->firstOrFail();
    $residente->casas()->attach($casa);
    paqueteConsulta($residente, $casa, 'Anita F5');

    $this->actingAs($vigilante)->get(route('consultar', ['busqueda' => 'NO-EXISTE']))
        ->assertOk()->assertSeeText('No se encontraron paquetes.')->assertDontSeeText('Anita F5');

    $this->actingAs($vigilante)->get(route('consultar'))
        ->assertOk()->assertSeeText('Entregas pendientes')->assertSeeText('Anita F5')
        ->assertSee('method="get"', false)->assertSee('type="search"', false)
        ->assertSee(route('consultar'), false);
});
