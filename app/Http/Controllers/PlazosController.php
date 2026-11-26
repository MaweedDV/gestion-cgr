<?php
namespace App\Http\Controllers;

use App\Services\ConsultaRequerimientos;
use Illuminate\Http\Request;

class PlazosController extends Controller
{
    public function index(Request $request)
    {
        $filtro = $request->validate(['situacion'=>'nullable|in:vencidos,hoy,proximos,todos']);
        $situacion = $filtro['situacion'] ?? 'todos';
        $hoy = now()->toDateString();
        $enSieteDias = now()->addDays(7)->toDateString();
        $base = ConsultaRequerimientos::visibles($request->user())
            ->whereNotIn('estado',['respondido','finalizado'])
            ->whereNotNull('fecha_limite');
        $conteos = [
            'vencidos'=>(clone $base)->whereDate('fecha_limite','<',$hoy)->count(),
            'hoy'=>(clone $base)->whereDate('fecha_limite',$hoy)->count(),
            'proximos'=>(clone $base)->whereDate('fecha_limite','>',$hoy)->whereDate('fecha_limite','<=',$enSieteDias)->count(),
        ];
        $consulta = clone $base;
        if ($situacion === 'vencidos') $consulta->whereDate('fecha_limite','<',$hoy);
        if ($situacion === 'hoy') $consulta->whereDate('fecha_limite',$hoy);
        if ($situacion === 'proximos') $consulta->whereDate('fecha_limite','>',$hoy)->whereDate('fecha_limite','<=',$enSieteDias);
        $items = $consulta->with('responsable')->orderBy('fecha_limite')->paginate(20)->withQueryString();
        return view('plazos.index',compact('items','conteos','situacion'));
    }
}
