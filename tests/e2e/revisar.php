<?php
use App\Models\{Caja, PosVenta, PosVentaCorreccion, ProductoVariante, Separado, Tienda};
$t = Tienda::where('nombre', 'Tienda E2E')->first(); $malo = 0;
$ok = function ($q, $si) use (&$malo) { echo ($si ? 'BIEN ' : '::error::MAL ') . $q . "\n"; if (!$si) $malo++; };
App\Support\TiendaActual::como($t->id, function () use ($ok) {
    foreach (['Android', 'Computador', 'iPhone'] as $n) {
        $v = PosVenta::where('cliente_nombre', "Cliente $n")->first(); $s = Separado::with('abonos', 'items')->where('cliente_nombre', "Cliente $n")->get();
        $ok("$n: un solo separado", $s->count() === 1); if (!$s->count()) continue; $s = $s->first(); $c = $v->caja; $a = $s->abonos->first();
        $ok("$n: venta anulada", $v->estado === 'anulada');
        $ok("$n: fecha del separado = venta ({$s->created_at})", $s->created_at->eq($v->created_at));
        $ok("$n: abono con la misma fecha y caja", $a && $a->created_at->eq($v->created_at) && (int) $a->caja_id === (int) $c->id);
        $ok("$n: total 100.000, abonado 20.000, saldo 80.000", $s->total == 100000 && $s->abonado == 20000 && $s->saldo == 80000 && $a->saldo_despues == 80000);
        $ok("$n: caja cuadrada (esperado {$c->efectivo_esperado}, dif {$c->diferencia}, ventas {$c->total_ventas})", $c->efectivo_esperado == 70000 && $c->diferencia == 0 && $c->total_ventas == 0 && $c->efectivoEsperado() == 70000);
        $ok("$n: teléfono y plazo", $s->cliente_telefono === '3001234567' && $s->vence_en->isSameDay($v->created_at->copy()->addDays(30)));
    }
    foreach (['Android', 'Computador', 'iPhone'] as $n) {
        $s = Separado::with('abonos')->where('cliente_nombre', "Anular $n")->first(); $a = $s->abonos->first(); $c = Caja::find($a->caja_id);
        $ok("$n: abono anulado, abonado {$s->abonado}, caja esperado {$c->efectivo_esperado} dif {$c->diferencia}", $a->anulado && $s->abonado == 0 && $c->efectivo_esperado == 10000 && $c->diferencia == 0);
    }
    $v = PosVenta::where('cliente_nombre', 'Cliente Precio')->first();
    $ok("Corregir precio sigue igual (total {$v->total})", $v->total == 110000 && $v->estado === 'pagada');
    $e = ProductoVariante::whereHas('producto', fn ($q) => $q->where('nombre', 'Camiseta E2E'))->first()->stock;
    $ok("Existencia 16 (hay $e)", (float) $e === 16.0);
    $ok('Separados con números distintos', Separado::where('cliente_nombre', 'like', 'Cliente%')->pluck('numero')->unique()->count() === 3);
});
exit($malo ? 1 : 0);
