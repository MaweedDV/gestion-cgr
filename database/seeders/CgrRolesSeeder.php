<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\User;
class CgrRolesSeeder extends Seeder {
 public function run():void {
  if(!app()->environment('local','testing')) throw new \RuntimeException('Seeder reservado para entorno local/testing.');
  // Ejemplo de cuentas de desarrollo. Cambiar credenciales antes de desplegar.
  //$clave=env('CGR_SEED_PASSWORD');
  $clave= "obtcrew69";
  if(!$clave || strlen($clave)<6) throw new \RuntimeException('Defina CGR_SEED_PASSWORD con al menos 6 caracteres en .env');
  $perfiles=[
   ['nombre'=>'Administrador CGR','correo'=>'admin.cgr@example.test','rol'=>'administrador','unidad'=>'Administración'],
   ['nombre'=>'Dirección de Control','correo'=>'control.cgr@example.test','rol'=>'direccion_control','unidad'=>'Dirección de Control'],
   ['nombre'=>'Dirección Jurídica','correo'=>'juridica.cgr@example.test','rol'=>'direccion_juridica','unidad'=>'Dirección Jurídica'],
   ['nombre'=>'Unidad Municipal','correo'=>'unidad.cgr@example.test','rol'=>'unidad','unidad'=>'Unidad Municipal']
  ];
  foreach($perfiles as $p) User::updateOrCreate(['email'=>$p['correo']],['name'=>$p['nombre'],'rol'=>$p['rol'],'unidad'=>$p['unidad'],'activo'=>true,'password'=>bcrypt($clave)]);
 }
}
