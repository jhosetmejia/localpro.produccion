<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// De dónde llegó cada asesor (ej. grupo-ipiales), para saber qué ciudades y grupos sirven
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('asesores', 'origen')) Schema::table('asesores', fn (Blueprint $t) => $t->string('origen', 60)->nullable());
    }

    public function down(): void
    {
        if (Schema::hasColumn('asesores', 'origen')) Schema::table('asesores', fn (Blueprint $t) => $t->dropColumn('origen'));
    }
};
