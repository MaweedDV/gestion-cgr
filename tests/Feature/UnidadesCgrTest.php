<?php

namespace Tests\Feature;

use App\Models\Unidad;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnidadesCgrTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_gestiona_catalogo_y_vincula_funcionario(): void
    {
        $admin = User::factory()->create(['rol'=>'administrador','activo'=>true]);
        $funcionario = User::factory()->create(['rol'=>'unidad','unidad'=>'DAF anterior','activo'=>true]);
        $this->actingAs($admin)->post(route('unidades.store'), ['nombre'=>'Administración y Finanzas','sigla'=>'daf','correo'=>'daf@example.com'])->assertRedirect(route('unidades.index'));
        $unidad = Unidad::where('sigla','DAF')->firstOrFail();
        $this->assertTrue($unidad->activa);
        $this->assertNull($funcionario->fresh()->unidad_id);
        $this->assertSame('DAF anterior',$funcionario->fresh()->unidad);
        $this->get(route('unidades.index'))->assertOk()->assertSee('Administración y Finanzas');
        $this->put(route('usuarios.update',$funcionario), ['name'=>$funcionario->name,'email'=>$funcionario->email,'rol'=>'unidad','unidad_id'=>$unidad->id])->assertRedirect(route('usuarios.index'));
        $this->assertSame($unidad->id,$funcionario->fresh()->unidad_id);
        $this->put(route('unidades.update',$unidad), ['nombre'=>'Dirección de Finanzas','sigla'=>'DAF'])->assertRedirect(route('unidades.index'));
        $this->assertSame('Dirección de Finanzas',$funcionario->fresh()->unidad);
        $this->patch(route('unidades.estado',$unidad), ['activa'=>0])->assertRedirect();
        $this->assertFalse($unidad->fresh()->activa);
        $this->assertTrue($funcionario->fresh()->activo);
    }

    public function test_perfil_no_administrador_no_puede_gestionar_unidades(): void
    {
        $usuario = User::factory()->create(['rol'=>'direccion_control','activo'=>true]);
        $unidad = Unidad::create(['nombre'=>'Control','sigla'=>'CONTROL']);
        $this->actingAs($usuario)->get(route('unidades.index'))->assertForbidden();
        $this->post(route('unidades.store'), ['nombre'=>'Otra','sigla'=>'OTRA'])->assertForbidden();
        $this->put(route('unidades.update',$unidad), ['nombre'=>'Otra','sigla'=>'OTRA'])->assertForbidden();
        $this->patch(route('unidades.estado',$unidad), ['activa'=>0])->assertForbidden();
    }

    public function test_rechaza_duplicados_y_nuevas_asignaciones_a_unidades_inactivas(): void
    {
        $admin = User::factory()->create(['rol'=>'administrador','activo'=>true]);
        $unidad = Unidad::create(['nombre'=>'Control','sigla'=>'CONTROL','activa'=>false]);
        $this->actingAs($admin)->post(route('unidades.store'), ['nombre'=>'Otra','sigla'=>'control'])->assertSessionHasErrors('sigla');
        $this->post(route('usuarios.store'), ['name'=>'Funcionario','email'=>'nuevo@example.com','rol'=>'unidad','unidad_id'=>$unidad->id,'password'=>'PruebaSegura123','password_confirmation'=>'PruebaSegura123'])->assertSessionHasErrors('unidad_id');
        $this->assertDatabaseMissing('users',['email'=>'nuevo@example.com']);
    }
}
