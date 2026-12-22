<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Anular una devolución registrada por error: queda guardada con quién y cuándo, pero deja de contar
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devoluciones', function (Blueprint $t) {
            if (!Schema::hasColumn('devoluciones', 'anulada_en')) $t->timestamp('anulada_en')->nullable();
            if (!Schema::hasColumn('devoluciones', 'anulada_por')) $t->foreignId('anulada_por')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('devoluciones', function (Blueprint $t) {
            $t->dropConstrainedForeignId('anulada_por');
            $t->dropColumn('anulada_en');
        });
    }
};
