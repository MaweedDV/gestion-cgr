<?php
use App\Http\Controllers\{DashboardController, RequerimientoController, FlujoCgrController, PlazosController, ReportesController, UsuariosController, AvisosCgrController, BandejaCgrController};
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function(){
    Route::middleware([\App\Http\Middleware\VerificarUsuarioActivo::class])->group(function() {
    Route::get('/', [DashboardController::class,'index'])->name('dashboard');
    Route::get('bandeja',[BandejaCgrController::class,'index'])->name('bandeja.index');
    Route::get('avisos',[AvisosCgrController::class,'index'])->name('avisos.index');
    Route::patch('avisos/{aviso}/leido',[AvisosCgrController::class,'marcarLeido'])->name('avisos.leido');
    Route::get('plazos',[PlazosController::class,'index'])->name('plazos.index');
    Route::get('reportes',[ReportesController::class,'index'])->name('reportes.index');
    Route::get('reportes/csv',[ReportesController::class,'csv'])->name('reportes.csv');
    Route::get('usuarios',[UsuariosController::class,'index'])->name('usuarios.index');
    Route::get('usuarios/crear',[UsuariosController::class,'create'])->name('usuarios.create');
    Route::post('usuarios',[UsuariosController::class,'store'])->name('usuarios.store');
    Route::get('usuarios/{usuario}/editar',[UsuariosController::class,'edit'])->name('usuarios.edit');
    Route::put('usuarios/{usuario}',[UsuariosController::class,'update'])->name('usuarios.update');
    Route::patch('usuarios/{usuario}/estado',[UsuariosController::class,'estado'])->name('usuarios.estado');
    Route::resource('requerimientos', RequerimientoController::class)->only(['index','create','store','show']);
    Route::post('requerimientos/{requerimiento}/asignar',[RequerimientoController::class,'asignar'])->name('requerimientos.asignar');
    Route::post('requerimientos/{requerimiento}/documentos',[RequerimientoController::class,'subirDocumento'])->name('requerimientos.documentos');
    Route::get('documentos/{documento}/descargar',[RequerimientoController::class,'descargar'])->name('documentos.descargar');
    Route::post('requerimientos/{requerimiento}/prorrogas',[RequerimientoController::class,'solicitarProrroga'])->name('requerimientos.prorrogas');
    Route::post('prorrogas/{prorroga}/resolver',[RequerimientoController::class,'resolverProrroga'])->name('prorrogas.resolver');
    Route::post('requerimientos/{requerimiento}/flujo',[FlujoCgrController::class,'ejecutar'])->name('requerimientos.flujo');
    });
});
require __DIR__.'/auth.php';
