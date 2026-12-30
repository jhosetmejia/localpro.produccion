<?php

namespace Tests\Feature;

use App\Models\{PagoSuscripcion, Plan, Tienda, User};
use App\Support\AmpliarProductos;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PagoManualTest extends TestCase
{
    public function test_pago_en_efectivo(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $anual = Plan::where('nombre', 'Anual')->first();
        $t = (new Tienda)->forceFill(['nombre' => 'Manual', 'slug' => 'manual-x', 'codigo' => 'MAN1', 'estado' => 'activa', 'tipo_negocio' => 'ropa', 'onboarding_completo' => true, 'departamento' => 'Nariño', 'ciudad' => 'Pasto', 'telefono' => '3000000000', 'pais' => 'CO', 'plan_id' => $anual->id, 'plan_vence' => today()->addMonth()]);
        $t->save();
        $u = fn ($n, $tienda) => tap((new User)->forceFill(['name' => $n, 'email' => $n . '@manual.co', 'password' => Hash::make('secreto123'), 'tienda_id' => $tienda]))->save();
        $u('dueno', $t->id); $dueno = User::where('email', 'dueno@manual.co')->first(); $dueno->assignRole('dueno');
        $u('super', null); $super = User::where('email', 'super@manual.co')->first();
        $super->forceFill(array_intersect_key(['es_superadmin' => 1, 'superadmin' => 1], array_flip(\Illuminate\Support\Facades\Schema::getColumnListing('users'))))->save();
        foreach (\Spatie\Permission\Models\Role::where('name', 'like', '%super%')->pluck('name') as $r) $super->assignRole($r);

        // Pendiente en línea que se pagó en efectivo
        $p = AmpliarProductos::crearPago($t, $dueno->id);
        $this->actingAs($dueno)->post("/admin/pagos/{$p->id}/aprobar", ['metodo' => 'efectivo']);
        $this->assertSame('pendiente', $p->fresh()->estado, 'el dueño no se puede aprobar solo');
        $this->actingAs($super)->get("/admin/tiendas/{$t->id}")->assertOk()->assertSee('Sí, ya me pagó')->assertSee('Sin cobro (solo subir cupo)');
        $this->actingAs($super)->get('/admin/pagos')->assertOk()->assertSee('Sí, ya me pagó');
        $this->actingAs($super)->post("/admin/pagos/{$p->id}/aprobar", ['metodo' => 'efectivo'])->assertSessionHasNoErrors();
        $this->assertSame(['aprobado', 'efectivo'], [$p->fresh()->estado, $p->fresh()->metodo]);
        $this->assertSame(100, (int) $t->fresh()->productos_extra);
        $vence = $t->fresh()->plan_vence->toDateString();
        $this->assertSame(today()->addMonth()->toDateString(), $vence, 'no toca el plan');
        // Dos veces, o forma inventada: no suma otra vez
        $this->actingAs($super)->post("/admin/pagos/{$p->id}/aprobar", ['metodo' => 'efectivo'])->assertSessionHasErrors();
        $this->actingAs($super)->post("/admin/pagos/{$p->id}/aprobar", ['metodo' => 'wompi'])->assertSessionHasErrors();
        $this->assertSame(100, (int) $t->fresh()->productos_extra);

        // Desde el cuadro de productos
        $antes = PagoSuscripcion::where('tienda_id', $t->id)->count();
        $this->actingAs($super)->post("/admin/tiendas/{$t->id}/productos-extra", ['paquetes' => 2, 'accion' => 'sumar', 'metodo' => 'efectivo'])->assertSessionHasNoErrors();
        $n = PagoSuscripcion::where('tienda_id', $t->id)->latest('id')->first();
        $this->assertSame([300, 200, 'efectivo', 'aprobado', 40000.0], [(int) $t->fresh()->productos_extra, (int) $n->productos_extra, $n->metodo, $n->estado, (float) $n->monto]);
        $this->actingAs($super)->post("/admin/tiendas/{$t->id}/productos-extra", ['paquetes' => 1, 'accion' => 'sumar', 'metodo' => 'sin_cobro']);
        $this->actingAs($super)->post("/admin/tiendas/{$t->id}/productos-extra", ['paquetes' => 2, 'accion' => 'quitar', 'metodo' => 'efectivo']);
        $this->assertSame([200, $antes + 1], [(int) $t->fresh()->productos_extra, PagoSuscripcion::where('tienda_id', $t->id)->count()]);
        $this->get($n->url_comprobante)->assertOk()->assertSee('Efectivo');

        // Plan pagado en efectivo
        $this->actingAs($super)->post("/admin/tiendas/{$t->id}/pago", ['plan_id' => $anual->id, 'monto' => 220000, 'metodo' => 'efectivo'])->assertSessionHasNoErrors();
        $this->assertSame('efectivo', PagoSuscripcion::where('tienda_id', $t->id)->latest('id')->value('metodo'));
        $this->assertTrue($t->fresh()->plan_vence->gt(today()->addYear()));
    }
}
