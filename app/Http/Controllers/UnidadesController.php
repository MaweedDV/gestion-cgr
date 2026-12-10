<?php

namespace App\Http\Controllers;

use App\Models\Unidad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UnidadesController extends Controller
{
    private function administrador(Request $request): void
    {
        abort_unless($request->user()?->activo && $request->user()?->rol === 'administrador', 403);
    }

    public function index(Request $request)
    {
        $this->administrador($request);
        $filtros = $request->validate(['buscar'=>'nullable|string|max:150', 'estado'=>'nullable|in:activas,inactivas']);
        $buscar = $filtros['buscar'] ?? '';
        $estado = $filtros['estado'] ?? '';
        $unidades = Unidad::withCount('funcionarios')
            ->when($buscar !== '', fn($q) => $q->where(fn($sub) => $sub->where('nombre','like','%'.$buscar.'%')->orWhere('sigla','like','%'.$buscar.'%')))
            ->when($estado !== '', fn($q) => $q->where('activa', $estado === 'activas'))
            ->orderBy('nombre')->paginate(20)->withQueryString();
        return view('unidades.index', compact('unidades','buscar','estado'));
    }

    public function create(Request $request)
    {
        $this->administrador($request);
        return view('unidades.form', ['unidad'=>null]);
    }

    private function datos(Request $request, ?Unidad $unidad = null): array
    {
        if (is_string($request->input('sigla'))) {
            $request->merge(['sigla'=>mb_strtoupper(trim($request->input('sigla')))]);
        }
        $nombre = Rule::unique('unidades','nombre');
        $sigla = Rule::unique('unidades','sigla');
        if ($unidad) { $nombre->ignore($unidad->id); $sigla->ignore($unidad->id); }
        return $request->validate([
            'nombre'=>['required','string','max:150',$nombre],
            'sigla'=>['required','string','max:30',$sigla],
            'correo'=>['nullable','email','max:255'],
        ], [], ['nombre'=>'nombre de la unidad','sigla'=>'sigla','correo'=>'correo institucional']);
    }

    public function store(Request $request)
    {
        $this->administrador($request);
        Unidad::create($this->datos($request));
        return redirect()->route('unidades.index')->with('ok','Unidad municipal registrada.');
    }

    public function edit(Request $request, Unidad $unidad)
    {
        $this->administrador($request);
        return view('unidades.form', compact('unidad'));
    }

    public function update(Request $request, Unidad $unidad)
    {
        $this->administrador($request);
        $datos = $this->datos($request, $unidad);
        DB::transaction(function () use ($unidad, $datos) {
            $unidad->update($datos);
            $unidad->funcionarios()->update(['unidad'=>$unidad->nombre]);
        });
        return redirect()->route('unidades.index')->with('ok','Unidad municipal actualizada.');
    }

    public function estado(Request $request, Unidad $unidad)
    {
        $this->administrador($request);
        $datos = $request->validate(['activa'=>'required|boolean']);
        $unidad->update(['activa'=>$datos['activa']]);
        return back()->with('ok','Estado de la unidad actualizado. No se modificó el acceso de sus funcionarios.');
    }
}
