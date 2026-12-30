<?php

namespace Tests\Feature;

use App\Models\{Ajuste, Caja, Plan, Producto, Tienda, User};
use App\Support\{Pro, TiendaActual};
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlanGratisTest extends TestCase
{
    public function test_gratis_y_pro(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $anual = Plan::where('nombre', 'Anual')->first();
        $t = (new Tienda)->forceFill(['nombre' => 'Libre', 'slug' => 'libre', 'codigo' => 'LIB1', 'estado' => 'activa', 'tipo_negocio' => 'ropa', 'onboarding_completo' => true, 'departamento' => 'Nariño', 'ciudad' => 'Pasto', 'telefono' => '3000000000', 'pais' => 'CO', 'plan_id' => $anual->id, 'plan_vence' => today()->subDay()]);
        $t->save();
        $u = fn ($n, $rol) => tap(tap((new User)->forceFill(['name' => $n, 'email' => strtolower($n) . '@libre.co', 'password' => Hash::make('secreto123'), 'tienda_id' => $t->id]))->save())->assignRole($rol);
        $dueno = $u('Duenal', 'dueno'); $vend = $u('Vendel', 'vendedor');
        TiendaActual::set($t->id);
        Caja::create(['user_id' => $dueno->id, 'abierta_en' => now(), 'monto_inicial' => 0, 'estado' => 'abierta']);

        // Gratis: el dueño vende y maneja lo básico, sin candado
        $motivo = 'Esta función es del plan Pro';
        foreach (['/pos', '/', '/productos', '/productos/create', '/clientes', '/metodos-pago', '/mi-plan', '/users', '/categorias'] as $r) {
            $this->actingAs($dueno)->get($r)->assertOk()->assertDontSee('id="lp-bloq-aviso"', false)->assertDontSee($motivo . '. Lo que');
        }
        $this->actingAs($dueno)->get('/mi-plan/vencido')->assertOk()->assertSee('Seguir gratis');
        // Pro: se ve con candado y no se puede guardar ni pedir datos
        foreach (['/separados', '/creditos', '/reportes', '/egresos', '/proveedores', '/nomina', '/cotizaciones', '/mis-redes/cuentas'] as $r) {
            $this->actingAs($dueno)->get($r)->assertOk()->assertSee($motivo);
        }
        $this->actingAs($dueno)->post('/egresos', ['descripcion' => 'x', 'monto' => 1000])->assertRedirect(route('plan.index'));
        $this->assertDatabaseMissing('egresos', ['tienda_id' => $t->id]);
        $this->actingAs($dueno)->postJson('/proveedores', [])->assertStatus(402);
        $this->actingAs($dueno)->get('/pos')->assertDontSee('Fiar lo que falta (a crédito)</button>', false);

        // Un solo usuario: el vendedor no entra a vender
        $this->actingAs($vend)->get('/cajas/abrir')->assertOk()->assertSee('un solo usuario');
        $this->actingAs($vend)->postJson('/pos/ventas', [])->assertStatus(402);
        $this->actingAs($dueno)->get('/users/create')->assertRedirect(route('users.index'))->assertSessionHasErrors();

        // 100 productos y ni uno más
        TiendaActual::set($t->id);
        for ($i = 1; $i <= 100; $i++) (new Producto)->forceFill(['tienda_id' => $t->id, 'nombre' => "P$i", 'codigo' => "LP$i", 'precio_venta' => 1000, 'estado' => 1])->save();
        $this->assertSame([100, 100], [TiendaActual::uso('productos')['actual'], TiendaActual::uso('productos')['max']]);
        $this->actingAs($dueno)->get('/productos/create')->assertRedirect();

        // Con Pro vuelve todo; sin fecha de vencimiento (cortesía) también
        foreach ([today()->addMonth(), null] as $vence) {
            $t->forceFill(['plan_vence' => $vence])->save();
            $this->actingAs($dueno)->get('/separados')->assertOk()->assertDontSee($motivo);
            $this->actingAs($vend)->get('/cajas/abrir')->assertOk()->assertDontSee('un solo usuario');
            $this->actingAs($dueno)->get('/productos/create')->assertOk();
        }

        // Página pública y precio 2027: se anuncia y cambia solo el día anunciado, una vez
        $this->app['auth']->logout();
        $antes = (float) $anual->fresh()->precio;
        $this->travelTo(\Carbon\Carbon::parse(Pro::PRECIO_DESDE)->subDay()->setTime(12, 0));
        $this->artisan('planes:precio-nuevo')->assertSuccessful();
        $this->assertSame($antes, (float) $anual->fresh()->precio);
        $this->get('/planes')->assertOk()->assertSee('$0')->assertSee('250.000')->assertSee('Desde el 1 de febrero');
        $this->get(route('legal.terminos'))->assertOk()->assertSee('plan Gratis')->assertSee('Precio 2027');
        $this->get('/')->assertOk()->assertSee(route('precios'));
        $this->get('/blog/anunciar-pagos-nequi-bancolombia-en-voz-alta')->assertOk()->assertSee('Pagos en voz')->assertSee('FAQPage')->assertSee(route('precios'));
        $this->get('/blog')->assertOk()->assertSee('anunciar-pagos-nequi');
        $this->get('/anunciar-pagos')->assertOk()->assertSee('Manual para configurarlo')->assertSee('VideoObject');
        $this->get('/funciones')->assertOk()->assertSee('Pagos en voz');
        $this->travelTo(\Carbon\Carbon::parse(Pro::PRECIO_DESDE)->setTime(0, 10));
        $this->artisan('planes:precio-nuevo')->assertSuccessful();
        $this->assertSame(250000.0, (float) $anual->fresh()->precio);
        $this->get('/planes')->assertOk()->assertDontSee('Desde el 1 de febrero');
        $anual->fresh()->update(['precio' => 260000]);
        $this->artisan('planes:precio-nuevo');
        $this->assertSame(260000.0, (float) $anual->fresh()->precio, 'no pisa lo que se cambie después en Admin');
        $anual->fresh()->update(['precio' => $antes]); Ajuste::where('clave', 'plan_precio_2027')->delete(); Ajuste::guardar('red_valor_plan', 220000);
    }
}
