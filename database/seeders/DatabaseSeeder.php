<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
class DatabaseSeeder extends Seeder {
 public function run():void {
  if(!app()->environment('local','testing')) throw new \RuntimeException('Los usuarios de demostración solo pueden crearse en entorno local/testing.');
  $this->call(CgrRolesSeeder::class);
 }
}
