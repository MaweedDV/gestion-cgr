<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('prorrogas',function(Blueprint $t){
   $t->foreignId('derivacion_id')->nullable()->constrained('derivaciones')->restrictOnDelete();
   $t->date('fecha_anterior')->nullable();
   $t->foreignId('resuelto_por')->nullable()->constrained('users')->restrictOnDelete();
   $t->dateTime('resuelto_el')->nullable();
   $t->text('observaciones_resolucion')->nullable();
   $t->string('referencia_oficial')->nullable();
   $t->string('ruta_respaldo')->nullable(); $t->string('nombre_respaldo')->nullable();
   $t->string('ruta_resolucion')->nullable(); $t->string('nombre_resolucion')->nullable();
  });
 }
 public function down(): void {
  Schema::table('prorrogas',function(Blueprint $t){
   $t->dropConstrainedForeignId('derivacion_id'); $t->dropConstrainedForeignId('resuelto_por');
   $t->dropColumn(['fecha_anterior','resuelto_el','observaciones_resolucion','referencia_oficial','ruta_respaldo','nombre_respaldo','ruta_resolucion','nombre_resolucion']);
  });
 }
};
