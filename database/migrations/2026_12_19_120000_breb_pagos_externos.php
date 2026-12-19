<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-12-19 (Jhoset): pago directo por Bre-B (sin comisión de Wompi) para los pagos de NES/PFN que pasan por LocalPro.
// La persona paga a la llave Bre-B, sube el comprobante y el súper admin lo aprueba con un clic.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pagos_externos') && ! Schema::hasColumn('pagos_externos', 'comprobante_path')) {
            Schema::table('pagos_externos', function (Blueprint $t) {
                $t->string('comprobante_path', 255)->nullable();
                $t->timestamp('breb_at')->nullable()->index();
                $t->unsignedBigInteger('revisado_por')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pagos_externos', 'comprobante_path')) {
            Schema::table('pagos_externos', function (Blueprint $t) {
                $t->dropColumn(['comprobante_path', 'breb_at', 'revisado_por']);
            });
        }
    }
};
