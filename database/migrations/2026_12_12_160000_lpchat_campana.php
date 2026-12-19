<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-12-12 (Jhoset): a quién ya le llegó cada campaña de LP Chat (p. ej. "localpro": LocalPro patrocinador de PFN/NES). Una vez por persona.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lpchat_campana')) {
            Schema::create('lpchat_campana', function (Blueprint $t) {
                $t->id();
                $t->string('campana', 40);
                $t->unsignedBigInteger('usuario_id');
                $t->timestamp('created_at')->nullable();
                $t->unique(['campana', 'usuario_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lpchat_campana');
    }
};
