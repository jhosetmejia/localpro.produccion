<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

// 2026-11-29 (Jhoset): cuenta de LP Chat del asistente de Moviservice · Garantía Total (ECO). localproo.com/chat/moviservice
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lpchat_usuarios') && Schema::hasTable('lpchat_vinculos')) {
            \App\Support\LpChatBots::cuenta('moviservice');
        }
    }

    public function down(): void
    {
        // La cuenta se deja (puede tener conversaciones).
    }
};
