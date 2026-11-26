<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
class LoginController extends Controller {
    public function show() { return view('auth.login'); }
    public function login(Request $request) {
        $data=$request->validate(['email'=>['required','email'],'password'=>['required','string']]);
        if(!Auth::attempt(['email'=>$data['email'],'password'=>$data['password'],'activo'=>true],false)) {
            throw ValidationException::withMessages(['email'=>'Correo, contraseña o estado de cuenta no válidos.']);
        }
        $request->session()->regenerate();
        return redirect()->intended(route('dashboard'));
    }
    public function logout(Request $request) {
        Auth::logout();$request->session()->invalidate();$request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
