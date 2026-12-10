<?php
namespace Tests\Feature;
use App\Models\{Requerimiento,User};
use App\Services\FlujoCgr;
use App\Http\Controllers\DerivacionController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class IngresoAreaCgrTest extends TestCase {
 use RefreshDatabase;
 public function test_ingreso_restringe_area_tipo_y_responsable(): void {
  $j=User::factory()->create(['rol'=>'direccion_juridica','activo'=>true]);
  $c=User::factory()->create(['rol'=>'direccion_control','activo'=>true]);
  $hoy=now()->toDateString();
  $datos=['area'=>'juridica','tipo'=>'oficio','asunto'=>'Prueba','fecha_recepcion'=>$hoy,'fecha_limite'=>now()->addDays(10)->toDateString(),'fecha_limite_interna'=>now()->addDays(5)->toDateString(),'prioridad'=>'normal','responsable_id'=>$j->id];
  $this->actingAs($j)->get(route('requerimientos.create'))->assertOk()->assertDontSee('value="control"',false)->assertDontSee('value="preinforme"',false);
  $this->post(route('requerimientos.store'),array_replace($datos,['area'=>'control','tipo'=>'preinforme']))->assertSessionHasErrors('area');
  $this->post(route('requerimientos.store'),array_replace($datos,['tipo'=>'preinforme']))->assertSessionHasErrors('tipo');
  $this->post(route('requerimientos.store'),array_replace($datos,['responsable_id'=>$c->id]))->assertSessionHasErrors('responsable_id');
  $this->post(route('requerimientos.store'),array_replace($datos,['fecha_limite_interna'=>now()->addDays(11)->toDateString()]))->assertSessionHasErrors('fecha_limite_interna');
  $this->post(route('requerimientos.store'),$datos)->assertRedirect();
  $r=Requerimiento::firstOrFail();
  $r->update(['etapa_flujo'=>'analisis','estado'=>'analisis']);
  $this->assertArrayNotHasKey('definir_plazo',FlujoCgr::acciones($r,$j));
  $this->assertTrue(DerivacionController::puedeDerivar($r,$j));
  $r->update(['etapa_flujo'=>'plazo_definido']);
  $this->assertTrue(DerivacionController::puedeDerivar($r,$j));
 }
}
