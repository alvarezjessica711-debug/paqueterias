<?php

namespace App\Http\Controllers;

use App\Models\Paquete;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ResidentePaqueteController extends Controller
{
    public function dashboard(Request $request): View
    {
        $residenteId = $request->user()->residente_id;
        abort_if($residenteId === null, 403);

        $residente = $request->user()->residente;

        $inicioMes = now()->startOfMonth();
        $paquetesMes = Paquete::query()
            ->with(['casa', 'residente'])
            ->where('residente_id', $residenteId)
            ->where('created_at', '>=', $inicioMes)
            ->latest()
            ->get();

        return view('dashboard-residente', [
            'paquetes' => $paquetesMes->take(5),
            'residenteNombre' => $residente->nombre,
            'pendientes' => $paquetesMes->where('estado', 'Pendiente')->count(),
            'entregados' => $paquetesMes->where('estado', 'Entregado')->count(),
            'totalMes' => $paquetesMes->count(),
        ]);
    }

    public function index(Request $request): View
    {
        $residenteId = $request->user()->residente_id;
        abort_if($residenteId === null, 403);

        $filtros = $request->validate([
            'estado' => ['nullable', 'in:Todos,Pendiente,Entregado'],
            'fecha_desde' => ['nullable', 'date'],
            'fecha_hasta' => ['nullable', 'date', 'after_or_equal:fecha_desde'],
        ], [
            'fecha_hasta.after_or_equal' => 'La fecha desde no puede ser posterior a la fecha hasta.',
        ]);

        $paquetes = $this->paquetesDelResidente($residenteId, $filtros)
            ->paginate(15)
            ->withQueryString();

        return view('mis-paquetes', compact('paquetes', 'filtros'));
    }

    private function paquetesDelResidente(int $residenteId, array $filtros)
    {
        $query = Paquete::query()
            ->with(['casa', 'residente', 'autorizacionActiva'])
            ->where('residente_id', $residenteId);

        if (($filtros['estado'] ?? 'Todos') !== 'Todos') {
            $query->where('estado', $filtros['estado']);
        }

        if (! empty($filtros['fecha_desde'])) {
            $query->whereDate('created_at', '>=', $filtros['fecha_desde']);
        }

        if (! empty($filtros['fecha_hasta'])) {
            $query->whereDate('created_at', '<=', $filtros['fecha_hasta']);
        }

        return $query->latest();
    }
}
