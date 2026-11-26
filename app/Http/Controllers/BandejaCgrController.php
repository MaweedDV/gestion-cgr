<?php
namespace App\Http\Controllers;
use App\Services\ConsultaRequerimientos;
use Illuminate\Http\Request;
class BandejaCgrController extends Controller {
 public function index(Request $request) {
  $validado=$request->validate(['area'=>'nullable|in:control,juridica,siad','vista'=>'nullable|in:pendientes,mios,todos']);
  $vista=$validado['vista']??'pendientes';
  $area=$validado['area']??null;
  $q=ConsultaRequerimientos::visibles($request->user())->with('responsable');
  if($area) $q->where('area',$area);
  if($vista==='mios') $q->where('responsable_id',$request->user()->id);
  if($vista==='pendientes') $q->whereNotIn('estado',['respondido','finalizado']);
  $items=$q->orderByRaw('CASE WHEN fecha_limite IS NULL THEN 1 ELSE 0 END')
    ->orderBy('fecha_limite')->paginate(20)->withQueryString();
  return view('bandeja.index',compact('items','vista','area'));
 }
}
