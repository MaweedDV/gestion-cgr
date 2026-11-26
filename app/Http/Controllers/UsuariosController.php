<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UsuariosController extends Controller
{
    private function administrador(Request $request): void
    {
        abort_unless($request->user()?->activo && $request->user()?->rol === 'administrador',403);
    }
    public function index(Request $request)
    {
        $this->administrador($request);
        $usuarios=User::orderBy('name')->paginate(20);
        return view('usuarios.index',compact('usuarios'));
    }
    public function create(Request $request)
    {
        $this->administrador($request);
        return view('usuarios.form',['usuario'=>null]);
    }
    public function store(Request $request)
    {
        $this->administrador($request);
        $datos=$request->validate([
            'name'=>'required|string|max:255',
            'email'=>'required|email|max:255|unique:users,email',
            'rol'=>['required', Rule::in(['administrador','direccion_control','direccion_juridica','unidad'])],
            'unidad'=>'nullable|string|max:150',
            'password'=>['required','confirmed',Password::min(12)->letters()->mixedCase()->numbers()],
        ]);
        $datos['password']=Hash::make($datos['password']);
        $datos['activo']=true;
        User::create($datos);
        return redirect()->route('usuarios.index')->with('ok','Usuario creado correctamente.');
    }
    public function edit(Request $request, User $usuario)
    {
        $this->administrador($request);
        return view('usuarios.form',compact('usuario'));
    }
    public function update(Request $request, User $usuario)
    {
        $this->administrador($request);
        $datos=$request->validate([
            'name'=>'required|string|max:255',
            'email'=>['required','email','max:255',Rule::unique('users','email')->ignore($usuario->id)],
            'rol'=>['required',Rule::in(['administrador','direccion_control','direccion_juridica','unidad'])],
            'unidad'=>'nullable|string|max:150',
            'password'=>['nullable','confirmed',Password::min(12)->letters()->mixedCase()->numbers()],
        ]);
        if($usuario->id === $request->user()->id && $datos['rol']!=='administrador') {
            return back()->withErrors(['rol'=>'No puede quitarse el permiso de administrador desde su propia cuenta.'])->withInput();
        }
        if(empty($datos['password'])) unset($datos['password']);
        else $datos['password']=Hash::make($datos['password']);
        $usuario->update($datos);
        return redirect()->route('usuarios.index')->with('ok','Datos del usuario actualizados.');
    }
    public function estado(Request $request, User $usuario)
    {
        $this->administrador($request);
        abort_if($usuario->id === $request->user()->id,422,'No puede desactivar su propia cuenta.');
        $usuario->update(['activo'=>!$usuario->activo]);
        return back()->with('ok','Estado de acceso actualizado.');
    }
}
