<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-12-30 (Jhoset): correos donde los bancos avisan los pagos (varios por negocio). Aparte de Mis redes: nadie los ve ni los responde.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('correos_pagos')) return;
        Schema::create('correos_pagos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tienda_id')->constrained('tiendas')->cascadeOnDelete();
            $t->string('email', 150);
            $t->string('proveedor', 20);
            $t->text('clave'); // cifrada
            $t->string('leido', 60)->nullable(); // UIDVALIDITY:UID hasta donde se leyó
            $t->string('error', 255)->nullable();
            $t->timestamps();
            $t->unique(['tienda_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('correos_pagos');
    }
};
