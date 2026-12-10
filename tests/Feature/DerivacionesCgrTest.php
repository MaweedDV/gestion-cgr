<?php
namespace Tests\Feature;
use App\Models\{Derivacion,Requerimiento,Unidad,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class DerivacionesCgrTest extends TestCase {
 use RefreshDatabase;
 public function test_derivaciones_multiples_y_recepcion_restringida(): void {
  $control=User::factory()->create(['rol'=>'direccion_control','activo'=>true]);
  $jur=User::factory()->create(['rol'=>'direccion_juridica','activo'=>true]);
  $a=Unidad::create(['nombre'=>'Finanzas','sigla'=>'DAF','activa'=>true]);
  $b=Unidad::create(['nombre'=>'Obras','sigla'=>'DOM','activa'=>true]);
  $ua=User::factory()->create(['rol'=>'unidad','activo'=>true,'unidad_id'=>$a->id]);
  $ub=User::factory()->create(['rol'=>'unidad','activo'=>true,'unidad_id'=>$b->id]);
  $hoy=now('America/Santiago')->startOfDay();
  $r=Requerimiento::create(['folio'=>'CGR-PRUEBA','area'=>'control','tipo'=>'preinforme','asunto'=>'Prueba','fecha_recepcion'=>$hoy->toDateString(),'fecha_limite'=>$hoy->copy()->addDays(10)->toDateString(),'fecha_limite_interna'=>$hoy->copy()->addDays(8)->toDateString(),'creado_por'=>$control->id,'estado'=>'seguimiento','etapa_flujo'=>'seguimiento']);
  $datos=['destinos'=>[['unidad_id'=>$a->id,'fecha_limite'=>$hoy->copy()->addDays(3)->toDateString(),'instrucciones'=>'Antecedentes financieros'],['unidad_id'=>$b->id,'fecha_limite'=>$hoy->copy()->addDays(5)->toDateString(),'instrucciones'=>'Antecedentes técnicos']]];
  $this->actingAs($jur)->post(route('derivaciones.store',$r),$datos)->assertForbidden();
  $invalido=$datos; $invalido['destinos'][1]['fecha_limite']=$hoy->copy()->addDays(9)->toDateString();
  $this->actingAs($control)->post(route('derivaciones.store',$r),$invalido)->assertSessionHasErrors('destinos.1.fecha_limite');
  $this->assertDatabaseCount('derivaciones',0);
  $this->post(route('derivaciones.store',$r),$datos)->assertRedirect(route('requerimientos.show',$r));
  $this->assertDatabaseCount('derivaciones',2);
  $this->assertDatabaseCount('avisos_cgr',2);
  $this->post(route('derivaciones.store',$r),$datos)->assertSessionHasErrors('destinos.0.unidad_id');
  $d=Derivacion::where('unidad_id',$a->id)->firstOrFail();
  $this->actingAs($ub)->patch(route('derivaciones.recibir',$d))->assertForbidden();
  $this->get(route('derivaciones.index'))->assertOk()->assertSee('Antecedentes técnicos')->assertDontSee('Antecedentes financieros');
  $this->actingAs($ua)->patch(route('derivaciones.recibir',$d))->assertRedirect();
  $this->assertSame('recibida',$d->fresh()->estado);
  $this->assertNotNull($d->fresh()->recibida_el);
  $this->assertDatabaseCount('avisos_cgr',3);
 }
}
