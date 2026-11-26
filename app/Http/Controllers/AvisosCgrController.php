<?php
namespace App\Http\Controllers;
use App\Models\AvisoCgr;
use Illuminate\Http\Request;
class AvisosCgrController extends Controller {
 public function index(Request $request) {
  $filtro=$request->validate(['estado'=>'nullable|in:todos,pendientes,leidos']);
  $estado=$filtro['estado']??'pendientes';
  $q=AvisoCgr::where('usuario_id',$request->user()->id)->with('requerimiento')->latest();
  if($estado==='pendientes') $q->whereNull('leido_el');
  if($estado==='leidos') $q->whereNotNull('leido_el');
  $avisos=$q->paginate(20)->withQueryString();
  return view('avisos.index',compact('avisos','estado'));
 }
 public function marcarLeido(Request $request,AvisoCgr $aviso) {
  abort_unless($aviso->usuario_id===$request->user()->id,403);
  if(!$aviso->leido_el) $aviso->update(['leido_el'=>now()]);
  return back()->with('ok','Aviso marcado como leído.');
 }
}
