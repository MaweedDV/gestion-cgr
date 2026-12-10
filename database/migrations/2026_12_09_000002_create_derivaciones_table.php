<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('derivaciones', function(Blueprint $t){
   $t->id(); $t->foreignId('requerimiento_id')->constrained('requerimientos')->restrictOnDelete();
   $t->foreignId('unidad_id')->constrained('unidades')->restrictOnDelete();
   $t->foreignId('enviado_por')->constrained('users')->restrictOnDelete();
   $t->string('direccion_origen',50); $t->text('instrucciones'); $t->date('fecha_limite');
   $t->string('estado',30)->default('enviada'); $t->timestamp('recibida_el')->nullable();
   $t->foreignId('recibida_por')->nullable()->constrained('users')->restrictOnDelete();
   $t->timestamps(); $t->unique(['requerimiento_id','unidad_id']); $t->index(['unidad_id','estado','fecha_limite']);
  });
 }
 public function down(): void { Schema::dropIfExists('derivaciones'); }
};
