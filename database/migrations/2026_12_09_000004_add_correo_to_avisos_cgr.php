<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('avisos_cgr',function(Blueprint $t){
   $t->foreignId('derivacion_id')->nullable()->constrained('derivaciones')->nullOnDelete();
   $t->string('correo_estado',20)->default('no_aplica');
   $t->unsignedTinyInteger('correo_intentos')->default(0);
   $t->timestamp('correo_proximo_el')->nullable();
   $t->timestamp('correo_enviado_el')->nullable();
   $t->index(['correo_estado','correo_proximo_el']);
  });
 }
 public function down(): void {
  Schema::table('avisos_cgr',function(Blueprint $t){
   $t->dropIndex(['correo_estado','correo_proximo_el']);
   $t->dropConstrainedForeignId('derivacion_id');
   $t->dropColumn(['correo_estado','correo_intentos','correo_proximo_el','correo_enviado_el']);
  });
 }
};
