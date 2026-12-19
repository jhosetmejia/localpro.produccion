<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// 2026-11-28 (Jhoset): sin restricciones para las cuentas de menores de NES/PFN (las manejan los papás):
// se tratan como todas y vuelven a salir en Conocer gente (antes se les apagaba a la fuerza).
return new class extends Migration
{
    public function up(): void
    {
        DB::table('lpchat_usuarios')->where('menor', true)->update(['menor' => false, 'conocer' => true]);
    }

    public function down(): void
    {
    }
};
