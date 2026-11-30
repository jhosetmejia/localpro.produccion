<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// 2026-11-30 (Jhoset): la cuenta montedelosolivossas@gmail.com puede usar LocalPro hasta el 4 de diciembre de 2026.
// Hasta esa fecha ve el aviso "Le quedan X días… pague antes del 04/12/2026"; desde el 5 queda en "Pague su plan"
// (RequiereTienda) hasta que pague. No se borra nada (la depuración está apagada).
return new class extends Migration
{
    public function up(): void
    {
        $u = DB::table('users')->whereRaw('LOWER(email) = ?', ['montedelosolivossas@gmail.com'])->first();
        if (! $u || empty($u->tienda_id)) {
            Log::warning('plan_vence montedelosolivos: no se encontró el usuario o no tiene negocio.');

            return;
        }
        DB::table('tiendas')->where('id', $u->tienda_id)->update(['plan_vence' => '2026-12-04', 'updated_at' => now()]);
        Log::info('plan_vence montedelosolivos: tienda '.$u->tienda_id.' vence el 2026-12-04.');
    }

    public function down(): void
    {
        // No se devuelve: la fecha anterior la maneja Admin → Tiendas → Plan.
    }
};
