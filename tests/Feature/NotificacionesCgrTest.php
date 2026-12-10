<?php
namespace Tests\Feature;
use App\Models\{AvisoCgr,Unidad,User,Requerimiento};
use App\Services\AvisosCgr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class NotificacionesCgrTest extends TestCase {
 use RefreshDatabase;
 public function test_alertas_sin_duplicados_y_procesamiento(): void {
  config(['mail.default'=>'array']);
  $control=User::factory()->create(['rol'=>'direccion_control','activo'=>true]);
  $unidad=Unidad::create(['nombre'=>'Finanzas','sigla'=>'DAF','activa'=>true]);
  $u=User::factory()->create(['rol'=>'unidad','activo'=>true,'unidad_id'=>$unidad->id]);
  $h=now('America/Santiago')->toDateString();
  $r=Requerimiento::create(['folio'=>'CGR-NOT','area'=>'control','tipo'=>'preinforme','asunto'=>'Prueba','fecha_recepcion'=>$h,'fecha_limite'=>$h,'fecha_limite_interna'=>$h,'creado_por'=>$control->id,'estado'=>'seguimiento','etapa_flujo'=>'seguimiento']);
  $d=$r->derivaciones()->create(['unidad_id'=>$unidad->id,'enviado_por'=>$control->id,'direccion_origen'=>$control->rol,'instrucciones'=>'Prueba','fecha_limite'=>$h,'estado'=>'recibida']);
  $this->artisan('cgr:avisos-derivaciones')->assertSuccessful();
  $this->artisan('cgr:avisos-derivaciones')->assertSuccessful();
  $this->assertDatabaseCount('avisos_cgr',3);
  $this->assertDatabaseHas('avisos_cgr',['usuario_id'=>$u->id,'derivacion_id'=>$d->id,'correo_estado'=>'pendiente']);
  $this->artisan('cgr:enviar-correos')->assertSuccessful();
  $this->assertDatabaseHas('avisos_cgr',['usuario_id'=>$u->id,'derivacion_id'=>$d->id,'correo_estado'=>'simulado','correo_intentos'=>1]);
  $this->artisan('cgr:enviar-correos')->assertSuccessful();
  $this->assertSame(1,(int)AvisoCgr::where('usuario_id',$u->id)->firstOrFail()->correo_intentos);
  AvisosCgr::crear($control->id,$r,'recepcion_derivacion','Recepción','Recibida','prueba-recepcion',$d->id);
  $this->assertDatabaseHas('avisos_cgr',['clave_unica'=>'prueba-recepcion','correo_estado'=>'no_aplica']);
 }
}
