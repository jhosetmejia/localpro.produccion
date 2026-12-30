<?php

namespace Tests\Feature;

use App\Models\{Caja, CajaEvento, Cliente, Credito, CreditoAbono, Devolucion, Documento, Egreso, MetodoPago, Persona, Plan, PosVenta, Producto, ProductoVariante, Separado, Tienda, User};
use App\Support\TiendaActual;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Un día completo con dos vendedores en dos cajas a la vez: ventas, vuelto, pago mixto, fiado, separado, devolución, cambio,
 * gasto, retiro, anulación y cierre. Lo que debe haber en cada cajón se lleva aquí aparte, a mano, y se compara con el sistema.
 */
class DiaCompletoTest extends TestCase
{
    private Tienda $t;

    private function vender(User $u, array $items, array $pagos, array $mas = [])
    {
        $this->travel(1)->minutes();
        return $this->actingAs($u)->postJson('/pos/ventas', ['items' => array_map(fn ($i) => ['variante_id' => $i[0]->id, 'cantidad' => $i[1]], $items),
            'pagos' => array_map(fn ($p) => ['metodo_id' => $p[0]->id, 'monto' => $p[1], 'referencia' => $p[2] ?? null], $pagos)] + $mas);
    }

    private function venta($r): PosVenta
    {
        $r->assertOk();
        return PosVenta::withoutGlobalScopes()->findOrFail($r->json('id'));
    }

    private function post_(User $u, string $ruta, array $d = [])
    {
        $this->travel(1)->minutes();
        return $this->actingAs($u)->post($ruta, $d)->assertSessionHasNoErrors()->assertRedirect();
    }

    private function esperado(User $u): float
    {
        TiendaActual::set($this->t->id);
        return Caja::where('user_id', $u->id)->where('estado', 'abierta')->firstOrFail()->efectivoEsperado();
    }

    public function test_dos_vendedores_dos_cajas_un_dia(): void
    {
        $this->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Routing\Middleware\ThrottleRequests::class]);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $this->travelTo(now()->setTime(8, 0));
        $this->t = $t = (new Tienda)->forceFill(['nombre' => 'Dia Completo', 'slug' => 'dia-completo', 'codigo' => 'DIA1', 'estado' => 'activa', 'tipo_negocio' => 'ropa', 'onboarding_completo' => true, 'departamento' => 'Nariño', 'ciudad' => 'Pasto', 'telefono' => '3000000000', 'pais' => 'CO', 'plan_id' => Plan::where('nombre', 'Anual')->first()->id, 'plan_vence' => today()->addYear(), 'cliente_obligatorio' => false]);
        $t->save();
        $u = fn ($n, $rol) => tap(tap((new User)->forceFill(['name' => $n, 'email' => strtolower($n) . '@dia.co', 'password' => Hash::make('secreto123'), 'tienda_id' => $t->id]))->save())->assignRole($rol);
        $duena = $u('Duenad', 'dueno'); $juan = $u('Juand', 'vendedor'); $jessica = $u('Jessicad', 'vendedor');
        $juan->givePermissionTo('usar-creditos', 'devolver-venta'); $jessica->givePermissionTo('devolver-venta');
        TiendaActual::set($t->id);
        $metodo = fn ($n, $ef) => MetodoPago::firstOrCreate(['nombre' => $n], ['es_efectivo' => $ef, 'activo' => true, 'orden' => 1]);
        $efectivo = $metodo('Efectivo', true); $nequi = $metodo('Nequi', false); $tarjeta = $metodo('Tarjeta', false);
        $fiado = MetodoPago::fiado(); $saldo = MetodoPago::saldoAFavor();
        $prod = function ($n, $precio, $stock) use ($t) {
            $p = (new Producto)->forceFill(['tienda_id' => $t->id, 'nombre' => $n, 'codigo' => "DIA-$n", 'precio_venta' => $precio, 'precio_costo' => $precio / 2, 'estado' => 1, 'controla_inventario' => true]);
            $p->save();
            return ProductoVariante::create(['producto_id' => $p->id, 'talla' => 'M', 'color' => 'Negro', 'stock' => $stock]);
        };
        $camisa = $prod('Camisa', 50000, 20); $jean = $prod('Jean', 120000, 10);
        $pe = (new Persona)->forceFill(['tienda_id' => $t->id, 'razon_social' => 'Ana Fiado', 'telefono' => '3009998877', 'tipo_persona' => 'natural', 'estado' => 1, 'direccion' => 'x', 'documento_id' => Documento::first()->id, 'numero_documento' => '99887766']);
        $pe->save(); $ana = (new Cliente)->forceFill(['tienda_id' => $t->id, 'persona_id' => $pe->id]); $ana->save();

        // Sin caja abierta no se vende
        $this->vender($juan, [[$camisa, 1]], [[$efectivo, 50000]])->assertStatus(422);
        $this->post_($juan, '/cajas/abrir', ['monto_inicial' => 100000]);
        $this->post_($jessica, '/cajas/abrir', ['monto_inicial' => 200000]);
        $enJuan = 100000; $enJessica = 200000;
        $cuadra = function (string $paso) use (&$enJuan, &$enJessica, $juan, $jessica) {
            $this->assertSame([(float) $enJuan, (float) $enJessica], [$this->esperado($juan), $this->esperado($jessica)], "No cuadra después de: $paso");
        };

        // Venta con vuelto: paga con 120.000 algo de 100.000
        $r = $this->vender($juan, [[$camisa, 2]], [[$efectivo, 120000]]); $v1 = $this->venta($r);
        $this->assertSame(20000.0, (float) $r->json('cambio'));
        $enJuan += 100000; $cuadra('venta con vuelto');
        // Pago mixto: solo lo de efectivo va al cajón
        $v2 = $this->venta($this->vender($juan, [[$jean, 1]], [[$nequi, 70000], [$efectivo, 50000]]));
        $enJuan += 50000; $cuadra('pago mixto');
        // Con Nequi no se da vuelto y si no alcanza no se vende
        $this->vender($juan, [[$camisa, 1]], [[$nequi, 60000]])->assertStatus(422);
        $this->vender($juan, [[$camisa, 1]], [[$efectivo, 40000]])->assertStatus(422);
        $this->vender($juan, [[$camisa, 999]], [[$efectivo, 49950000]])->assertStatus(422);
        // Fiado: solo entra lo que pagó. Jessica no tiene permiso de fiar
        $this->vender($jessica, [[$jean, 1]], [[$fiado, 120000]], ['cliente_id' => $ana->id])->assertStatus(422);
        $v3 = $this->venta($this->vender($juan, [[$jean, 1]], [[$efectivo, 20000], [$fiado, 100000]], ['cliente_id' => $ana->id]));
        $enJuan += 20000; $cuadra('fiado');
        // Separado con abono
        $this->post_($juan, '/separados', ['items' => [['variante_id' => $camisa->id, 'cantidad' => 2]], 'cliente_nombre' => 'Luis Separa', 'abono' => 30000, 'metodo_id' => $efectivo->id]);
        $sep = Separado::latest('id')->first();
        $enJuan += 30000; $cuadra('separado');
        // Gasto y retiro
        $this->post_($juan, '/egresos', ['concepto' => 'Bolsas', 'categoria' => array_key_first(Egreso::CATEGORIAS), 'valor' => 15000, 'metodo_pago_id' => $efectivo->id]);
        $enJuan -= 15000; $cuadra('gasto');
        $this->post_($juan, '/cajas/retiro', ['valor' => 40000, 'recibe' => 'La dueña']);
        $enJuan -= 40000; $cuadra('retiro');

        // Jessica: descuento y tarjeta
        $this->venta($this->vender($jessica, [[$camisa, 3]], [[$efectivo, 140000]], ['descuento' => 10000]));
        $enJessica += 140000; $cuadra('venta con descuento');
        $this->venta($this->vender($jessica, [[$camisa, 1]], [[$tarjeta, 50000]])); $cuadra('tarjeta');
        // Recibe el abono de lo que fio Juan
        $this->post_($jessica, "/creditos/cliente/{$ana->id}/abonar", ['monto' => 60000, 'metodo_id' => $efectivo->id]);
        $enJessica += 60000; $cuadra('abono de fiado en la otra caja');
        $this->assertSame(40000.0, Credito::deuda($ana->id));
        $this->actingAs($jessica)->post("/creditos/cliente/{$ana->id}/abonar", ['monto' => 40001, 'metodo_id' => $efectivo->id])->assertSessionHasErrors();
        // Devuelve plata de una venta de Juan: sale de la caja de Jessica
        $it = $v1->items()->first();
        $this->post_($jessica, "/pos/ventas/{$v1->id}/devolucion", ['tipo' => 'reembolso', 'metodo_pago_id' => $efectivo->id, 'cantidades' => [$it->id => 1]]);
        $enJessica -= 50000; $cuadra('devolución de una venta de la otra caja');
        $this->actingAs($jessica)->post("/pos/ventas/{$v1->id}/devolucion", ['tipo' => 'reembolso', 'metodo_pago_id' => $efectivo->id, 'cantidades' => [$it->id => 2]])->assertSessionHasErrors();
        // Termina de pagar el separado de Juan y se entrega: la entrega no vuelve a sumar plata
        $this->post_($jessica, "/separados/{$sep->id}/abonar", ['monto' => 70000, 'metodo_id' => $efectivo->id]);
        $enJessica += 70000; $cuadra('abono de separado en la otra caja');
        $this->post_($jessica, "/separados/{$sep->id}/entregar"); $cuadra('entrega del separado');
        $this->assertSame('entregado', $sep->fresh()->estado);
        // La venta de un separado entregado no se anula por aquí: el cliente ya pagó esos abonos
        $this->actingAs($duena)->post("/pos/ventas/{$sep->fresh()->pos_venta_id}/anular");
        $this->assertSame('pagada', PosVenta::find($sep->fresh()->pos_venta_id)->estado);
        // Venta anulada por la dueña
        $v = $this->venta($this->vender($jessica, [[$camisa, 1]], [[$efectivo, 50000]]));
        $this->actingAs($jessica)->post("/pos/ventas/{$v->id}/anular")->assertForbidden();
        $this->post_($duena, "/pos/ventas/{$v->id}/anular"); $cuadra('venta anulada');
        // Cambio: queda saldo a favor, se usa una parte y esa venta se anula: el cliente no pierde su saldo
        $this->post_($jessica, "/pos/ventas/{$v2->id}/devolucion", ['tipo' => 'cambio', 'cantidades' => [$v2->items()->first()->id => 1]]);
        $nc = Devolucion::where('tipo', 'cambio')->latest('id')->first(); $cuadra('cambio');
        $v = $this->venta($this->vender($jessica, [[$camisa, 1]], [[$saldo, 50000, $nc->codigo]])); $cuadra('compra con saldo a favor');
        $this->assertSame(70000.0, (float) $nc->fresh()->saldo_disponible);
        $this->post_($duena, "/pos/ventas/{$v->id}/anular");
        $this->assertSame(120000.0, (float) $nc->fresh()->saldo_disponible, 'al anular la compra el saldo a favor debe volver al cliente');
        // Lo mismo si se corrige la venta quitando todo
        $v = $this->venta($this->vender($jessica, [[$camisa, 1]], [[$saldo, 50000, $nc->codigo]]));
        $this->post_($duena, "/pos/ventas/{$v->id}/corregir", ['cantidades' => [$v->items()->first()->id => 0], 'motivo' => 'Se digitó por error']);
        $this->assertSame(120000.0, (float) $nc->fresh()->saldo_disponible, 'al corregir la compra el saldo a favor debe volver al cliente');
        $cuadra('fin del día');

        // Inventario contado a mano
        $this->assertSame([13.0, 9.0], [(float) $camisa->fresh()->stock, (float) $jean->fresh()->stock]);
        $this->assertSame([245000, 420000], [$enJuan, $enJessica]);

        // A ciegas: ninguno ve cuánto debe haber, ni la caja del otro
        $cJuan = Caja::where('user_id', $juan->id)->first(); $cJes = Caja::where('user_id', $jessica->id)->first();
        $this->actingAs($juan)->get('/cajas/cerrar')->assertOk()->assertDontSee('245.000');
        $this->actingAs($juan)->get("/cajas/{$cJuan->id}")->assertOk()->assertDontSee('245.000');
        $this->actingAs($jessica)->get("/cajas/{$cJuan->id}")->assertForbidden();

        // Cierre: Juan cuadra; a Jessica le faltan 5.000
        $this->post_($juan, '/cajas/cerrar', ['efectivo_contado' => 245000, 'deja_en_caja' => 100000]);
        $this->post_($jessica, '/cajas/cerrar', ['efectivo_contado' => 415000, 'deja_en_caja' => 200000]);
        $this->assertSame([245000.0, 0.0], [(float) $cJuan->fresh()->efectivo_esperado, (float) $cJuan->fresh()->diferencia]);
        $this->assertSame([420000.0, -5000.0], [(float) $cJes->fresh()->efectivo_esperado, (float) $cJes->fresh()->diferencia]);
        $this->assertSame([0, 1], [CajaEvento::where('caja_id', $cJuan->id)->where('tipo', 'faltante')->count(), CajaEvento::where('caja_id', $cJes->id)->where('tipo', 'faltante')->count()]);
        $this->actingAs($juan)->get("/cajas/{$cJuan->id}/reporte")->assertOk()->assertSee('CUADRA')->assertSee('Gastos pagados con la caja')->assertSee('-15.000')->assertSee('-40.000');
        $this->actingAs($jessica)->get("/cajas/{$cJes->id}/reporte")->assertOk()->assertSee('FALTANTE')->assertSee('5.000');
        $this->actingAs($duena)->get('/cajas')->assertOk()->assertSee('Juand')->assertSee('Jessicad');
        $this->vender($juan, [[$camisa, 1]], [[$efectivo, 50000]])->assertStatus(422);

        // Correcciones de la dueña con la caja cerrada: se recalcula solo esa caja y lo contado no cambia
        $this->post_($duena, '/creditos/abonos/' . CreditoAbono::whereNotNull('caja_id')->latest('id')->first()->id . '/anular');
        $this->assertSame([360000.0, 415000.0, 55000.0], [(float) $cJes->fresh()->efectivo_esperado, (float) $cJes->fresh()->efectivo_contado, (float) $cJes->fresh()->diferencia]);
        $this->assertSame(100000.0, Credito::deuda($ana->id));
        $this->assertSame(0.0, (float) $cJuan->fresh()->diferencia);
        // Al otro día todo sigue abriendo
        $this->travel(1)->days();
        foreach (['/cajas', '/pos/ventas', '/separados', '/creditos', '/egresos', '/reportes', '/inventario', "/cajas/{$cJes->id}", "/creditos/cliente/{$ana->id}"] as $r) $this->actingAs($duena)->get($r)->assertOk();
    }
}
