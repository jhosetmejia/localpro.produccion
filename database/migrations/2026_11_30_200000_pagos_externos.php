<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-11-30 (Jhoset): LocalPro cobra con Wompi (cuenta compartida) lo que se paga en NES (Plan Pro del chat, estrellas,
// entradas…). NES pide el pago firmado, LocalPro arma el checkout, confirma con Wompi y le avisa a NES.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pagos_externos')) {
            return;
        }
        Schema::create('pagos_externos', function (Blueprint $t) {
            $t->id();
            $t->string('origen', 12)->index();          // nes
            $t->string('referencia', 80)->unique();     // NES-...
            $t->string('tipo', 30);                     // chat_plan, estrellas, entrada…
            $t->string('concepto', 160);
            $t->string('ref_origen', 80)->nullable();   // id del registro en el otro sistema
            $t->string('usuario_origen', 40)->nullable();
            $t->decimal('monto', 12, 2);                // pesos
            $t->string('estado', 15)->default('pendiente')->index();
            $t->string('email', 160)->nullable();
            $t->string('nombre', 120)->nullable();
            $t->string('telefono', 30)->nullable();
            $t->text('volver')->nullable();
            $t->json('datos')->nullable();
            $t->json('respuesta')->nullable();
            $t->string('wompi_id', 60)->nullable();
            $t->string('medio', 30)->nullable();
            $t->string('nota', 250)->nullable();
            $t->timestamp('aprobado_at')->nullable();
            $t->timestamp('notificado_at')->nullable();
            $t->unsignedSmallInteger('intentos_aviso')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos_externos');
    }
};
