<?php

use App\Models\Casa;
use App\Models\AutorizacionRetiro;
use App\Models\Paquete;
use App\Models\Residente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

function paqueteRnf(array $atributos = []): Paquete
{
    $residente = $atributos['residente'] ?? Residente::factory()->create();
    $casa = $atributos['casa'] ?? Casa::factory()->create();
    $residente->casas()->syncWithoutDetaching([$casa->id]);

    return Paquete::query()->create(array_merge([
        'residente_id' => $residente->id,
        'casa_id' => $casa->id,
        'empresa' => 'Mensajería Segura',
        'destinatario' => $residente->nombre,
        'estado' => 'Pendiente',
    ], collect($atributos)->except(['residente', 'casa'])->all()));
}

test('vigilante registration form is usable and responsive-ready', function () {
    $vigilante = User::factory()->create(['rol' => 'vigilante']);
    $residente = Residente::factory()->create();
    $casa = Casa::factory()->create();
    $casaInactivo = Casa::factory()->create(['codigo' => 'F99', 'activo' => false]);
    $residente->casas()->attach($casa);
    $residente->casas()->attach($casaInactivo);

    $this->actingAs($vigilante)->get(route('registro-paquetes'))
        ->assertOk()
        ->assertSee('name="viewport"', false)
        ->assertDontSee('Paso 1 de 2')
        ->assertDontSee('Paso 2 de 2')
        ->assertSee('Código de casa')
        ->assertSee('casa_id')
        ->assertSee('const casas =', false)
        ->assertDontSee('residente_busqueda')
        ->assertDontSee('id="direccion"', false)
        ->assertSee('empresa')
        ->assertDontSee('guia')
        ->assertSee('foto')
        ->assertSee('detalles')
        ->assertSee('Registrar y notificar al residente')
        ->assertDontSee('F99');
});

test('security middleware isolates roles, resident data, inactive accounts and invalid files', function () {
    $admin = User::factory()->create(['rol' => 'admin']);
    $vigilante = User::factory()->create(['rol' => 'vigilante']);
    $residenteUno = Residente::factory()->create();
    $residenteDos = Residente::factory()->create();
    $usuarioResidente = User::factory()->create(['rol' => 'residente', 'residente_id' => $residenteUno->id]);
    $casaUno = Casa::factory()->create();
    $residenteUno->casas()->attach($casaUno);
    $casaDos = Casa::factory()->create();
    $residenteDos->casas()->attach($casaDos);
    paqueteRnf(['residente' => $residenteDos, 'casa' => $casaDos, 'destinatario' => 'Ajeno RNF']);

    $this->actingAs($vigilante)->get(route('residentes'))->assertForbidden();
    $this->actingAs($usuarioResidente)->get(route('reportes'))->assertForbidden();
    $this->actingAs($usuarioResidente)->get(route('registro-paquetes'))->assertForbidden();
    $this->actingAs($usuarioResidente)->get(route('mis-paquetes'))->assertDontSee('AJENO-RNF');
    $this->actingAs($usuarioResidente)->post(route('autorizaciones.store', paqueteRnf(['residente' => $residenteDos, 'casa' => $casaDos])))->assertForbidden();
    $this->actingAs($vigilante)->from(route('registro-paquetes'))->post(route('paquetes.store'), [
        'casa_id' => $casaUno->id, 'empresa' => 'Empresa',
        'destinatario' => 'Residente',
        'foto' => UploadedFile::fake()->create('archivo.exe', 100, 'application/x-msdownload'),
    ])->assertSessionHasErrors('foto');
    $inactivo = User::factory()->create(['rol' => 'vigilante', 'activo' => false]);
    $this->actingAs($inactivo)->get(route('registro-paquetes'))->assertRedirect(route('login'));
    $this->actingAs($admin)->get(route('reportes'))->assertOk();
    expect(Hash::check('password', User::factory()->create(['password' => Hash::make('password')])->password))->toBeTrue();
});

test('public health check only exposes availability status', function () {
    $this->get(route('health'))
        ->assertOk()
        ->assertExactJson(['status' => 'ok'])
        ->assertDontSee('APP_KEY')
        ->assertDontSee('password');
});

test('package registration and notification complete within three seconds in the test environment', function () {
    Notification::fake();
    $vigilante = User::factory()->create(['rol' => 'vigilante']);
    $residente = Residente::factory()->create();
    $casa = Casa::factory()->create();
    $residente->casas()->attach($casa);
    User::factory()->create(['rol' => 'residente', 'residente_id' => $residente->id]);

    $inicio = hrtime(true);
    $this->actingAs($vigilante)->post(route('paquetes.store'), [
        'casa_id' => $casa->id, 'empresa' => 'Entrega Rápida',
        'destinatario' => 'Residente',
    ])->assertRedirect(route('confirmacion'));
    $duracionSegundos = (hrtime(true) - $inicio) / 1_000_000_000;

    expect($duracionSegundos)->toBeLessThan(3.0);
});

test('delivery traceability is server controlled and immutable after delivery', function () {
    $vigilante = User::factory()->create(['rol' => 'vigilante']);
    $otroVigilante = User::factory()->create(['rol' => 'vigilante']);
    $residente = Residente::factory()->create(['nombre' => 'Residente RNF']);
    $casa = Casa::factory()->create();
    $paquete = paqueteRnf(['residente' => $residente, 'casa' => $casa]);

    $this->actingAs($vigilante)->post(route('entrega.validar', $paquete), ['codigo_entrega' => $paquete->codigo_entrega])->assertSessionHas('success');
    $this->actingAs($vigilante)->post(route('entrega.confirmar', $paquete), [
        'tipo_receptor' => 'residente',
        'entregado_por' => $otroVigilante->id,
        'fecha_entrega' => '2000-01-01 00:00:00',
        'recibido_por' => 'Nombre manipulado',
    ])->assertRedirect(route('historial'));

    $entregado = $paquete->fresh();
    expect($entregado->estado)->toBe('Entregado')->and($entregado->entregado_por)->toBe($vigilante->id)->and($entregado->recibido_por)->toBe($residente->nombre)->and($entregado->fecha_entrega->isToday())->toBeTrue();
    $trazabilidad = [$entregado->entregado_por, $entregado->recibido_por, $entregado->fecha_entrega->format('c'), $entregado->codigo_entrega_usado_en->format('c')];

    $this->actingAs($otroVigilante)->post(route('entrega.confirmar', $entregado), [
        'tipo_receptor' => 'residente', 'entregado_por' => $otroVigilante->id,
    ])->assertSessionHas('error', 'Este paquete ya fue entregado.');
    expect([$entregado->fresh()->entregado_por, $entregado->fresh()->recibido_por, $entregado->fresh()->fecha_entrega->format('c'), $entregado->fresh()->codigo_entrega_usado_en->format('c')])->toBe($trazabilidad);
});

test('delivery to an authorized person consumes the authorization with traceability', function () {
    $vigilante = User::factory()->create(['rol' => 'vigilante']);
    $residente = Residente::factory()->create(['nombre' => 'Residente Autorización']);
    $casa = Casa::factory()->create();
    $paquete = paqueteRnf(['residente' => $residente, 'casa' => $casa]);
    $autorizacion = AutorizacionRetiro::query()->create([
        'paquete_id' => $paquete->id, 'residente_id' => $residente->id, 'nombre_autorizado' => 'Tercero RNF',
        'documento_autorizado' => '123456', 'relacion' => 'Familiar', 'estado' => AutorizacionRetiro::ACTIVA,
    ]);

    $this->actingAs($vigilante)->post(route('entrega.validar', $paquete), ['codigo_entrega' => $paquete->codigo_entrega])->assertSessionHas('success');
    $this->actingAs($vigilante)->post(route('entrega.confirmar', $paquete), ['tipo_receptor' => 'autorizado'])->assertSessionHas('success');

    expect($paquete->fresh()->recibido_por)->toBe('Tercero RNF')->and($paquete->fresh()->entregado_por)->toBe($vigilante->id)->and($paquete->fresh()->fecha_entrega)->not->toBeNull()->and($autorizacion->fresh()->estado)->toBe(AutorizacionRetiro::UTILIZADA);
});
