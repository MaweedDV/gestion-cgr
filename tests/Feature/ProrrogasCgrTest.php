<?php
namespace Tests\Feature;
use App\Models\{Unidad,User,Requerimiento};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class ProrrogasCgrTest extends TestCase {
 use RefreshDatabase;
 public function test_prorrogas_separadas_y_permisos(): void {
  Storage::fake('local');
  $c=User::factory()->create(['rol'=>'direccion_control','activo'=>true]);
  $j=User::factory()->create(['rol'=>'direccion_juridica','activo'=>true]);
  $a=Unidad::create(['nombre'=>'Finanzas','sigla'=>'DAF','activa'=>true]);
  $b=Unidad::create(['nombre'=>'Obras','sigla'=>'DOM','activa'=>true]);
  $u=User::factory()->create(['rol'=>'unidad','activo'=>true,'unidad_id'=>$a->id]);
  $otro=User::factory()->create(['rol'=>'unidad','activo'=>true,'unidad_id'=>$b->id]);
  $fecha=fn($n)=>now('America/Santiago')->addDays($n)->toDateString();
  $r=Requerimiento::create(['folio'=>'CGR-PR','area'=>'control','tipo'=>'preinforme','asunto'=>'Prueba','fecha_recepcion'=>$fecha(0),'fecha_limite'=>$fecha(10),'fecha_limite_interna'=>$fecha(7),'creado_por'=>$c->id,'estado'=>'seguimiento','etapa_flujo'=>'seguimiento']);
  $d=$r->derivaciones()->create(['unidad_id'=>$a->id,'enviado_por'=>$c->id,'direccion_origen'=>$c->rol,'instrucciones'=>'Antecedentes','fecha_limite'=>$fecha(2),'estado'=>'recibida']);
  $datos=['nueva_fecha_solicitada'=>$fecha(4),'motivo'=>'Más tiempo'];
  $this->actingAs($otro)->post(route('derivaciones.prorrogas',$d),$datos)->assertForbidden();
  $this->actingAs($u)->post(route('derivaciones.prorrogas',$d),$datos)->assertRedirect();
  $p=$r->prorrogas()->firstOrFail();
  $this->assertSame($fecha(2),$d->fresh()->fecha_limite->toDateString());
  $res=['estado'=>'aprobada','nueva_fecha_aprobada'=>$fecha(4),'observaciones'=>'Conforme'];
  $this->actingAs($j)->post(route('prorrogas.resolver',$p),$res)->assertForbidden();
  $this->actingAs($c)->post(route('prorrogas.resolver',$p),$res)->assertRedirect();
  $this->assertSame($fecha(4),$d->fresh()->fecha_limite->toDateString());
  $this->assertSame($fecha(10),$r->fresh()->fecha_limite->toDateString());
  $this->assertSame($fecha(7),$r->fresh()->fecha_limite_interna->toDateString());
  $this->assertSame($fecha(2),$p->fresh()->fecha_anterior->toDateString());
  $this->post(route('requerimientos.prorrogas',$r),['nueva_fecha_solicitada'=>$fecha(15),'motivo'=>'Ampliación oficial'])->assertRedirect();
  $of=$r->prorrogas()->whereNull('derivacion_id')->firstOrFail();
  $res['nueva_fecha_aprobada']=$fecha(15);
  $this->post(route('prorrogas.resolver',$of),$res)->assertSessionHasErrors('resolucion');
  $this->assertSame($fecha(10),$r->fresh()->fecha_limite->toDateString());
  $this->post(route('prorrogas.resolver',$of),$res+['referencia_oficial'=>'Oficio prueba','resolucion'=>UploadedFile::fake()->create('resolucion.pdf',10,'application/pdf')])->assertRedirect();
  $this->assertSame($fecha(15),$r->fresh()->fecha_limite->toDateString());
  $this->actingAs($u)->get(route('prorrogas.descargar',[$of,'resolucion']))->assertForbidden();
  $this->assertDatabaseHas('avisos_cgr',['usuario_id'=>$u->id,'tipo'=>'prorroga_resolucion','correo_estado'=>'pendiente']);
 }
}
