<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * 2026-12-21 (Jhoset): retira la cuenta de administrador de la instalación y cierra sus sesiones. No borra nada.
 * Solo si hay otro superadministrador, para no dejar a nadie por fuera.
 */
return new class extends Migration
{
    public function up(): void
    {
        $u = DB::table('users')->where('email', 'admin@gmail.com')->first();
        if (!$u || !DB::table('users')->where('es_superadmin', true)->where('id', '<>', $u->id)->whereNotNull('email')->exists()) return;
        DB::table('users')->where('id', $u->id)->update([
            'es_superadmin' => false, 'email' => 'admin-cerrado-' . $u->id . '@localproo.com',
            'password' => Hash::make(Str::random(48)), 'remember_token' => Str::random(60), 'updated_at' => now(),
        ]);
        if (Schema::hasTable('sessions') && Schema::hasColumn('sessions', 'user_id')) DB::table('sessions')->where('user_id', $u->id)->delete();
        if (Schema::hasTable('personal_access_tokens')) DB::table('personal_access_tokens')->where('tokenable_id', $u->id)->where('tokenable_type', 'App\\Models\\User')->delete();
    }

    public function down(): void
    {
    }
};
