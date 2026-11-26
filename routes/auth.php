<?php
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;
Route::middleware('guest')->group(function(){
 Route::get('ingresar',[LoginController::class,'show'])->name('login');
 Route::post('ingresar',[LoginController::class,'login'])->middleware('throttle:5,1')->name('login.intentar');
});
Route::post('salir',[LoginController::class,'logout'])->middleware('auth')->name('logout');
