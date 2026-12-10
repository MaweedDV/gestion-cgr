<?php
namespace Tests\Feature;
use App\Models\{Unidad,User,Requerimiento};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class RespuestasDerivacionesCgrTest extends TestCase {
 use RefreshDatabase;
 public function test_respuestas_versionadas_y_permisos(): void {
  Storage::fake('local');
  $control=User::factory()->create(['rol'=>'direccion_control','activo'=>true]);
  $jur=User::factory()->create(['rol'=>'direccion_juridica','activo'=>true]);
  $a=Unidad::create(['nombre'=>'Finanzas','sigla'=>'DAF','activa'=>true]);
  $b=Unidad::create(['nombre'=>'Obras','sigla'=>'DOM','activa'=>true]);
  $ua=User::factory()->create(['rol'=>'unidad','activo'=>true,'unidad_id'=>$a->id]);
  $ub=User::factory()->create(['rol'=>'unidad','activo'=>true,'unidad_id'=>$b->id]);
  $h=now('America/Santiago')->toDateString();
  $r=Requerimiento::create(['folio'=>'CGR-RESP','area'=>'control','tipo'=>'preinforme','asunto'=>'Prueba','fecha_recepcion'=>$h,'fecha_limite'=>$h,'fecha_limite_interna'=>$h,'creado_por'=>$control->id,'estado'=>'seguimiento','etapa_flujo'=>'seguimiento']);
  $d=$r->derivaciones()->create(['unidad_id'=>$a->id,'enviado_por'=>$control->id,'direccion_origen'=>$control->rol,'instrucciones'=>'Remitir antecedentes','fecha_limite'=>$h,'estado'=>'recibida']);
  $this->actingAs($ub)->get(route('derivaciones.show',$d))->assertForbidden();
  $this->actingAs($control)->post(route('derivaciones.recordar',$r))->assertRedirect();
  $this->assertDatabaseCount('avisos_cgr',1);
  $this->post(route('derivaciones.recordar',$r))->assertRedirect();
  $this->assertDatabaseCount('avisos_cgr',1);
  $this->actingAs($ua)->post(route('derivaciones.responder',$d),['mensaje'=>'Primera respuesta','archivos'=>[UploadedFile::fake()->create('respaldo.pdf',10,'application/pdf')]])->assertRedirect();
  $this->assertSame('respondida',$d->fresh()->estado);
  $resp=$d->respuestas()->firstOrFail();$doc=$resp->documentos()->firstOrFail();
  Storage::disk('local')->assertExists($doc->ruta_privada);
  $this->actingAs($ub)->get(route('documentos.descargar',$doc))->assertForbidden();
  $this->actingAs($jur)->post(route('derivaciones.revisar',$d),['respuesta_id'=>$resp->id,'decision'=>'aceptada','observaciones'=>'No autorizado'])->assertForbidden();
  $this->actingAs($control)->post(route('derivaciones.revisar',$d),['respuesta_id'=>$resp->id,'decision'=>'observada','observaciones'=>'Falta detalle'])->assertRedirect();
  $this->assertSame('observada',$d->fresh()->estado);
  $this->actingAs($ua)->post(route('derivaciones.responder',$d),['mensaje'=>'Respuesta corregida','archivos'=>[UploadedFile::fake()->create('correccion.pdf',10,'application/pdf')]])->assertRedirect();
  $this->assertDatabaseCount('respuestas_derivaciones',2);
  $this->actingAs($control)->post(route('derivaciones.revisar',$d),['respuesta_id'=>$d->respuestas()->firstOrFail()->id,'decision'=>'aceptada','observaciones'=>'Conforme'])->assertRedirect();
  $this->assertSame('aceptada',$d->fresh()->estado);
  Storage::disk('local')->assertExists($doc->ruta_privada);
 }
}
