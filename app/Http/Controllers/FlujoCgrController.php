<?php
namespace App\Http\Controllers;
use App\Models\Requerimiento;
use App\Services\FlujoCgr;
use App\Services\ConsultaRequerimientos;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class FlujoCgrController extends Controller {
    public function ejecutar(Request $request, Requerimiento $requerimiento){
        abort_unless($request->user()?->activo,403);
        abort_unless(ConsultaRequerimientos::visibles($request->user())->whereKey($requerimiento->id)->exists(),403);
        $v=$request->validate([
            'accion'=>'required|string|max:80',
            'observacion'=>'required|string|max:4000',
            'documento_cgr_id'=>['nullable','integer',Rule::exists('documentos_cgr','id')->where('requerimiento_id',$requerimiento->id)],
            'referencia_externa'=>'nullable|string|max:160',
            'fecha_actuacion'=>'nullable|date|before_or_equal:today',
        ]);
        FlujoCgr::ejecutar($requerimiento,$request->user(),$v['accion'],$v);
        return redirect()->route('requerimientos.show',$requerimiento)->with('ok','Actuación registrada correctamente.');
    }
}
