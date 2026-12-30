<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// 2026-12-30 (Jhoset): en Abril Store todos los vendedores usan el mismo cajón. Se cambia en Cierres de caja → Seguridad.
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ajustes') || !Schema::hasTable('tiendas')) return;
        foreach (DB::table('tiendas')->where('nombre', 'like', '%abril store%')->pluck('id') as $id) {
            $clave = "t{$id}_caja_un_cajon";
            if (!DB::table('ajustes')->where('clave', $clave)->exists()) {
                DB::table('ajustes')->insert(['clave' => $clave, 'valor' => '1', 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void {}
};
