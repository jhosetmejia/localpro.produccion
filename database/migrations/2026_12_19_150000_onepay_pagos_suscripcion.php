<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-12-19 (Jhoset): pagos de planes por Bre-B con OnePay (comisión fija). Se guarda el id del cobro de OnePay.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pagos_suscripcion') && ! Schema::hasColumn('pagos_suscripcion', 'onepay_id')) {
            Schema::table('pagos_suscripcion', function (Blueprint $t) {
                $t->string('onepay_id', 80)->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pagos_suscripcion', 'onepay_id')) {
            Schema::table('pagos_suscripcion', fn (Blueprint $t) => $t->dropColumn('onepay_id'));
        }
    }
};
