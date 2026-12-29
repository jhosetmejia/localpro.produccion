<?php
namespace Tests\Feature;

use App\Http\Controllers\creditoController;
use App\Models\{Caja, Cliente, Cotizacion, Credito, CreditoAbono, Devolucion, MetodoPago, Persona, PosVenta, Producto, ProductoVariante, Tienda, User};
use App\Support\TiendaActual;
use Illuminate\Support\Facades\{DB, Hash};
use Tests\TestCase;

class CreditosTest extends TestCase
{
    public function test_creditos_y_cotizacion_a_venta(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $tienda = fn ($n) => tap((new Tienda)->forceFill(['nombre' => "Ferre $n", 'slug' => "ferre-$n", 'codigo' => "FER$n", 'estado' => 'activa', 'tipo_negocio' => 'ferreteria', 'onboarding_completo' => true, 'departamento' => 'Nariño', 'ciudad' => 'Pasto', 'telefono' => '3000000000', 'pais' => 'CO']))->save();
        $t = $tienda(1); $t2 = $tienda(2);
        $u = fn ($n, $tid, $rol) => tap(tap((new User)->forceFill(['name' => $n, 'email' => strtolower($n) . '@x.co', 'password' => Hash::make('secreto123'), 'tienda_id' => $tid]))->save())->assignRole($rol);
        $dueno = $u('Duena', $t->id, 'dueno'); $vend = $u('Vende', $t->id, 'vendedor'); $otro = $u('Otro', $t2->id, 'dueno');
        TiendaActual::set($t->id);
        $ef = MetodoPago::firstOrCreate(['nombre' => 'Efectivo'], ['es_efectivo' => true, 'activo' => true]);
        $prod = function ($n, $precio, $stock, $und = 'und') use ($t) {
            $p = (new Producto)->forceFill(['tienda_id' => $t->id, 'nombre' => $n, 'codigo' => 'C' . md5($n), 'precio_venta' => $precio, 'estado' => 1, 'controla_inventario' => 1, 'unidad' => $und]); $p->save();
            $v = (new ProductoVariante)->forceFill(['tienda_id' => $t->id, 'producto_id' => $p->id, 'stock' => $stock, 'estado' => 1, 'codigo_barras' => 'B' . $p->id]); $v->save();
            return $v;
        };
        $cem = $prod('Cemento', 30000, 50); $cable = $prod('Cable', 2000, 100, 'm');
        $per = Persona::create(['razon_social' => 'Maestro Luis', 'direccion' => '', 'telefono' => '3101112233', 'tipo_persona' => 'natural', 'documento_id' => DB::table('documentos')->value('id') ?? DB::table('documentos')->insertGetId(['tipo_documento' => 'CC', 'created_at' => now()]), 'numero_documento' => '123']);
        $cli = $per->cliente()->create(['persona_id' => $per->id]);
        $caja = Caja::create(['user_id' => $dueno->id, 'abierta_en' => now(), 'monto_inicial' => 10000, 'estado' => 'abierta']);
        $cajaV = Caja::create(['user_id' => $vend->id, 'abierta_en' => now(), 'monto_inicial' => 0, 'estado' => 'abierta']);
        $fi = MetodoPago::fiado();
        $this->assertSame('1', $fi->fresh()->medio_dian);

        // Pantalla de la caja: el dueño ve "Fiar", el vendedor no
        $this->actingAs($dueno)->get('/pos')->assertOk()->assertSee('Fiar lo que falta');
        $this->actingAs($vend)->get('/pos')->assertOk()->assertDontSee('Fiar lo que falta (a crédito)</button>', false);
        $venta = fn ($user, $d) => $this->actingAs($user)->postJson('/pos/ventas', $d);
        $base = ['items' => [['variante_id' => $cem->id, 'cantidad' => 10]], 'cliente_id' => $cli->id, 'cliente_nombre' => 'Maestro Luis', 'credito_dias' => 15];

        $venta($vend, $base + ['pagos' => [['metodo_id' => $fi->id, 'monto' => 300000]]])->assertStatus(422);
        $venta($dueno, ['cliente_id' => null] + $base + ['pagos' => [['metodo_id' => $fi->id, 'monto' => 300000]]])->assertStatus(422)->assertJsonValidationErrors('cliente_id');
        $venta($dueno, $base + ['pagos' => [['metodo_id' => $ef->id, 'monto' => 100000], ['metodo_id' => $fi->id, 'monto' => 250000]]])->assertStatus(422);
        $this->assertSame(50.0, (float) $cem->fresh()->stock);

        // Paga 100.000 y queda debiendo 200.000
        $venta($dueno, $base + ['pagos' => [['metodo_id' => $ef->id, 'monto' => 100000], ['metodo_id' => $fi->id, 'monto' => 200000]]])->assertOk();
        $c1 = Credito::latest('id')->first();
        $this->assertSame([200000.0, 'activo', today()->addDays(15)->toDateString()], [$c1->saldo, $c1->estado, $c1->vence_en->toDateString()]);
        $this->assertSame(40.0, (float) $cem->fresh()->stock);
        $this->assertSame(110000.0, $caja->efectivoEsperado(), 'lo fiado no cuenta como efectivo');
        $this->assertSame(100000.0, (float) $caja->totalesPorMetodo()->sum('total'));
        $this->actingAs($dueno)->get('/pos/ventas/' . $c1->pos_venta_id . '/ticket')->assertOk()->assertSee('VENTA A CRÉDITO')->assertSee('Firma del cliente');
        $this->actingAs($dueno)->get('/pos/ventas/' . $c1->pos_venta_id . '/corregir')->assertOk()->assertSee('quedó fiada');
        $this->actingAs($dueno)->get('/pos/ventas/' . $c1->pos_venta_id . '/devolucion')->assertOk()->assertSee('Esta venta está fiada');

        // Otra compra toda fiada (60.000)
        $venta($dueno, ['items' => [['variante_id' => $cem->id, 'cantidad' => 2]]] + $base + ['pagos' => [['metodo_id' => $fi->id, 'monto' => 60000]]])->assertOk();
        $c2 = Credito::latest('id')->first();
        $this->assertSame(['CR-000001', 'CR-000002'], [$c1->numero, $c2->numero]);
        $this->assertSame(260000.0, Credito::deuda($cli->id));

        // Abono de 210.000: primero la más vieja. Lo recibe el vendedor en SU caja
        $this->actingAs($vend)->get('/creditos')->assertOk()->assertSee('Maestro Luis');
        $this->actingAs($vend)->get('/creditos?ver=vencidos&q=luis')->assertOk()->assertDontSee('Maestro Luis');
        $this->actingAs($vend)->get('/creditos?ver=aldia&q=luis')->assertOk()->assertSee('Maestro Luis');
        $this->actingAs($vend)->post("/creditos/cliente/{$cli->id}/abonar", ['monto' => 300000, 'metodo_id' => $ef->id])->assertSessionHasErrors('monto');
        $this->actingAs($vend)->post("/creditos/cliente/{$cli->id}/abonar", ['monto' => 1000, 'metodo_id' => $fi->id])->assertSessionHasErrors();
        $this->actingAs($vend)->post("/creditos/cliente/{$cli->id}/abonar", ['monto' => 210000, 'metodo_id' => $ef->id])->assertSessionHas('success');
        $this->assertSame(['pagado', 0.0, 'activo', 50000.0], [$c1->fresh()->estado, $c1->fresh()->saldo, $c2->fresh()->estado, $c2->fresh()->saldo]);
        $this->assertSame(210000.0, $cajaV->efectivoEsperado());
        $this->assertSame(210000.0, Caja::entroPorCaja([$cajaV->id])[$cajaV->id]);
        $this->assertTrue($cajaV->movimientos()->contains('tipo', 'Abono de crédito'));
        $a1 = CreditoAbono::latest('id')->first();
        $this->assertSame(50000.0, $a1->saldo_despues);
        $this->actingAs($dueno)->get('/creditos/cliente/' . $cli->id)->assertOk()->assertSee('Anular abono')->assertSee('Cemento');
        $this->actingAs($vend)->get('/creditos/cliente/' . $cli->id)->assertOk()->assertDontSee('data-peligro');
        $this->actingAs($dueno)->get('/creditos/abonos/' . $a1->id . '/recibo')->assertOk()->assertSee('QUEDA DEBIENDO');
        $this->actingAs($dueno)->get('/cajas/' . $cajaV->id)->assertOk()->assertSee('Abono de crédito');

        // Cierre de la caja del vendedor y anulación después: el cierre se recalcula y la deuda vuelve
        $this->actingAs($dueno)->post("/cajas/{$cajaV->id}/cerrar", ['efectivo_contado' => 0]);
        $cajaV->update(['estado' => 'cerrada', 'efectivo_esperado' => 210000, 'efectivo_contado' => 0, 'diferencia' => -210000]);
        $this->actingAs($vend)->post("/creditos/abonos/{$a1->id}/anular")->assertForbidden();
        $this->actingAs($dueno)->post("/creditos/abonos/{$a1->id}/anular")->assertSessionHas('success');
        $this->actingAs($dueno)->post("/creditos/abonos/{$a1->id}/anular")->assertSessionHasErrors();
        $this->assertSame(260000.0, Credito::deuda($cli->id));
        $this->assertSame([0.0, 0.0], [(float) $cajaV->fresh()->efectivo_esperado, (float) $cajaV->fresh()->diferencia]);

        // Devolución de 1 bulto de la compra 2: baja la deuda, no sale plata de la caja aunque pidan reembolso
        $v2 = PosVenta::with('items')->find($c2->pos_venta_id);
        $antes = $caja->efectivoEsperado();
        $this->actingAs($dueno)->post("/pos/ventas/{$v2->id}/devolucion", ['tipo' => 'reembolso', 'metodo_pago_id' => $ef->id, 'cantidades' => [$v2->items[0]->id => 1]])->assertRedirect();
        $dev = Devolucion::latest('id')->first();
        $this->assertSame(['cambio', 0.0, 30000.0, $antes], [$dev->tipo, (float) $dev->saldo_disponible, $c2->fresh()->saldo, $caja->efectivoEsperado()]);
        $this->actingAs($dueno)->get('/devoluciones/' . $dev->id)->assertOk()->assertSee('Se descontó de su deuda');
        $this->assertNotNull(\App\Http\Controllers\devolucionController::bloqueoAnular($dev));

        // Anular: con abonos no; sin abonos sí, y la deuda desaparece
        $this->actingAs($dueno)->post("/pos/ventas/{$v2->id}/anular")->assertStatus(422);
        $this->actingAs($dueno)->post("/pos/ventas/{$c1->pos_venta_id}/anular")->assertRedirect();
        $this->assertSame('anulado', $c1->fresh()->estado);
        $this->assertSame(30000.0, Credito::deuda($cli->id));

        // Enlace del cliente: firmado sí, sin firma no
        $this->get(creditoController::urlPublica($cli))->assertOk()->assertSee('Maestro')->assertSee('30.000');
        $this->get('/mi-cuenta/' . $cli->id)->assertForbidden();
        // Otro negocio no ve nada
        TiendaActual::set($t2->id);
        $this->actingAs($otro)->get('/creditos')->assertOk()->assertDontSee('Maestro');
        $this->actingAs($otro)->get('/creditos/cliente/' . $cli->id)->assertNotFound();
        $this->actingAs($otro)->get('/creditos/abonos/' . $a1->id . '/recibo')->assertNotFound();
        TiendaActual::set($t->id);

        // ===== Cotización → venta =====
        $cot = fn ($items, $extra = []) => tap(Cotizacion::create($extra + ['numero' => Cotizacion::siguienteNumero(), 'cliente_id' => $cli->id, 'cliente_nombre' => 'Maestro Luis', 'fecha' => today(), 'estado' => 'pendiente', 'subtotal' => 1, 'total' => 1, 'user_id' => $dueno->id]), fn ($c) => $c->items()->createMany($items));
        $q = $cot([
            ['producto_id' => $cem->producto_id, 'descripcion' => 'Cemento', 'cantidad' => 5, 'precio' => 27000, 'subtotal' => 135000, 'orden' => 0],
            ['producto_id' => $cable->producto_id, 'descripcion' => 'Cable', 'cantidad' => 2.5, 'precio' => 2000, 'subtotal' => 5000, 'orden' => 1],
            ['producto_id' => null, 'descripcion' => 'Flete', 'cantidad' => 1, 'precio' => 20000, 'subtotal' => 20000, 'orden' => 2],
        ]);
        $this->actingAs($dueno)->get('/cotizaciones/' . $q->id)->assertOk()->assertSee('Pasar a venta');
        $this->actingAs($dueno)->get("/cotizaciones/{$q->id}/vender")->assertRedirect(route('pos.index', ['cotizacion' => $q->id]));
        $this->actingAs($dueno)->get('/pos?cotizacion=' . $q->id)->assertOk()->assertSee($q->numero)->assertSee('Flete (no es un producto de su inventario)');
        $this->actingAs($otro)->get("/cotizaciones/{$q->id}/vender")->assertNotFound();
        $dq = ['cotizacion_id' => $q->id, 'cliente_id' => $cli->id, 'items' => [['variante_id' => $cem->id, 'cantidad' => 5], ['variante_id' => $cable->id, 'cantidad' => 2.5]]];
        $venta($dueno, $dq + ['pagos' => [['metodo_id' => $ef->id, 'monto' => 140000]]])->assertOk()->assertJson(['total' => 140000]);
        $q->refresh();
        $this->assertSame('aceptada', $q->estado); $this->assertNotNull($q->pos_venta_id);
        $venta($dueno, $dq + ['pagos' => [['metodo_id' => $ef->id, 'monto' => 140000]]])->assertStatus(422);
        $this->actingAs($dueno)->get('/cotizaciones/' . $q->id)->assertOk()->assertSee('Ver la venta')->assertDontSee('Pasar a venta');
        $this->actingAs($dueno)->post("/pos/ventas/{$q->pos_venta_id}/anular")->assertRedirect();
        $this->assertNull($q->fresh()->pos_venta_id);

        // Un cajero con tope de descuento no se lo salta con una cotización barata
        $cajaV2 = Caja::create(['user_id' => $vend->id, 'abierta_en' => now(), 'monto_inicial' => 0, 'estado' => 'abierta']);
        \App\Models\Ajuste::guardar('t' . $t->id . '_caja_tope_desc', '5');
        $barata = $cot([['producto_id' => $cem->producto_id, 'descripcion' => 'Cemento', 'cantidad' => 1, 'precio' => 1000, 'subtotal' => 1000, 'orden' => 0]]);
        $venta($vend, ['cotizacion_id' => $barata->id, 'items' => [['variante_id' => $cem->id, 'cantidad' => 1]], 'pagos' => [['metodo_id' => $ef->id, 'monto' => 1000]]])->assertStatus(422);

        // Menú y permiso del vendedor
        $this->actingAs($dueno)->get('/negocio/menu')->assertOk()->assertSee('Créditos (fiados)');
        $this->actingAs($dueno)->get("/users/{$vend->id}/permisos")->assertOk()->assertSee('Vender a crédito (fiar)');
        $vend->givePermissionTo('usar-creditos');
        $venta($vend->fresh(), ['items' => [['variante_id' => $cem->id, 'cantidad' => 1]], 'cliente_id' => $cli->id, 'pagos' => [['metodo_id' => $fi->id, 'monto' => 30000]]])->assertOk();

        // Mía conoce el módulo
        $this->assertStringContainsString('Fiar lo que falta (a crédito)', \App\Support\MiaGuia::para('como fio a un cliente'));
        $this->assertStringContainsString('Pasar a venta', \App\Support\MiaGuia::para('como paso una cotizacion a venta'));
        // Página de ferreterías, panel de Mía y Vende más
        $this->get('/ferreterias?asesor=LCP-00001')->assertOk()->assertSee('r/LCP-00001?tipo=ferreteria', false);
        $this->get('/ferreterias?asesor="><script>')->assertOk()->assertDontSee('"><script>', false);
        $jefe = $u('Jefe', null, 'dueno'); $jefe->forceFill(['es_superadmin' => true])->save();
        $this->actingAs($jefe)->get('/admin/asistente')->assertOk()->assertSee('Publicidad para ferreterías')->assertSee('2 videos y 5 imágenes');
        $this->assertStringContainsString('/ferreterias', \App\Http\Controllers\AsistenteController::baseConocimiento());
        foreach (config('material.ferreterias.imagenes') as $i) $this->assertFileExists(public_path("img/ferreterias/{$i[0]}.jpg"));
        foreach (config('material.ferreterias.videos') as $i) $this->assertFileExists(public_path("videos/ferreterias/{$i[0]}.mp4"));
        $a = (new \App\Models\Asesor)->forceFill(['codigo' => 'LCP-09999', 'nombre' => 'Ana', 'pais' => 'CO']);
        $e = collect(\App\Http\Controllers\asesorVenderController::estados($a))->firstWhere('clave', 'ferreteria');
        $this->assertStringContainsString('tipo=ferreteria', $e['enlace']);
        TiendaActual::set($t->id);
        // Migración: registro a medias se deja quieto; funeraria ya registrada empieza sin Créditos; ferretería lo ve
        $med = $tienda(7); $fun = $tienda(8);
        DB::table('tiendas')->where('id', $med->id)->update(['tipo_negocio' => 'funeraria', 'menu_oculto' => null, 'onboarding_completo' => 0]);
        DB::table('tiendas')->where('id', $fun->id)->update(['tipo_negocio' => 'funeraria', 'menu_oculto' => null]);
        (require database_path('migrations/2026_12_29_170000_creditos_fiados.php'))->up();
        $this->assertNull(DB::table('tiendas')->where('id', $med->id)->value('menu_oculto'), 'registro a medias');
        $this->assertSame(['creditos'], json_decode(DB::table('tiendas')->where('id', $fun->id)->value('menu_oculto'), true));
        $this->assertNull(DB::table('tiendas')->where('id', $t->id)->value('menu_oculto'));
        // Vencidos
        Credito::where('estado', 'activo')->update(['vence_en' => today()->subDays(3)]);
        $this->actingAs($dueno)->get('/creditos?ver=vencidos')->assertOk()->assertSee('Vencido hace 3 d');
    }
}
