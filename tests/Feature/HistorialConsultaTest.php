<?php

use App\Models\Casa;
use App\Models\Paquete;
use App\Models\Residente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function crearPaqueteHistorial(Residente $residente, Casa $casa, array $atributos = []): Paquete
{
    $paquete = Paquete::query()->create([
        'residente_id' => $residente->id,
        'casa_id' => $casa->id,
        'empresa' => 'Servientrega',
        'detalles' => 'Historial-'.fake()->unique()->numerify('####'),
        'estado' => 'Pendiente',
        ...$atributos,
    ]);

    if (array_key_exists('created_at', $atributos) || array_key_exists('updated_at', $atributos)) {
        $paquete->forceFill([
            'created_at' => $atributos['created_at'] ?? $paquete->created_at,
            'updated_at' => $atributos['updated_at'] ?? $paquete->updated_at,
        ])->saveQuietly();
    }

    return $paquete->fresh();
}

test('an administrator can consult all packages and filter history by status, dates and search terms', function () {
    $admin = User::factory()->create(['rol' => 'admin']);
    $residente = Residente::factory()->create(['nombre' => 'Laura Gómez']);
    $casa = Casa::factory()->create(['codigo' => 'C10']);
    $residente->casas()->attach($casa);

    $pendiente = crearPaqueteHistorial($residente, $casa, ['detalles' => 'PENDIENTE-001']);
    $entregado = crearPaqueteHistorial($residente, $casa, [
        'detalles' => 'ENTREGADA-001',
        'empresa' => 'Coordinadora',
        'estado' => 'Entregado',
        'fecha_entrega' => now(),
        'recibido_por' => 'Laura Gómez',
    ]);
    $antiguo = crearPaqueteHistorial($residente, $casa, ['detalles' => 'ANTIGUA-001']);
    Paquete::query()->whereKey($antiguo)->update(['created_at' => now()->subMonth(), 'updated_at' => now()->subMonth()]);

    $this->actingAs($admin)
        ->get(route('historial'))
        ->assertOk()
        ->assertSeeText('Laura Gómez')
        ->assertSeeText('Servientrega')
        ->assertSeeText('Coordinadora');

    $this->actingAs($admin)
        ->get(route('historial', ['estado' => 'Pendiente']))
        ->assertOk()
        ->assertSeeText('Laura Gómez')
        ->assertSeeText('Servientrega')
        ->assertDontSeeText('Coordinadora');

    $this->actingAs($admin)
        ->get(route('historial', ['estado' => 'Entregado', 'fecha_desde' => now()->toDateString(), 'fecha_hasta' => now()->toDateString()]))
        ->assertOk()
        ->assertSeeText('Coordinadora')
        ->assertDontSeeText('29/09/2026');

    $this->actingAs($admin)
        ->get(route('historial', ['busqueda' => 'Coordinadora']))
        ->assertOk()
        ->assertSeeText('Coordinadora')
        ->assertDontSeeText('Servientrega');

    $this->actingAs($admin)
        ->get(route('historial', ['residente' => 'Laura', 'casa' => 'C10']))
        ->assertOk()
        ->assertSeeText('Laura Gómez')
        ->assertSeeText('C10');

    $this->actingAs($admin)
        ->get(route('historial', ['casa' => 'C10']))
        ->assertOk()
        ->assertSeeText($pendiente->guia);
});

test('administrator history pagination keeps active filters', function () {
    $admin = User::factory()->create(['rol' => 'admin']);
    $residente = Residente::factory()->create();
    $casa = Casa::factory()->create();
    $residente->casas()->attach($casa);

    foreach (range(1, 16) as $numero) {
        crearPaqueteHistorial($residente, $casa, ['detalles' => "PAGINADA-{$numero}"]);
    }

    $this->actingAs($admin)
        ->get(route('historial', ['estado' => 'Pendiente']))
        ->assertOk()
        ->assertSee('Página 1 de 2')
        ->assertSee('estado=Pendiente', false);
});

test('a resident filters only their own packages using a valid date range and status', function () {
    $residente = Residente::factory()->create(['nombre' => 'María López']);
    $otroResidente = Residente::factory()->create(['nombre' => 'Otra Persona']);
    $casa = Casa::factory()->create();
    $otroCasa = Casa::factory()->create();
    $residente->casas()->attach($casa);
    $otroResidente->casas()->attach($otroCasa);
    $usuario = User::factory()->create(['rol' => 'residente', 'residente_id' => $residente->id]);

    $pendiente = crearPaqueteHistorial($residente, $casa, [
        'detalles' => 'PROPIO-PENDIENTE',
        'created_at' => '2026-02-09 08:30:00',
        'updated_at' => '2026-02-09 08:30:00',
    ]);
    $entregado = crearPaqueteHistorial($residente, $casa, [
        'detalles' => 'PROPIO-ENTREGADO',
        'estado' => 'Entregado',
        'fecha_entrega' => '2026-02-15 16:00:00',
        'recibido_por' => 'Pedro Pérez',
        'created_at' => '2026-02-15 08:30:00',
        'updated_at' => '2026-02-15 08:30:00',
    ]);
    $anterior = crearPaqueteHistorial($residente, $casa, [
        'detalles' => 'PROPIO-ANTERIOR',
        'created_at' => '2026-01-15 09:00:00',
        'updated_at' => '2026-01-15 09:00:00',
    ]);
    $ajeno = crearPaqueteHistorial($otroResidente, $otroCasa, ['detalles' => 'AJENO-NUNCA-VISIBLE']);

    $this->actingAs($usuario)
        ->get(route('mis-paquetes', ['estado' => 'Pendiente', 'fecha_desde' => '2026-02-01', 'fecha_hasta' => '2026-02-28']))
        ->assertOk()
        ->assertSeeText($pendiente->detalles)
        ->assertDontSeeText($entregado->detalles)
        ->assertDontSeeText($ajeno->detalles);

    $this->actingAs($usuario)
        ->get(route('mis-paquetes', ['estado' => 'Entregado', 'fecha_desde' => '2026-02-01', 'fecha_hasta' => '2026-02-28']))
        ->assertOk()
        ->assertSeeText($entregado->detalles)
        ->assertSeeText('Recibido por: Pedro Pérez')
        ->assertDontSeeText($ajeno->detalles);

    $this->actingAs($usuario)
        ->get(route('mis-paquetes', ['fecha_desde' => '2026-01-01', 'fecha_hasta' => '2026-01-31']))
        ->assertOk()
        ->assertSeeText($anterior->detalles)
        ->assertDontSeeText($ajeno->detalles);

    $this->actingAs($usuario)
        ->get(route('mis-paquetes', ['fecha_desde' => '2026-02-28', 'fecha_hasta' => '2026-02-01']))
        ->assertSessionHasErrors(['fecha_hasta'])
        ->assertRedirect();
});
