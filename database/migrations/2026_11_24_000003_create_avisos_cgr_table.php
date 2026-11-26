<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('avisos_cgr', function(Blueprint $t) {
   $t->id();
   $t->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
   $t->foreignId('requerimiento_id')->nullable()->constrained('requerimientos')->cascadeOnDelete();
   $t->string('tipo',45);$t->string('titulo',180);$t->text('mensaje');
   $t->string('clave_unica',190)->unique();
   $t->timestamp('leido_el')->nullable();$t->timestamps();
   $t->index(['usuario_id','leido_el','created_at']);
  });
 }
 public function down(): void {Schema::dropIfExists('avisos_cgr');}
};
