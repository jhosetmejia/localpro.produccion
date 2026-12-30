<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-12-30 (Jhoset): cada cuenta con su nombre ("Nequi de María"): hay comercios con cuentas a nombre de varias personas.
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('correos_pagos', 'nombre')) Schema::table('correos_pagos', fn (Blueprint $t) => $t->string('nombre', 60)->nullable());
        if (!Schema::hasColumn('pagos_anunciados', 'cuenta')) Schema::table('pagos_anunciados', fn (Blueprint $t) => $t->string('cuenta', 60)->nullable());
    }

    public function down(): void
    {
        if (Schema::hasColumn('correos_pagos', 'nombre')) Schema::table('correos_pagos', fn (Blueprint $t) => $t->dropColumn('nombre'));
        if (Schema::hasColumn('pagos_anunciados', 'cuenta')) Schema::table('pagos_anunciados', fn (Blueprint $t) => $t->dropColumn('cuenta'));
    }
};
