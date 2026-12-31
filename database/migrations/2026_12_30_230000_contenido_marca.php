<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// 2026-12-30 (Jhoset): "Contenido" en Mis redes: la marca del negocio y las piezas que se crean, aprueban y programan.
// Piloto: solo Abril Store (ajuste t{id}_contenido = 1).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contenido_marcas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tienda_id')->unique()->constrained('tiendas')->cascadeOnDelete();
            $t->string('logo', 255)->nullable();       // si está vacío se usa el logo del negocio
            $t->string('color', 7)->default('#111111');
            $t->string('acento', 7)->default('#ffffff');
            $t->string('vende', 160)->nullable();
            $t->string('direccion', 160)->nullable();
            $t->string('whatsapp', 20)->nullable();
            $t->unsignedSmallInteger('desde_anio')->nullable();
            $t->string('tono', 15)->default('usted');
            $t->string('historia', 600)->nullable();
            $t->string('evitar', 300)->nullable();
            $t->string('hashtags', 200)->nullable();
            $t->timestamps();
        });

        Schema::create('contenido_piezas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tienda_id')->constrained('tiendas')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('tipo', 10)->default('foto');   // foto, reel
            $t->string('objetivo', 10);                // precio, promo, valor
            $t->string('plantilla', 15)->default('franja');
            $t->json('productos');                     // cómo estaban al crear la pieza: id, nombre, precio, antes, img
            $t->string('frase', 120)->nullable();      // lo que va escrito en la imagen (contenido de valor)
            $t->text('texto')->nullable();
            $t->string('imagen', 255)->nullable();     // la pieza, o la portada del reel
            $t->string('video', 255)->nullable();
            $t->decimal('duracion', 6, 2)->nullable();
            $t->string('estado', 12)->default('revisar'); // revisar, aprobada, rechazada
            $t->foreignId('publicacion_id')->nullable()->constrained('redes_publicaciones')->nullOnDelete();
            $t->foreignId('aprobada_por')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('aprobada_en')->nullable();
            $t->timestamps();
            $t->index(['tienda_id', 'created_at']);
        });

        foreach (DB::table('tiendas')->where('nombre', 'like', '%abril store%')->pluck('id') as $id) {
            DB::table('ajustes')->updateOrInsert(['clave' => "t{$id}_contenido"], ['valor' => '1', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('contenido_piezas');
        Schema::dropIfExists('contenido_marcas');
        DB::table('ajustes')->where('clave', 'like', 't%\_contenido')->delete();
    }
};
