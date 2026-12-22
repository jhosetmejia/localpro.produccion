<?php
// Una caja de hace 3 días, ya cerrada, por cada equipo: venta 120.000 - 20.000 = 100.000 en efectivo, pero en la caja solo había 50.000 + 20.000
use App\Models\{Caja, MetodoPago, PosVenta, ProductoVariante, Tienda, User};
$u = User::where('email', 'dueno-e2e@prueba.localproo.com')->first(); auth()->login($u);
$t = Tienda::where('nombre', 'Tienda E2E')->first();
App\Support\TiendaActual::como($t->id, function () use ($u, $t) {
    $v = ProductoVariante::whereHas('producto', fn ($q) => $q->where('nombre', 'Camiseta E2E'))->first();
    $ef = MetodoPago::where('es_efectivo', true)->first();
    foreach (['Android', 'Computador', 'iPhone', 'Precio'] as $k => $n) {
        $f = now()->subDays(3 + $k)->setTime(15, 30);
        $c = Caja::create(['user_id' => $u->id, 'abierta_en' => $f->copy()->setTime(8, 0), 'monto_inicial' => 50000, 'estado' => 'abierta']);
        $s = PosVenta::create(['numero' => $t->fresh()->siguienteNumeroPos(), 'tipo_doc' => 'tiquete', 'caja_id' => $c->id, 'user_id' => $u->id, 'cliente_nombre' => 'Cliente ' . $n, 'subtotal' => 120000, 'descuento' => 20000, 'total' => 100000, 'cambio' => 0, 'estado' => 'pagada']);
        $s->forceFill(['created_at' => $f, 'updated_at' => $f])->save();
        $s->items()->create(['producto_variante_id' => $v->id, 'descripcion' => 'Camiseta E2E', 'talla' => 'M', 'color' => 'NEGRO', 'cantidad' => 1, 'precio' => 120000, 'costo' => 50000, 'subtotal' => 120000]);
        $v->moverStock(-1, 'venta', $s->numero);
        $s->pagos()->create(['metodo_pago_id' => $ef->id, 'monto' => 100000]);
        $c->update(['estado' => 'cerrada', 'cerrada_en' => $f->copy()->setTime(19, 0), 'total_ventas' => 100000, 'efectivo_esperado' => $c->efectivoEsperado(), 'efectivo_contado' => 70000, 'diferencia' => 70000 - $c->efectivoEsperado()]);
    }
    // Separado cancelado con abono en efectivo que nunca entró: la caja se cerró con 10.000 y faltan 50.000
    foreach (['Android', 'Computador', 'iPhone'] as $k => $n) {
        $f = now()->subDays(10 + $k)->setTime(18, 51);
        $c = Caja::create(['user_id' => $u->id, 'abierta_en' => $f->copy()->setTime(14, 48), 'monto_inicial' => 10000, 'estado' => 'abierta']);
        $s = App\Models\Separado::create(['numero' => 'SEP-9' . $k, 'cliente_nombre' => 'Anular ' . $n, 'user_id' => $u->id, 'total' => 100000, 'abonado' => 50000, 'estado' => 'cancelado', 'cancelado_en' => $f, 'motivo_cancelacion' => ' · Los abonos ($50.000) no se devolvieron']);
        App\Models\SeparadoAbono::create(['separado_id' => $s->id, 'numero' => 'AB-9' . $k, 'caja_id' => $c->id, 'user_id' => $u->id, 'metodo_pago_id' => $ef->id, 'monto' => 50000, 'saldo_despues' => 50000, 'nota' => 'Abono inicial']);
        $c->update(['estado' => 'cerrada', 'cerrada_en' => $f->copy()->setTime(20, 0), 'total_ventas' => 0, 'efectivo_esperado' => $c->efectivoEsperado(), 'efectivo_contado' => 10000, 'diferencia' => 10000 - $c->efectivoEsperado()]);
    }
    // Venta con devolución registrada por error: saldo a favor (Dev) o dinero en efectivo con la caja ya cerrada (Reem); y una con el saldo ya usado
    $gorra = ProductoVariante::whereHas('producto', fn ($q) => $q->where('nombre', 'Gorra E2E'))->first();
    foreach (['Dev Android' => 'cambio', 'Dev Computador' => 'cambio', 'Dev iPhone' => 'cambio', 'Reem Android' => 'reembolso', 'Usada' => 'cambio'] as $n => $tipo) {
        $f = now()->subDays(20)->setTime(18, 40);
        $c = Caja::create(['user_id' => $u->id, 'abierta_en' => $f->copy()->setTime(8, 0), 'monto_inicial' => 10000, 'estado' => 'abierta']);
        $s = PosVenta::create(['numero' => $t->fresh()->siguienteNumeroPos(), 'tipo_doc' => 'tiquete', 'caja_id' => $c->id, 'user_id' => $u->id, 'cliente_nombre' => $n, 'subtotal' => 20000, 'descuento' => 0, 'total' => 20000, 'cambio' => 0, 'estado' => 'pagada']);
        $it = $s->items()->create(['producto_variante_id' => $gorra->id, 'descripcion' => 'Gorra E2E', 'cantidad' => 1, 'precio' => 20000, 'costo' => 5000, 'subtotal' => 20000]);
        $gorra->moverStock(-1, 'venta', $s->numero);
        $s->pagos()->create(['metodo_pago_id' => $ef->id, 'monto' => 20000]);
        $d = App\Models\Devolucion::create(['codigo' => $t->fresh()->siguienteNumeroNc(), 'pos_venta_id' => $s->id, 'caja_id' => $c->id, 'user_id' => $u->id, 'tipo' => $tipo, 'metodo_pago_id' => $tipo === 'reembolso' ? $ef->id : null, 'total' => 20000, 'saldo_disponible' => $n === 'Usada' ? 5000 : ($tipo === 'cambio' ? 20000 : 0)]);
        $d->items()->create(['pos_venta_item_id' => $it->id, 'producto_variante_id' => $gorra->id, 'cantidad' => 1, 'precio' => 20000, 'subtotal' => 20000]);
        $gorra->moverStock(1, 'devolucion', $d->codigo);
        $c->update(['estado' => 'cerrada', 'cerrada_en' => $f->copy()->setTime(20, 0), 'total_ventas' => 20000, 'efectivo_esperado' => $c->efectivoEsperado(), 'efectivo_contado' => 30000, 'diferencia' => 30000 - $c->efectivoEsperado()]);
    }
    echo 'Existencia después de sembrar: ' . $v->fresh()->stock . "\n";
});
