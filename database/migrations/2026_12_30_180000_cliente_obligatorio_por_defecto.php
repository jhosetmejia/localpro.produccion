<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// 2026-12-30 (Jhoset): la caja no deja cobrar sin los datos del cliente, en todos los negocios. Cada dueño puede
// prender "Permitir seguir sin cliente" en Datos del negocio.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tiendas', fn (Blueprint $t) => $t->boolean('cliente_obligatorio')->default(true)->change());
        DB::table('tiendas')->update(['cliente_obligatorio' => true]);
    }

    public function down(): void
    {
        Schema::table('tiendas', fn (Blueprint $t) => $t->boolean('cliente_obligatorio')->default(false)->change());
    }
};
