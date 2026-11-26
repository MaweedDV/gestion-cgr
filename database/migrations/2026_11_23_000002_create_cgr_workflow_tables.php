<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('requerimientos', function(Blueprint $t) {
            $t->string('etapa_flujo',60)->default('recepcion')->index();
            $t->string('referencia_envio_externo',160)->nullable();
            $t->date('enviado_externamente_el')->nullable();
        });
        Schema::create('movimientos_flujo',function(Blueprint $t){
            $t->id();
            $t->foreignId('requerimiento_id')->constrained()->cascadeOnDelete();
            $t->foreignId('usuario_id')->constrained('users');
            $t->string('accion',80);
            $t->string('etapa_origen',60);
            $t->string('etapa_destino',60);
            $t->text('observacion');
            $t->string('referencia_externa',160)->nullable();
            $t->date('fecha_actuacion')->nullable();
            $t->foreignId('documento_cgr_id')->nullable()->constrained('documentos_cgr')->nullOnDelete();
            $t->timestamps();
            $t->index(['requerimiento_id','created_at']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('movimientos_flujo');
        Schema::table('requerimientos',fn(Blueprint $t)=>$t->dropColumn(['etapa_flujo','referencia_envio_externo','enviado_externamente_el']));
    }
};
