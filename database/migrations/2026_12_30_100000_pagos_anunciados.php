<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-12-30 (Jhoset): pagos por llave o transferencia que el banco avisa por correo y LocalPro dice en voz alta.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pagos_anunciados')) return;
        Schema::create('pagos_anunciados', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tienda_id');
            $t->string('banco', 40);
            $t->decimal('monto', 14, 2)->nullable(); // vacío = no se pudo leer (no se anuncia)
            $t->string('pagador', 80)->nullable();
            $t->char('huella', 64); // de la firma del correo: el mismo aviso no cuenta dos veces
            $t->string('nota', 160)->nullable();
            $t->text('texto')->nullable(); // cifrado; solo cuando no se entendió el aviso
            $t->boolean('anunciar')->default(false);
            $t->timestamp('avisado_en')->nullable(); // hora del correo del banco
            $t->timestamps();
            $t->unique(['tienda_id', 'huella']);
            $t->index(['tienda_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos_anunciados');
    }
};
