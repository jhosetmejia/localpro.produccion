<?php

// Deja listo un negocio inventado con un vendedor para el ensayo en celular (caja-navegador.py). Solo con APP_ENV=testing.

use App\Models\{Caja, MetodoPago, Plan, PosVenta, Producto, ProductoVariante, Tienda, User};
use App\Support\TiendaActual;

require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!app()->environment('testing')) exit(1);
$x = $argv[1];
if (($argv[2] ?? '') === 'ver') { // lo que quedó guardado
    $u = User::where('email', "v@$x.co")->first(); TiendaActual::set($u->tienda_id);
    echo json_encode(PosVenta::where('user_id', $u->id)->with('cliente.persona')->orderBy('id')->get()->map(fn ($v) => [(float) $v->total, $v->cliente?->persona?->razon_social, $v->cliente?->persona?->telefono]));
    exit;
}
if (($argv[2] ?? '') === 'permitir') { Tienda::where('slug', $x)->update(['cliente_obligatorio' => false]); exit; }
$t = (new Tienda)->forceFill(['nombre' => "Celular $x", 'slug' => $x, 'codigo' => strtoupper($x), 'estado' => 'activa', 'tipo_negocio' => 'moda', 'onboarding_completo' => true, 'departamento' => 'Nariño', 'ciudad' => 'Pasto', 'telefono' => '3000000000', 'pais' => 'CO', 'plan_id' => Plan::where('nombre', 'Anual')->first()->id, 'plan_vence' => today()->addYear()]);
$t->save(); TiendaActual::set($t->id);
$u = (new User)->forceFill(['name' => 'Vende', 'email' => "v@$x.co", 'password' => bcrypt('secreto123'), 'tienda_id' => $t->id]);
$u->save(); $u->assignRole('vendedor');
MetodoPago::firstOrCreate(['nombre' => 'Efectivo'], ['es_efectivo' => true, 'activo' => true, 'orden' => 1]);
$p = (new Producto)->forceFill(['tienda_id' => $t->id, 'nombre' => 'Gorra', 'codigo' => "$x-G", 'precio_venta' => 20000, 'estado' => 1, 'controla_inventario' => true]); $p->save();
ProductoVariante::create(['producto_id' => $p->id, 'talla' => 'U', 'color' => 'Rojo', 'stock' => 50]);
Caja::create(['user_id' => $u->id, 'abierta_en' => now(), 'monto_inicial' => 0, 'estado' => 'abierta']);
