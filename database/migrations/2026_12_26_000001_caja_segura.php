<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Caja segura (2026-12-26): cierre a ciegas, lo que queda para el próximo turno, retiros de efectivo
// y registro de lo que el dueño debe revisar (faltantes, gastos borrados, descuentos altos, bases que no coinciden).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cajas', function (Blueprint $t) {
            if (!Schema::hasColumn('cajas', 'deja_en_caja')) $t->decimal('deja_en_caja', 14, 2)->nullable();
            if (!Schema::hasColumn('cajas', 'entrega_a')) $t->string('entrega_a', 80)->nullable();
            if (!Schema::hasColumn('cajas', 'explicacion')) $t->string('explicacion', 255)->nullable();
            if (!Schema::hasColumn('cajas', 'cerrada_por')) $t->foreignId('cerrada_por')->nullable();
        });

        if (!Schema::hasTable('caja_retiros')) {
            Schema::create('caja_retiros', function (Blueprint $t) {
                $t->id();
                $t->foreignId('tienda_id')->nullable()->index();
                $t->foreignId('caja_id')->index();
                $t->foreignId('user_id')->nullable();
                $t->decimal('valor', 14, 2);
                $t->string('recibe', 80);
                $t->string('nota', 255)->nullable();
                $t->dateTime('anulado_en')->nullable();
                $t->foreignId('anulado_por')->nullable();
                $t->timestamps();
            });
        }

        if (!Schema::hasTable('caja_eventos')) {
            Schema::create('caja_eventos', function (Blueprint $t) {
                $t->id();
                $t->foreignId('tienda_id')->nullable()->index();
                $t->foreignId('caja_id')->nullable()->index();
                $t->foreignId('user_id')->nullable();
                $t->string('tipo', 30);
                $t->decimal('valor', 14, 2)->nullable();
                $t->string('detalle', 500)->nullable();
                $t->timestamps();
                $t->index(['tienda_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('caja_eventos');
        Schema::dropIfExists('caja_retiros');
        Schema::table('cajas', fn (Blueprint $t) => $t->dropColumn(['deja_en_caja', 'entrega_a', 'explicacion', 'cerrada_por']));
    }
};
