<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('respuestas_derivaciones',function(Blueprint $t){
   $t->id(); $t->foreignId('derivacion_id')->constrained('derivaciones')->restrictOnDelete();
   $t->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
   $t->text('mensaje'); $t->string('estado',30)->default('respondida');
   $t->foreignId('revisado_por')->nullable()->constrained('users')->restrictOnDelete();
   $t->timestamp('revisada_el')->nullable(); $t->text('observaciones')->nullable(); $t->timestamps();
  });
  Schema::table('documentos_cgr',function(Blueprint $t){$t->foreignId('respuesta_derivacion_id')->nullable()->constrained('respuestas_derivaciones')->restrictOnDelete();});
  Schema::table('derivaciones',function(Blueprint $t){$t->timestamp('ultimo_recordatorio_el')->nullable();$t->text('motivo_anulacion')->nullable();});
 }
 public function down(): void {
  Schema::table('derivaciones',fn(Blueprint $t)=>$t->dropColumn(['ultimo_recordatorio_el','motivo_anulacion']));
  Schema::table('documentos_cgr',fn(Blueprint $t)=>$t->dropConstrainedForeignId('respuesta_derivacion_id'));
  Schema::dropIfExists('respuestas_derivaciones');
 }
};
