<?php

namespace App\Http\Controllers;

use App\Models\Casa;
use App\Models\PaqueteAuditoria;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CasaController extends Controller
{
    public function index(): View
    {
        return view('casas', ['casas' => Casa::query()->with('residentes')->orderBy('codigo')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'codigo' => ['required', 'string', 'regex:/^[A-F][1-9][0-9]*$/', Rule::unique('casas', 'codigo')],
        ], [], ['codigo' => 'código de casa']);
        Casa::query()->create([...$data, 'activo' => true]);

        return back()->with('success', 'Casa creada correctamente.');
    }

    public function update(Request $request, Casa $casa): RedirectResponse
    {
        $data = $request->validate([
            'codigo' => ['required', 'string', 'regex:/^[A-F][1-9][0-9]*$/', Rule::unique('casas', 'codigo')->ignore($casa)],
        ], [], ['codigo' => 'código de casa']);

        DB::transaction(function () use ($casa, $data, $request): void {
            $codigoAnterior = $casa->codigo;
            $casa->update($data);

            if ($codigoAnterior !== $casa->codigo) {
                foreach ($casa->paquetes()->pluck('id') as $paqueteId) {
                    PaqueteAuditoria::query()->create([
                        'paquete_id' => $paqueteId,
                        'user_id' => $request->user()->id,
                        'accion' => 'modificado',
                        'campo' => 'casa',
                        'valor_anterior' => $codigoAnterior,
                        'valor_nuevo' => $casa->codigo,
                        'created_at' => now(),
                    ]);
                }
            }
        });

        return back()->with('success', 'Casa actualizada correctamente.');
    }

    public function toggle(Casa $casa): RedirectResponse
    {
        $casa->update(['activo' => ! $casa->activo]);

        return back()->with('success', 'Estado de la casa actualizado.');
    }
}
