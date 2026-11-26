<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('rol', 50)->default('unidad')->index();
            $table->string('unidad', 150)->nullable();
            $table->boolean('activo')->default(true);
        });

        Schema::create('requerimientos', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 40)->unique();
            $table->string('numero_oficio', 100)->nullable()->index();
            $table->enum('area', ['control', 'juridica', 'siad']);
            $table->enum('tipo', ['preinforme', 'informe_final', 'oficio_conocimiento', 'oficio', 'ventanilla_unica', 'seo', 'circular_siad']);
            $table->string('asunto', 255);
            $table->text('descripcion')->nullable();
            $table->date('fecha_recepcion');
            $table->date('fecha_limite')->nullable();
            $table->date('fecha_limite_interna')->nullable();
            $table->date('fecha_respuesta')->nullable();
            $table->enum('estado', ['recibido', 'analisis', 'derivado', 'en_respuesta', 'revision', 'complemento', 'firma', 'respondido', 'seguimiento', 'finalizado'])->default('recibido');
            $table->enum('prioridad', ['normal', 'alta', 'urgente'])->default('normal');
            $table->foreignId('creado_por')->constrained('users');
            $table->foreignId('responsable_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('unidad_responsable', 150)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('actuaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requerimiento_id')->constrained()->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('users');
            $table->string('accion', 60);
            $table->string('estado_anterior', 40)->nullable();
            $table->string('estado_nuevo', 40)->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });
        Schema::create('documentos_cgr', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requerimiento_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subido_por')->constrained('users');
            $table->string('nombre_original');
            $table->string('ruta_privada');
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('tamano');
            $table->timestamps();
        });
        Schema::create('prorrogas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requerimiento_id')->constrained()->cascadeOnDelete();
            $table->foreignId('solicitado_por')->constrained('users');
            $table->date('nueva_fecha_solicitada');
            $table->date('nueva_fecha_aprobada')->nullable();
            $table->enum('estado', ['solicitada', 'aprobada', 'rechazada'])->default('solicitada');
            $table->text('motivo');
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('prorrogas');
        Schema::dropIfExists('documentos_cgr');
        Schema::dropIfExists('actuaciones');
        Schema::dropIfExists('requerimientos');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['rol', 'unidad', 'activo']));
    }
};
