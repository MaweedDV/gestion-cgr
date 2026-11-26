<?php
namespace App\Http\Controllers;

use App\Services\ConsultaRequerimientos;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportesController extends Controller
{
    public function index(Request $request)
    {
        $filtros=$request->validate([
            'area'=>['nullable',Rule::in(['control','juridica','siad'])],
            'estado'=>['nullable',Rule::in(['recibido','analisis','derivado','en_respuesta','revision','complemento','firma','respondido','seguimiento','finalizado'])],
            'desde'=>'nullable|date', 'hasta'=>'nullable|date|after_or_equal:desde',
        ]);
        $consulta=ConsultaRequerimientos::visibles($request->user())->with('responsable');
        if(!empty($filtros['area'])) $consulta->where('area',$filtros['area']);
        if(!empty($filtros['estado'])) $consulta->where('estado',$filtros['estado']);
        if(!empty($filtros['desde'])) $consulta->whereDate('fecha_recepcion','>=',$filtros['desde']);
        if(!empty($filtros['hasta'])) $consulta->whereDate('fecha_recepcion','<=',$filtros['hasta']);
        $total=(clone $consulta)->count();
        $items=$consulta->latest()->paginate(20)->withQueryString();
        return view('reportes.index',compact('items','total'));
    }

    public function csv(Request $request)
    {
        $filtros=$request->validate([
            'area'=>['nullable',Rule::in(['control','juridica','siad'])],
            'estado'=>['nullable',Rule::in(['recibido','analisis','derivado','en_respuesta','revision','complemento','firma','respondido','seguimiento','finalizado'])],
            'desde'=>'nullable|date', 'hasta'=>'nullable|date|after_or_equal:desde',
        ]);
        $consulta=ConsultaRequerimientos::visibles($request->user())->with('responsable');
        if(!empty($filtros['area'])) $consulta->where('area',$filtros['area']);
        if(!empty($filtros['estado'])) $consulta->where('estado',$filtros['estado']);
        if(!empty($filtros['desde'])) $consulta->whereDate('fecha_recepcion','>=',$filtros['desde']);
        if(!empty($filtros['hasta'])) $consulta->whereDate('fecha_recepcion','<=',$filtros['hasta']);
        return response()->streamDownload(function() use($consulta) {
            $salida=fopen('php://output','w');
            fwrite($salida,"\xEF\xBB\xBF");
            fputcsv($salida,['Folio','Número oficio','Área','Tipo','Asunto','Prioridad','Estado','Responsable','Unidad','Fecha recepción','Plazo CGR','Plazo interno','Fecha respuesta'], ';');
            foreach($consulta->orderBy('id')->lazy(250) as $r) {
                $seguro=static function($valor): string {
                    $valor=(string)($valor ?? '');
                    // Evita la ejecución de fórmulas al abrir el CSV en una hoja de cálculo.
                    if(preg_match('/^[\x00-\x20]*[=+@-]/u',$valor)) return "'".$valor;
                    return $valor;
                };
                fputcsv($salida,array_map($seguro, [
                    $r->folio,$r->numero_oficio,$r->area,$r->tipo,$r->asunto,$r->prioridad,$r->estado,
                    $r->responsable?->name,$r->unidad_responsable,$r->fecha_recepcion?->format('d/m/Y'),
                    $r->fecha_limite?->format('d/m/Y'),$r->fecha_limite_interna?->format('d/m/Y'),$r->fecha_respuesta?->format('d/m/Y')
                ]), ';');
            }
            fclose($salida);
        }, 'reporte-cgr-'.now()->format('Ymd-His').'.csv', ['Content-Type'=>'text/csv; charset=UTF-8']);
    }
}
