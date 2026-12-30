<?php

namespace Tests\Feature;

use App\Models\{Plan, Tienda, User};
use Illuminate\Http\Client\Request as Pedido;
use Illuminate\Support\Facades\{DB, Hash, Http};
use Tests\TestCase;

// Mía responde con los datos de cada negocio: los suyos, con sus permisos y nunca los de otro (caso real de Abril Store, 2026-12-30)
class MiaDatosTest extends TestCase
{
    private function tienda(string $n): array
    {
        $this->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Routing\Middleware\ThrottleRequests::class]);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $t = (new Tienda)->forceFill(['nombre' => "Mia $n", 'slug' => "mia-$n", 'codigo' => 'MIA' . strtoupper($n), 'estado' => 'activa', 'tipo_negocio' => 'ropa', 'onboarding_completo' => true, 'departamento' => 'Nariño', 'ciudad' => 'Pasto', 'telefono' => '3000000000', 'pais' => 'CO', 'plan_id' => Plan::where('nombre', 'Anual')->first()->id, 'plan_vence' => today()->addYear()]);
        $t->save();
        $u = fn ($nom, $rol) => tap(tap((new User)->forceFill(['name' => $nom, 'email' => strtolower($nom) . "@mia-$n.co", 'password' => Hash::make('secreto123'), 'tienda_id' => $t->id]))->save())->assignRole($rol);
        return [$t, $u('Duena', 'dueno'), $u('Juan', 'vendedor')];
    }

    private function producto(Tienda $t, string $nombre, array $tallas): array
    {
        $ya = ['created_at' => now(), 'updated_at' => now()];
        $car = fn ($n) => DB::table('caracteristicas')->insertGetId(['nombre' => $n] + $ya);
        $marca = DB::table('marcas')->insertGetId(['caracteristica_id' => $car("M $nombre $t->id")] + $ya);
        $pres = DB::table('presentaciones')->insertGetId(['caracteristica_id' => $car("P $nombre $t->id")] + $ya);
        $id = DB::table('productos')->insertGetId(['codigo' => substr(md5($nombre . $t->id), 0, 10), 'nombre' => $nombre, 'marca_id' => $marca, 'presentacione_id' => $pres, 'tienda_id' => $t->id, 'precio_venta' => 100000, 'precio_costo' => 40000, 'estado' => 1] + $ya);
        $v = [];
        foreach ($tallas as $talla => $stock) $v[$talla] = DB::table('producto_variantes')->insertGetId(['producto_id' => $id, 'tienda_id' => $t->id, 'talla' => $talla, 'stock' => $stock, 'estado' => 1] + $ya);
        return $v;
    }

    private function vender(Tienda $t, User $u, string $nombre, string $talla, int $variante, int $cant, $cuando): int
    {
        static $n = 0; $n++;
        $f = ['created_at' => $cuando, 'updated_at' => $cuando];
        $caja = DB::table('cajas')->insertGetId(['user_id' => $u->id, 'tienda_id' => $t->id, 'monto_inicial' => 0, 'estado' => 'cerrada', 'abierta_en' => $cuando] + $f);
        $venta = DB::table('pos_ventas')->insertGetId(['numero' => "MIA-$n", 'caja_id' => $caja, 'user_id' => $u->id, 'tienda_id' => $t->id, 'subtotal' => $cant * 100000, 'total' => $cant * 100000, 'estado' => 'pagada', 'cliente_nombre' => 'Rosalba Secreta'] + $f);
        return DB::table('pos_venta_items')->insertGetId(['pos_venta_id' => $venta, 'producto_variante_id' => $variante, 'descripcion' => $nombre, 'talla' => $talla, 'cantidad' => $cant, 'precio' => 100000, 'costo' => 40000, 'subtotal' => $cant * 100000] + $f);
    }

    /** Lo que recibe la IA cuando esa persona pregunta */
    private function pregunta(?User $u, string $mensaje, array $historial = []): string
    {
        config(['services.groq.key' => 'prueba']);
        $sistema = '';
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(function (Pedido $r) use (&$sistema) {
            $sistema = $r['messages'][0]['content'];
            return Http::response(['choices' => [['message' => ['content' => 'La "Chaqueta Aurora" es la que más se vende.']]]]);
        });
        $this->app['auth']->forgetGuards(); $this->flushSession(); \App\Support\TiendaActual::set(null);
        if ($u) $this->actingAs($u);
        $this->postJson('/asistente/ia', ['mensaje' => $mensaje, 'historial' => $historial])->assertOk()->assertJson(['ok' => true, 'texto' => 'La "Chaqueta Aurora" es la que más se vende.']);
        $p = strpos($sistema, 'DATOS DEL NEGOCIO DE ESTA PERSONA');
        return $p === false ? '' : substr($sistema, $p);
    }

    public function test_mia_sabe_los_pasos(): void
    {
        foreach ([
            'como creo un egreso' => 'EGRESOS', 'como anoto un gasto' => 'EGRESOS', 'como abri caja' => 'CAJA: abrir', 'abrir la caja' => 'CAJA: abrir', 'como saco plata de la caja' => 'CAJA: abrir',
            'como cmabio una imagen' => 'IMÁGENES', 'como cambio la imajen' => 'IMÁGENES', 'como cambio el logo' => 'IMÁGENES', 'como cambio mi clave' => 'MI CUENTA', 'como creo una categoria' => 'CATEGORÍAS',
            'como creo un metodo de pago' => 'MÉTODOS DE PAGO', 'como hago un descuento' => 'DESCUENTOS', 'como hago una promocion' => 'DESCUENTOS', 'como instalo la app en el celular' => 'INSTALAR',
            'como comparto mi tienda' => 'COMPARTIR', 'como agrego tallas' => 'CAMBIAR CANTIDADES', 'como imprimo un recibo' => 'IMPRESORA', 'como hago una devolucion' => 'VENTAS HECHAS', 'como fio' => 'CRÉDITOS', 'como creo un producto' => 'PRODUCTOS',
        ] as $pregunta => $tema) {
            $this->assertStringContainsString("=== PANTALLA: $tema", \App\Support\MiaGuia::para($pregunta), $pregunta);
        }
        $this->assertStringNotContainsString('VENTAS HECHAS', \App\Support\MiaGuia::para('como cambio mi clave'));
        // Los nombres que dan los pasos nuevos existen de verdad en las pantallas
        foreach (['Entra a Categorías, en "Nueva categoría" escribe el nombre y toca "Agregar".', 'Entra a Métodos de pago, "Nuevo método" y toca "Crear".', 'Entra a Productos, toca "Editar" y luego "Guardar cambios".', 'En Datos del negocio usa "Quitar logo" y toca "Guardar cambios".'] as $r) {
            $this->assertSame([], \App\Support\MiaPantallas::inventados($r), $r);
        }
    }

    public function test_mia_responde_con_los_datos_de_cada_negocio(): void
    {
        [$t, $duena, $juan] = $this->tienda('a');
        [$t2, $otra] = $this->tienda('b');
        $aurora = $this->producto($t, 'Chaqueta Aurora', ['S' => 4, 'M' => 1]);
        $luna = $this->producto($t, 'Chaqueta Luna', ['L' => 9]);
        $blusa = $this->producto($t, 'Blusa Sol', ['M' => 30]);
        $ajena = $this->producto($t2, 'Chaqueta Ajena', ['XL' => 50]);
        $hace = now()->subDays(3);
        $this->vender($t, $juan, 'Chaqueta Aurora', 'M', $aurora['M'], 5, $hace);
        $item = $this->vender($t, $juan, 'Chaqueta Aurora', 'S', $aurora['S'], 3, $hace);
        $this->vender($t, $juan, 'Chaqueta Luna', 'L', $luna['L'], 4, $hace);
        $this->vender($t, $duena, 'Blusa Sol', 'M', $blusa['M'], 20, $hace);
        $this->vender($t2, $otra, 'Chaqueta Ajena', 'XL', $ajena['XL'], 99, $hace);
        // Devolvieron 1 de talla S
        $venta = DB::table('pos_venta_items')->where('id', $item)->value('pos_venta_id');
        $dev = DB::table('devoluciones')->insertGetId(['tienda_id' => $t->id, 'codigo' => 'NC-1', 'pos_venta_id' => $venta, 'caja_id' => DB::table('pos_ventas')->where('id', $venta)->value('caja_id'), 'tipo' => 'reembolso', 'total' => 100000, 'created_at' => $hace, 'updated_at' => $hace]);
        DB::table('devolucion_items')->insert(['devolucion_id' => $dev, 'pos_venta_item_id' => $item, 'cantidad' => 1, 'precio' => 100000, 'subtotal' => 100000]);
        DB::table('egresos')->insert(['tienda_id' => $t->id, 'fecha' => $hace->toDateString(), 'concepto' => 'Local', 'categoria' => 'arriendo', 'valor' => 300000, 'de_admin' => true]);

        // La pregunta real, con el error de escritura
        $r = $this->pregunta($duena, 'que chaqieta se me esta vendiendo mas y que talla');
        $this->assertStringContainsString('1. Chaqueta Aurora: 7 unidades, $700.000 (tallas → M: 5, S: 2)', $r);
        $this->assertStringContainsString('2. Chaqueta Luna: 4 unidades', $r);
        $this->assertStringContainsString('M: 5, L: 4, S: 2', $r);
        foreach (['Blusa Sol', 'Ajena', 'Rosalba', '99'] as $no) $this->assertStringNotContainsString($no, $r);

        // Insiste sin repetir la prenda: se acuerda de lo que venía preguntando
        $r = $this->pregunta($duena, 'no pues necesito que tu lo hagas', [['rol' => 'yo', 'texto' => 'que chaqieta se me esta vendiendo mas'], ['rol' => 'bot', 'texto' => 'Déjame tu nombre y celular']]);
        $this->assertStringContainsString('1. Chaqueta Aurora: 7 unidades', $r);

        // Total sin filtro, ganancia con egresos y existencias. 32 vendidas - 1 devuelta = 31
        $r = $this->pregunta($duena, 'cuanto he ganado');
        $this->assertStringContainsString('vendió $3.100.000 en 4 ventas; costo de lo vendido $1.240.000; egresos $300.000; ganancia real $1.560.000', $r);
        $r = $this->pregunta($duena, 'cuantas chaquetas aurora me quedan');
        $this->assertStringContainsString('EXISTENCIAS HOY de "chaqueta aurora": 5 unidades', $r);

        // El vendedor no puede ver ventas ni ganancias; existencias sí
        $r = $this->pregunta($juan, 'cuanto vendio el negocio este mes');
        $this->assertStringContainsString('NO TIENE PERMISO', $r);
        $this->assertStringNotContainsString('$', $r);
        $this->assertStringContainsString('5 unidades', $this->pregunta($juan, 'cuantas chaquetas aurora quedan'));

        // El otro negocio solo ve lo suyo, y un visitante nada
        $r = $this->pregunta($otra, 'que chaqueta se vende mas');
        $this->assertStringContainsString('Chaqueta Ajena: 99', $r);
        $this->assertStringNotContainsString('Aurora', $r);
        $this->assertSame('', $this->pregunta(null, 'que chaqueta se vende mas'));

        // Una pregunta de pasos sigue siendo de pasos; fiados y vendedores no revientan
        $this->assertStringContainsString('SIN DATOS EN ESTA PREGUNTA', $this->pregunta($duena, 'como registro una venta olvidada'));
        foreach (['como fio', 'como cierro la caja', 'como anoto un gasto', 'crear un egreso'] as $q) $this->assertStringContainsString('SIN DATOS EN ESTA PREGUNTA', $this->pregunta($duena, $q));
        $this->assertStringContainsString('Vendido en total', $this->pregunta($duena, 'como van mis ventas'));
        $this->assertStringContainsString('Fiados hoy', $this->pregunta($duena, 'cuanto me deben de fiado'));
        $r = $this->pregunta($duena, 'que vendedor vendio mas este año y que es lo que menos rota');
        $this->assertStringContainsString('Juan $1.200.000', $r);
        $this->assertStringContainsString('Sin una sola venta', $r);

        // Reportes por año, con los egresos restados y su permiso
        $this->app['auth']->forgetGuards();
        $this->actingAs($duena)->get('/reportes?periodo=ano&anio=' . $hace->year)->assertOk()->assertSee('Ventas por mes')->assertSee('Arriendo')->assertSee('1.560.000');
        foreach (['hoy', 'ayer', 'semana', 'mes', 'mes_pasado'] as $p) $this->actingAs($duena)->get("/reportes?periodo=$p")->assertOk()->assertSee('Ventas por día')->assertSee('Mostrar con gastos');
        $rango = fn ($d) => '/reportes?periodo=rango&desde=' . $hace->copy()->subDays($d)->toDateString() . '&hasta=' . $hace->toDateString();
        $this->get($rango(5))->assertOk()->assertSee('Ventas por día')->assertSee('$1.860.000')->assertSee('$1.560.000');
        $this->get($rango(400))->assertOk()->assertSee('Ventas por mes');
        $juan->givePermissionTo('ver-reportes');
        $this->app['auth']->forgetGuards();
        $this->actingAs($juan->fresh())->get($rango(5))->assertOk()->assertSee('$1.860.000')->assertDontSee('Mostrar con gastos')->assertDontSee('Arriendo');
        $juan->revokePermissionTo('ver-reportes');

        // Plan vencido (Gratis): los reportes son Pro
        $t->forceFill(['plan_vence' => today()->subDay()])->save();
        $this->assertStringContainsString('plan Gratis', $this->pregunta($duena->fresh(), 'cuanto vendi hoy'));
    }
}
