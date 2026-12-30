<?php

/**
 * Dos vendedores EN EL MISMO INSTANTE en dos cajas (lo corre GitHub con un servidor de varios procesos y MySQL).
 * Los ensayos de tests/Feature van uno tras otro; aquí las peticiones se cruzan de verdad: última prenda, números repetidos,
 * el mismo separado cancelado o entregado dos veces y ventas mientras se cierra la caja.
 * Uso: php tests/ensayos/dos-cajas.php http://127.0.0.1:8000   (solo con APP_ENV=testing)
 */

use App\Models\{Caja, Cliente, Credito, CreditoAbono, Documento, MetodoPago, Persona, Plan, PosVenta, Producto, ProductoVariante, Separado, SeparadoAbono, Tienda, User};
use App\Support\TiendaActual;

require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!app()->environment('testing')) exit("Solo se corre en ensayos.\n");
$BASE = $argv[1];

$fallas = [];
function ver(bool $bien, string $que): void { global $fallas; echo ($bien ? '  ok    ' : '  FALLA ') . $que . "\n"; if (!$bien) $fallas[] = $que; }

// ---------- El negocio ----------
$clave = 'secreto123'; $x = substr(uniqid(), -6);
$t = (new Tienda)->forceFill(['nombre' => "Dos Cajas $x", 'slug' => "dos-cajas-$x", 'codigo' => 'D' . strtoupper($x), 'estado' => 'activa', 'tipo_negocio' => 'ropa', 'onboarding_completo' => true, 'departamento' => 'Nariño', 'ciudad' => 'Pasto', 'telefono' => '3000000000', 'pais' => 'CO', 'plan_id' => Plan::where('nombre', 'Anual')->first()->id, 'plan_vence' => today()->addYear(), 'cliente_obligatorio' => false]);
$t->save();
TiendaActual::set($t->id);
$us = [];
foreach (['juan', 'jessica'] as $n) {
    $u = (new User)->forceFill(['name' => ucfirst($n), 'email' => "$n@$x.co", 'password' => bcrypt($clave), 'tienda_id' => $t->id]);
    $u->save(); $u->assignRole('vendedor'); $u->givePermissionTo('usar-creditos', 'devolver-venta');
    $us[$n] = $u;
}
$ef = MetodoPago::firstOrCreate(['nombre' => 'Efectivo'], ['es_efectivo' => true, 'activo' => true, 'orden' => 1]);
$fiado = MetodoPago::fiado();
$prod = function (string $n, int $stock) use ($t, $x) {
    $p = (new Producto)->forceFill(['tienda_id' => $t->id, 'nombre' => $n, 'codigo' => "$x-$n", 'precio_venta' => 10000, 'estado' => 1, 'controla_inventario' => true]);
    $p->save();
    return ProductoVariante::create(['producto_id' => $p->id, 'talla' => 'M', 'color' => 'Azul', 'stock' => $stock]);
};
$a = $prod('A', 500); $b = $prod('B', 500);
$pe = (new Persona)->forceFill(['tienda_id' => $t->id, 'razon_social' => 'Ana', 'telefono' => '3001234567', 'tipo_persona' => 'natural', 'estado' => 1, 'direccion' => 'x', 'documento_id' => Documento::first()->id, 'numero_documento' => "D$x"]);
$pe->save(); $ana = (new Cliente)->forceFill(['tienda_id' => $t->id, 'persona_id' => $pe->id]); $ana->save();

// ---------- Dos celulares, cada uno con su sesión ----------
$token = [];
function pedido(string $quien, string $metodo, string $ruta, ?array $d = null, bool $json = false)
{
    global $BASE, $token;
    $c = curl_init($BASE . $ruta);
    $cab = $json ? ['Content-Type: application/json', 'Accept: application/json', 'X-CSRF-TOKEN: ' . ($token[$quien] ?? '')] : [];
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => "/tmp/galleta-$quien", CURLOPT_COOKIEJAR => "/tmp/galleta-$quien", CURLOPT_HTTPHEADER => $cab, CURLOPT_TIMEOUT => 60, CURLOPT_CUSTOMREQUEST => $metodo]);
    if ($d !== null) curl_setopt($c, CURLOPT_POSTFIELDS, $json ? json_encode($d) : http_build_query($d + ['_token' => $token[$quien] ?? '']));
    return $c;
}
function uno($c): array { $r = curl_exec($c); $s = curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c); return [$s, $r]; }
/** Lanza todo a la vez y espera: [clave => [código, cuerpo]] */
function juntos(array $cs): array
{
    global $malas;
    $m = curl_multi_init(); foreach ($cs as $c) curl_multi_add_handle($m, $c);
    do { curl_multi_exec($m, $vivos); curl_multi_select($m, 0.05); } while ($vivos);
    $out = [];
    foreach ($cs as $k => $c) {
        $out[$k] = [curl_getinfo($c, CURLINFO_HTTP_CODE), curl_multi_getcontent($c)];
        if ($out[$k][0] >= 500 || $out[$k][0] === 0) $malas[] = $out[$k][0] . ' ' . mb_substr(preg_match('/<title>(.*?)<\/title>/s', $out[$k][1], $z) ? $z[1] : strip_tags($out[$k][1]), 0, 220);
        curl_multi_remove_handle($m, $c); curl_close($c);
    }
    return $out;
}
$malas = [];
foreach ($us as $n => $u) {
    @unlink("/tmp/galleta-$n");
    preg_match('/name="_token"[^>]*value="([^"]+)"/', uno(pedido($n, 'GET', '/login'))[1], $z); $token[$n] = $z[1] ?? '';
    uno(pedido($n, 'POST', '/login', ['email' => $u->email, 'password' => $clave]));
    preg_match('/name="csrf-token" content="([^"]+)"/', uno(pedido($n, 'GET', '/cajas/abrir'))[1], $z); $token[$n] = $z[1] ?? '';
}
juntos(['juan' => pedido('juan', 'POST', '/cajas/abrir', ['monto_inicial' => 100000]), 'jessica' => pedido('jessica', 'POST', '/cajas/abrir', ['monto_inicial' => 200000])]);
$caja = fn ($n) => Caja::where('user_id', $us[$n]->id)->latest('id')->first();
ver((bool) $caja('juan') && (bool) $caja('jessica'), 'cada uno abrió su caja');
if ($fallas) { print_r($malas); exit(1); }
$debe = ['juan' => 100000, 'jessica' => 200000]; // la cuenta a mano
$vender = fn ($n, $items, $pagos = null, $mas = []) => pedido($n, 'POST', '/pos/ventas', ['items' => array_map(fn ($i) => ['variante_id' => $i[0]->id, 'cantidad' => $i[1]], $items),
    'pagos' => $pagos ?? [['metodo_id' => $ef->id, 'monto' => array_sum(array_column($items, 1)) * 10000]]] + $mas, true);

@mkdir('/tmp/pantallas'); file_put_contents('/tmp/pantallas/pos.html', uno(pedido('juan', 'GET', '/pos'))[1]); // para probarla en el navegador

echo "1. La última prenda, los dos a la vez (10 veces)\n";
$dobles = 0; $ninguna = 0;
for ($k = 0; $k < 10; $k++) {
    $u1 = $prod("U$k", 1);
    $r = juntos(['juan' => $vender('juan', [[$u1, 1]]), 'jessica' => $vender('jessica', [[$u1, 1]])]);
    $si = array_keys(array_filter($r, fn ($q) => $q[0] === 200));
    foreach ($si as $n) $debe[$n] += 10000;
    if (count($si) > 1 || $u1->fresh()->stock < 0) $dobles++; if (!$si) $ninguna++;
}
ver(!$dobles, 'nunca se vendió dos veces la misma prenda'); ver(!$ninguna, 'siempre la alcanzó a vender uno');

echo "2. Ventas cruzadas al tiempo (15 rondas de 4)\n";
$n200 = 0; $sa = $a->fresh()->stock; $sb = $b->fresh()->stock;
for ($k = 0; $k < 15; $k++) {
    $r = juntos(['juan' => $vender('juan', [[$a, 1], [$b, 1]]), 'jessica' => $vender('jessica', [[$b, 1], [$a, 1]]), 'juan2' => $vender('juan', [[$b, 1]]), 'jessica2' => $vender('jessica', [[$a, 1]])]);
    foreach ($r as $q => $z) if ($z[0] === 200) { $n200++; $debe[rtrim($q, '2')] += str_ends_with($q, '2') ? 10000 : 20000; }
}
ver($n200 === 60, "entraron las 60 ventas ($n200)");
ver($sa - $a->fresh()->stock == 45 && $sb - $b->fresh()->stock == 45, 'el inventario bajó exacto');
$nums = PosVenta::pluck('numero'); ver($nums->count() === $nums->unique()->count(), 'ningún número de venta repetido');

echo "3. Separados y ventas del mismo producto a la vez, y abonos a la vez (12 rondas)\n";
$ok = 0;
for ($k = 0; $k < 12; $k++) {
    $antes = Separado::count();
    $r = juntos(['juan' => pedido('juan', 'POST', '/separados', ['items' => [['variante_id' => $a->id, 'cantidad' => 1]], 'cliente_nombre' => "Cliente $k", 'abono' => 4000, 'metodo_id' => $ef->id]), 'jessica' => $vender('jessica', [[$a, 1]])]);
    if (Separado::count() === $antes + 1) { $ok++; $debe['juan'] += 4000; }
    if ($r['jessica'][0] === 200) { $ok++; $debe['jessica'] += 10000; }
}
ver($ok === 24, "entraron los 12 separados y las 12 ventas ($ok de 24)");
$seps = Separado::orderBy('id')->get(); $antes = SeparadoAbono::count(); $n = 0;
for ($k = 0; $k + 1 < $seps->count(); $k += 2) {
    juntos(['juan' => pedido('juan', 'POST', "/separados/{$seps[$k]->id}/abonar", ['monto' => 1000, 'metodo_id' => $ef->id]), 'jessica' => pedido('jessica', 'POST', "/separados/{$seps[$k + 1]->id}/abonar", ['monto' => 1000, 'metodo_id' => $ef->id])]);
    if ($seps[$k]->fresh()->abonado == 5000) { $n++; $debe['juan'] += 1000; } if ($seps[$k + 1]->fresh()->abonado == 5000) { $n++; $debe['jessica'] += 1000; }
}
ver($n === $seps->count() && SeparadoAbono::count() - $antes === $n, "entraron todos los abonos ($n de {$seps->count()})");

echo "4. El mismo separado cancelado con devolución por los dos a la vez\n";
$mal = 0;
foreach ($seps->take(5) as $s) {
    $st = $a->fresh()->stock;
    juntos(['juan' => pedido('juan', 'POST', "/separados/{$s->id}/cancelar", ['devolver' => 1, 'metodo_id' => $ef->id]), 'jessica' => pedido('jessica', 'POST', "/separados/{$s->id}/cancelar", ['devolver' => 1, 'metodo_id' => $ef->id])]);
    $dev = SeparadoAbono::where('separado_id', $s->id)->where('monto', '<', 0)->get();
    foreach ($dev as $d) $debe[$d->user_id === $us['juan']->id ? 'juan' : 'jessica'] -= 5000;
    if ($dev->count() !== 1 || $a->fresh()->stock - $st != 1) $mal++;
}
ver(!$mal, 'la plata y la prenda volvieron una sola vez');

echo "5. El mismo separado entregado por los dos a la vez\n";
$mal = 0;
foreach ($seps->slice(5, 5) as $s) {
    uno(pedido('juan', 'POST', "/separados/{$s->id}/abonar", ['monto' => 5000, 'metodo_id' => $ef->id])); $debe['juan'] += 5000;
    $nv = PosVenta::count();
    juntos(['juan' => pedido('juan', 'POST', "/separados/{$s->id}/entregar", []), 'jessica' => pedido('jessica', 'POST', "/separados/{$s->id}/entregar", [])]);
    if (PosVenta::count() - $nv !== 1 || $s->fresh()->estado !== 'entregado') $mal++;
}
ver(!$mal, 'quedó una sola venta por cada separado');

echo "6. Los dos reciben a la vez el pago total de la misma deuda\n";
$mal = 0;
for ($k = 0; $k < 5; $k++) {
    $r = uno($vender('juan', [[$b, 1]], [['metodo_id' => $fiado->id, 'monto' => 10000]], ['cliente_id' => $ana->id]));
    if ($r[0] !== 200) { $mal++; continue; }
    $desde = (int) CreditoAbono::max('id');
    juntos(['juan' => pedido('juan', 'POST', "/creditos/cliente/{$ana->id}/abonar", ['monto' => 10000, 'metodo_id' => $ef->id]), 'jessica' => pedido('jessica', 'POST', "/creditos/cliente/{$ana->id}/abonar", ['monto' => 10000, 'metodo_id' => $ef->id])]);
    $ab = CreditoAbono::where('id', '>', $desde)->get();
    foreach ($ab as $q) $debe[$q->user_id === $us['juan']->id ? 'juan' : 'jessica'] += 10000;
    if ($ab->count() !== 1 || Credito::deuda($ana->id) != 0) $mal++;
}
ver(!$mal, 'la deuda se cobró una sola vez');

foreach (['juan', 'jessica'] as $n) ver($caja($n)->efectivoEsperado() == $debe[$n], "la caja de $n debe tener " . number_format($debe[$n], 0, ',', '.') . ' (sistema: ' . number_format($caja($n)->efectivoEsperado(), 0, ',', '.') . ')');

echo "7. Cierran los dos a la vez mientras siguen entrando ventas\n";
$cs = ['cj' => pedido('juan', 'POST', '/cajas/cerrar', ['efectivo_contado' => $debe['juan'], 'deja_en_caja' => 100000]), 'cs' => pedido('jessica', 'POST', '/cajas/cerrar', ['efectivo_contado' => $debe['jessica'], 'deja_en_caja' => 200000])];
for ($k = 0; $k < 3; $k++) { $cs["juan$k"] = $vender('juan', [[$a, 1]]); $cs["jessica$k"] = $vender('jessica', [[$b, 1]]); }
$r = juntos($cs);
$entro = ['juan' => 0, 'jessica' => 0];
foreach ($r as $q => $z) if ($z[0] === 200 && !in_array($q, ['cj', 'cs'], true)) $entro[rtrim($q, '012')] += 10000;
foreach (['juan', 'jessica'] as $n) {
    $c = $caja($n);
    ver($c->estado === 'cerrada' && (float) $c->efectivo_esperado == $debe[$n] + $entro[$n] && $c->efectivoEsperado() == (float) $c->efectivo_esperado && (float) $c->diferencia == -$entro[$n],
        "cierre de $n: esperado " . $c->efectivo_esperado . ', diferencia ' . $c->diferencia . ', entraron en el último segundo ' . $entro[$n]);
}
ver(!$malas, 'ninguna petición dio error del servidor' . ($malas ? ': ' . implode(' | ', array_slice(array_unique($malas), 0, 6)) . ' (' . count($malas) . ')' : ''));

echo $fallas ? "\nCON FALLAS (" . count($fallas) . ")\n" : "\nTODO CUADRA\n";
exit($fallas ? 1 : 0);
