<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// WhatsApp por la API oficial de Meta: número conectado, plantillas, autorizaciones y campañas masivas
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('redes_cuentas', 'waba_id')) {
            Schema::table('redes_cuentas', fn (Blueprint $t) => $t->string('waba_id', 40)->nullable()->index());
        }
        if (!Schema::hasColumn('redes_conversaciones', 'wa_user_id')) {
            Schema::table('redes_conversaciones', fn (Blueprint $t) => $t->string('wa_user_id', 100)->nullable()->index());
        }

        if (!Schema::hasTable('wa_plantillas')) Schema::create('wa_plantillas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tienda_id')->constrained('tiendas')->cascadeOnDelete();
            $t->foreignId('cuenta_id')->constrained('redes_cuentas')->cascadeOnDelete();
            $t->string('titulo', 80); // como la ve el negocio
            $t->string('nombre', 120); // como la conoce Meta
            $t->string('idioma', 10)->default('es');
            $t->string('categoria', 20)->default('MARKETING'); // MARKETING, UTILITY (Meta la puede cambiar)
            $t->text('cuerpo');
            $t->string('imagen', 255)->nullable();
            $t->string('boton_texto', 25)->nullable();
            $t->string('boton_url', 500)->nullable();
            $t->string('estado', 20)->default('PENDING'); // PENDING, APPROVED, REJECTED, PAUSED, DISABLED
            $t->string('motivo', 500)->nullable();
            $t->string('meta_id', 60)->nullable()->index();
            $t->timestamps();
            $t->unique(['cuenta_id', 'nombre', 'idioma']);
        });

        // Quién autorizó recibir promociones, cuándo y cómo (prueba para la Ley 1581) y quién pidió no recibir más
        if (!Schema::hasTable('wa_autorizaciones')) Schema::create('wa_autorizaciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tienda_id')->constrained('tiendas')->cascadeOnDelete();
            $t->string('telefono', 20);
            $t->string('nombre', 120)->nullable();
            $t->boolean('acepta')->default(true);
            $t->string('lista', 60)->nullable();
            $t->string('origen', 200)->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('acepto_at')->nullable();
            $t->timestamp('baja_at')->nullable();
            $t->timestamps();
            $t->unique(['tienda_id', 'telefono']);
            $t->index(['tienda_id', 'acepta', 'lista']);
        });

        if (!Schema::hasTable('wa_campanas')) Schema::create('wa_campanas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tienda_id')->constrained('tiendas')->cascadeOnDelete();
            $t->foreignId('cuenta_id')->constrained('redes_cuentas')->cascadeOnDelete();
            $t->foreignId('plantilla_id')->constrained('wa_plantillas')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('nombre', 100);
            $t->string('lista', 60)->nullable(); // null = todos los autorizados
            $t->string('estado', 15)->default('borrador'); // borrador, enviando (o programada), pausada, terminada, cancelada
            $t->timestamp('programada_para')->nullable();
            $t->timestamp('terminada_en')->nullable();
            $t->string('error', 500)->nullable();
            $t->timestamps();
            $t->index(['estado', 'programada_para']);
        });

        if (!Schema::hasTable('wa_envios')) Schema::create('wa_envios', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tienda_id')->constrained('tiendas')->cascadeOnDelete();
            $t->foreignId('campana_id')->constrained('wa_campanas')->cascadeOnDelete();
            $t->string('telefono', 20);
            $t->string('nombre', 120)->nullable();
            // pendiente, procesando, enviado, entregado, leido, fallido, omitido
            $t->string('estado', 12)->default('pendiente');
            $t->string('wamid', 191)->nullable()->index();
            $t->string('error', 300)->nullable();
            $t->timestamp('enviado_en')->nullable();
            $t->timestamp('respondio_en')->nullable();
            $t->timestamps();
            $t->unique(['campana_id', 'telefono']);
            $t->index(['campana_id', 'estado']);
            $t->index(['tienda_id', 'telefono', 'enviado_en']);
        });
    }

    public function down(): void
    {
        foreach (['wa_envios', 'wa_campanas', 'wa_autorizaciones', 'wa_plantillas'] as $t) Schema::dropIfExists($t);
        Schema::table('redes_conversaciones', fn (Blueprint $t) => $t->dropColumn('wa_user_id'));
        Schema::table('redes_cuentas', fn (Blueprint $t) => $t->dropColumn('waba_id'));
    }
};
