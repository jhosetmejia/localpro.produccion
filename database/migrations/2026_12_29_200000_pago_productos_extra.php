<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-12-29 (Jhoset): ampliar productos se paga en línea (pago único). Cuántos productos suma ese pago; vacío = pago de un plan.
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('pagos_suscripcion', 'productos_extra')) {
            Schema::table('pagos_suscripcion', function (Blueprint $t) {
                $t->unsignedInteger('productos_extra')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pagos_suscripcion', 'productos_extra')) {
            Schema::table('pagos_suscripcion', fn (Blueprint $t) => $t->dropColumn('productos_extra'));
        }
    }
};
