<?php
namespace App\Http\Controllers;

use App\Models\Requerimiento;
use App\Services\ConsultaRequerimientos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $q = ConsultaRequerimientos::visibles($request->user());

        $base = clone $q;
        $stats = [
            'total' => (clone $base)->count(),
            'pendientes' => (clone $base)->whereNotIn('estado',['respondido','finalizado'])->count(),
            'vencidos' => (clone $base)->whereDate('fecha_limite','<',now()->toDateString())->whereNotIn('estado',['respondido','finalizado'])->count(),
            'respondidos' => (clone $base)->where('estado','respondido')->count(),
            'finalizados' => (clone $base)->where('estado','finalizado')->count(),
        ];

        $porArea = (clone $q)
            ->select('area', DB::raw('count(*) as total'))
            ->groupBy('area')
            ->pluck('total','area');

        $porEstado = (clone $q)
            ->select('estado', DB::raw('count(*) as total'))
            ->groupBy('estado')
            ->orderBy('estado')
            ->pluck('total','estado');

        $proximosVencer = (clone $q)
            ->with('responsable')
            ->whereNotNull('fecha_limite')
            ->whereNotIn('estado',['respondido','finalizado'])
            ->orderBy('fecha_limite')
            ->limit(6)
            ->get();

        $recientes = (clone $q)
            ->with('responsable')
            ->latest()
            ->limit(8)
            ->get();

        return view('dashboard.index', compact('stats','porArea','porEstado','proximosVencer','recientes'));
    }
}
