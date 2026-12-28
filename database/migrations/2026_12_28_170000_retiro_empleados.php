<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Retiro de empleados (2026-12-28): queda guardado cuándo se retiró, de qué negocio, quién lo retiró y por qué.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            if (!Schema::hasColumn('users', 'retirado_en')) $t->dateTime('retirado_en')->nullable();
            if (!Schema::hasColumn('users', 'retirado_de')) $t->unsignedBigInteger('retirado_de')->nullable()->index();
            if (!Schema::hasColumn('users', 'retirado_por')) $t->unsignedBigInteger('retirado_por')->nullable();
            if (!Schema::hasColumn('users', 'retirado_motivo')) $t->string('retirado_motivo', 160)->nullable();
        });

        // Los retirados de antes: la fecha quedó en el correo que les puso el sistema (retirado-{id}-{segundos}@localproo.invalid)
        $viejos = DB::table('users')->whereNull('retirado_en')->where('email', 'like', 'retirado-%@localproo.invalid')->get(['id', 'email']);
        foreach ($viejos as $u) {
            if (!preg_match('/^retirado-\d+-(\d{9,11})@/', $u->email, $m)) continue;
            $tienda = null;
            foreach (['cajas', 'pos_ventas'] as $tabla) {
                if ($tienda || !Schema::hasTable($tabla) || !Schema::hasColumn($tabla, 'tienda_id') || !Schema::hasColumn($tabla, 'user_id')) continue;
                $tienda = DB::table($tabla)->where('user_id', $u->id)->whereNotNull('tienda_id')->orderByDesc('id')->value('tienda_id');
            }
            DB::table('users')->where('id', $u->id)->update(['retirado_en' => date('Y-m-d H:i:s', (int) $m[1]), 'retirado_de' => $tienda]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropIndex(['retirado_de']);
            $t->dropColumn(['retirado_en', 'retirado_de', 'retirado_por', 'retirado_motivo']);
        });
    }
};
