<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-12-31 (Jhoset): lo que el negocio quiere publicitar cada mes en Contenido (categorías completas o productos sueltos)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contenido_elegidos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tienda_id')->constrained('tiendas')->cascadeOnDelete();
            $t->char('mes', 7);              // 2027-01
            $t->string('tipo', 10);          // categoria, producto
            $t->unsignedBigInteger('ref_id');
            $t->timestamps();
            $t->unique(['tienda_id', 'mes', 'tipo', 'ref_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contenido_elegidos');
    }
};
