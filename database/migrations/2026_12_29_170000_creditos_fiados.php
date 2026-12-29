<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Créditos (fiados): el cliente se lleva la mercancía y paga después. La venta queda registrada, la plata entra a la caja
// solo cuando abona. También une la cotización con la venta que salió de ella.
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('creditos')) {
            Schema::create('creditos', function (Blueprint $t) {
                $t->id();
                $t->foreignId('tienda_id')->constrained('tiendas')->cascadeOnDelete();
                $t->string('numero', 20);
                $t->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
                $t->string('cliente_nombre', 120);
                $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->foreignId('pos_venta_id')->nullable()->constrained('pos_ventas')->nullOnDelete();
                $t->decimal('total', 14, 2);            // lo que quedó debiendo de esa venta
                $t->decimal('abonado', 14, 2)->default(0);
                $t->string('estado', 12)->default('activo'); // activo, pagado, anulado
                $t->date('vence_en')->nullable();
                $t->timestamps();
                $t->unique(['tienda_id', 'numero']);
                $t->index(['tienda_id', 'estado', 'vence_en']);
                $t->index(['cliente_id', 'estado']);
            });
        }
        if (!Schema::hasTable('credito_abonos')) {
            Schema::create('credito_abonos', function (Blueprint $t) {
                $t->id();
                $t->foreignId('tienda_id')->constrained('tiendas')->cascadeOnDelete();
                $t->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
                $t->string('numero', 20);
                $t->foreignId('caja_id')->nullable()->constrained('cajas')->nullOnDelete();
                $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->foreignId('metodo_pago_id')->nullable()->constrained('metodos_pago')->nullOnDelete();
                $t->foreignId('devolucion_id')->nullable()->constrained('devoluciones')->nullOnDelete();
                $t->decimal('monto', 14, 2);
                $t->decimal('saldo_despues', 14, 2);    // lo que quedó debiendo el cliente en total
                $t->json('detalle');                    // a qué créditos se fue: [{credito_id, numero, monto}]
                $t->string('nota', 255)->nullable();
                $t->boolean('anulado')->default(false);
                $t->timestamps();
                $t->unique(['tienda_id', 'numero']);
                $t->index(['caja_id', 'anulado']);
            });
        }
        if (Schema::hasTable('cotizaciones') && !Schema::hasColumn('cotizaciones', 'pos_venta_id')) {
            Schema::table('cotizaciones', fn (Blueprint $t) => $t->foreignId('pos_venta_id')->nullable()->after('alquiler_id')->constrained('pos_ventas')->nullOnDelete());
        }

        // Fiar es decisión del dueño: solo dueño y administrador lo tienen; a un vendedor se lo da el dueño en Usuarios → Permisos
        if (Schema::hasTable('permissions')) {
            $perm = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'usar-creditos', 'guard_name' => 'web']);
            foreach (\Spatie\Permission\Models\Role::with('permissions')->get() as $rol) {
                if (in_array($rol->name, ['dueno', 'administrador'], true) || $rol->permissions->contains('name', 'editar-negocio')) $rol->givePermissionTo($perm);
            }
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        }

        // Donde no se usa la caja de venta (eventos, contadores, solo alquiler…) o el tipo no fía, la opción empieza escondida
        $ocultar = array_keys(array_filter(\App\Models\Tienda::MENU_OCULTO_POR_TIPO, fn ($m) => in_array('creditos', $m, true)));
        foreach (DB::table('tiendas')->get(['id', 'tipo_negocio', 'menu_oculto', 'onboarding_completo']) as $t) {
            // Registro a medias: el menú de su tipo se pone completo al terminar la bienvenida (solo si sigue vacío)
            if ($t->menu_oculto === null && !$t->onboarding_completo) continue;
            $menu = json_decode((string) $t->menu_oculto, true) ?: [];
            if (in_array('creditos', $menu, true) || (!in_array('pos', $menu, true) && !in_array($t->tipo_negocio, $ocultar, true))) continue;
            $menu[] = 'creditos';
            DB::table('tiendas')->where('id', $t->id)->update(['menu_oculto' => json_encode(array_values($menu))]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('cotizaciones', 'pos_venta_id')) Schema::table('cotizaciones', fn (Blueprint $t) => $t->dropConstrainedForeignId('pos_venta_id'));
        Schema::dropIfExists('credito_abonos');
        Schema::dropIfExists('creditos');
        DB::table('permissions')->where('name', 'usar-creditos')->delete();
    }
};
