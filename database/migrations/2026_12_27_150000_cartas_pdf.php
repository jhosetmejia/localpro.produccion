<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Carta que el restaurante ya tiene hecha (PDF o fotos): la sube en Mi carta y el QR de las mesas la abre tal cual.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cartas_pdf')) return;
        Schema::create('cartas_pdf', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tienda_id')->unique()->constrained('tiendas')->cascadeOnDelete();
            $table->string('carpeta', 120);
            $table->string('pdf', 180)->nullable();
            $table->text('paginas')->nullable(); // [[ruta, ancho, alto], ...]
            $table->boolean('en_qr')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cartas_pdf');
    }
};
