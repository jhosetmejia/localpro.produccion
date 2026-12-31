<?php

namespace Tests\Feature;

use App\Models\{Ajuste, ContenidoPieza, Plan, Producto, RedCuenta, RedPublicacion, Tienda, User};
use App\Support\{Contenido, TiendaActual};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Hash, Http, Storage};
use Tests\TestCase;

// Contenido (Mis redes): solo el negocio del piloto, precios siempre de la base y nada sale sin aprobar
class ContenidoTest extends TestCase
{
    private array $fotos = [];

    protected function tearDown(): void
    {
        foreach ($this->fotos as $f) @unlink($f);
        parent::tearDown();
    }

    private function tienda(string $n, bool $piloto): array
    {
        $this->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Routing\Middleware\ThrottleRequests::class]);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $n .= bin2hex(random_bytes(3));
        $t = (new Tienda)->forceFill(['nombre' => "Contenido $n", 'slug' => "cont-$n", 'codigo' => 'C' . strtoupper(substr(md5($n), 0, 8)), 'estado' => 'activa', 'tipo_negocio' => 'ropa', 'onboarding_completo' => true, 'departamento' => 'Nariño', 'ciudad' => 'Pasto', 'telefono' => '3000000000', 'pais' => 'CO', 'plan_id' => Plan::where('nombre', 'Anual')->first()->id, 'plan_vence' => today()->addYear()]);
        $t->save();
        if ($piloto) Ajuste::guardar("t{$t->id}_contenido", '1');
        $u = fn ($rol) => tap(tap((new User)->forceFill(['name' => $rol, 'email' => "$rol@$n.co", 'password' => Hash::make('secreto123'), 'tienda_id' => $t->id]))->save())->assignRole($rol);
        return [$t, $u('dueno'), $u('vendedor')];
    }

    private function producto(Tienda $t, string $nombre, float $precio, ?float $antes = null, bool $foto = true): Producto
    {
        $ya = ['created_at' => now(), 'updated_at' => now()];
        $car = fn ($x) => DB::table('caracteristicas')->insertGetId(['nombre' => $x . uniqid()] + $ya);
        $img = $foto ? 'ens-' . uniqid() . '.jpg' : null;
        if ($img) { // Producto::fotoExiste mira el archivo de verdad
            @mkdir(storage_path('app/public/productos'), 0775, true);
            file_put_contents($this->fotos[] = storage_path('app/public/productos/' . $img), UploadedFile::fake()->image('a.jpg', 60, 80)->getContent());
        }
        $id = DB::table('productos')->insertGetId(['codigo' => substr(md5(uniqid()), 0, 10), 'nombre' => $nombre, 'marca_id' => DB::table('marcas')->insertGetId(['caracteristica_id' => $car('M')] + $ya), 'presentacione_id' => DB::table('presentaciones')->insertGetId(['caracteristica_id' => $car('P')] + $ya),
            'tienda_id' => $t->id, 'precio_venta' => $precio, 'precio_antes' => $antes, 'precio_costo' => 1, 'estado' => 1, 'img_path' => $img] + $ya);
        return Producto::withoutGlobalScopes()->find($id);
    }

    private function como(User $u): self
    {
        $this->app['auth']->forgetGuards(); $this->flushSession(); TiendaActual::set(null);
        return $this->actingAs($u);
    }

    private function armada(User $u, ContenidoPieza $p): void
    {
        $this->como($u)->post("/mis-redes/contenido/{$p->id}/archivo", ['imagen' => UploadedFile::fake()->image('p.jpg', 1080, 1350), 'plantilla' => $p->fresh()->plantilla], ['Accept' => 'application/json'])->assertOk();
    }

    private function piezas(Tienda $t) { return ContenidoPieza::withoutGlobalScopes()->where('tienda_id', $t->id)->orderBy('id')->get(); }

    private function pagina(Tienda $t): RedCuenta
    {
        return tap((new RedCuenta)->forceFill(['tienda_id' => $t->id, 'tipo' => 'meta', 'page_id' => (string) random_int(1e9, 9e9), 'page_nombre' => 'Pagina', 'page_token' => 'x', 'ig_id' => '99', 'ig_usuario' => 'pagina', 'estado' => 'activa']))->save();
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Http::preventStrayRequests();
        config(['services.groq.key' => null]);
    }

    public function test_solo_el_negocio_del_piloto_y_quien_publica(): void
    {
        [, $otro] = $this->tienda('otro', false);
        [$t, $dueno, $vendedor] = $this->tienda('piloto', true);
        $this->como($otro)->get('/mis-redes/contenido')->assertNotFound();
        $this->como($vendedor)->get('/mis-redes/contenido')->assertForbidden();
        $this->como($dueno)->get('/mis-redes/contenido')->assertOk()->assertSee('Contenido para');
        // Las piezas de un negocio no se ven ni se tocan desde otro
        $p = $this->producto($t, 'Chaqueta Azul', 90000);
        $this->como($dueno)->postJson('/mis-redes/contenido/crear', ['objetivo' => 'precio', 'productos' => [$p->id]])->assertOk();
        [, $ajeno] = $this->tienda('ajeno', true);
        $id = $this->piezas($t)->first()->id;
        $this->como($ajeno)->postJson("/mis-redes/contenido/$id/estado", ['estado' => 'rechazada'])->assertNotFound();
        $this->como($ajeno)->postJson('/mis-redes/contenido/crear', ['objetivo' => 'precio', 'productos' => [$p->id]])->assertStatus(422);
    }

    public function test_precio_en_cero_sin_foto_o_sin_descuento_no_pasa(): void
    {
        [$t, $dueno] = $this->tienda('cero', true);
        $cero = $this->producto($t, 'Chaqueta Negra', 0); $sin = $this->producto($t, 'Sin Foto', 5000, null, false); $normal = $this->producto($t, 'Normal', 5000);
        foreach ([[$cero, 'precio'], [$cero, 'valor'], [$sin, 'precio'], [$normal, 'promo']] as [$p, $o]) {
            $this->como($dueno)->postJson('/mis-redes/contenido/crear', ['objetivo' => $o, 'productos' => [$p->id]])->assertStatus(422);
        }
        $this->assertCount(0, $this->piezas($t));
    }

    public function test_los_precios_salen_de_la_base_aunque_la_ia_invente(): void
    {
        [$t, $dueno] = $this->tienda('ia', true);
        config(['services.groq.key' => 'prueba']);
        $p = $this->producto($t, 'Bomber Negra', 100000, 120000);
        $ia = '';
        Http::fake(function () use (&$ia) { return Http::response(['choices' => [['message' => ['content' => json_encode(['texto' => $ia, 'frase' => 'Lista para el frío'])]]]]); });
        $ia = 'Llévela hoy por solo $50.000 y con el 40% de descuento, no se va a arrepentir de verdad.';
        $r = $this->como($dueno)->postJson('/mis-redes/contenido/crear', ['objetivo' => 'promo', 'productos' => [$p->id]])->assertOk()->json('piezas.0');
        $this->assertStringNotContainsString('50.000', $r['texto']); $this->assertStringNotContainsString('40%', $r['texto']);
        $this->assertStringContainsString('antes $120.000, ahora $100.000', $r['texto']);
        $ia = 'Una chaqueta corta que se nota cuando entra. Escríbanos al 3111111111 o en https://malo.co #barato';
        $r = $this->como($dueno)->postJson('/mis-redes/contenido/crear', ['objetivo' => 'precio', 'productos' => [$p->id]])->assertOk()->json('piezas.0');
        $this->assertStringContainsString('se nota cuando entra', $r['texto']);
        foreach (['3111111111', 'malo.co', '#barato'] as $no) $this->assertStringNotContainsString($no, $r['texto']);
    }

    public function test_nada_sale_sin_aprobar_y_se_programa_una_sola_vez(): void
    {
        [$t, $dueno] = $this->tienda('ciclo', true);
        $c = $this->pagina($t);
        $p = $this->producto($t, 'Chaqueta Beige', 120000);
        $this->como($dueno)->postJson('/mis-redes/contenido/crear', ['objetivo' => 'precio', 'productos' => [$p->id]])->assertOk();
        $x = $this->piezas($t)->first(); $u = "/mis-redes/contenido/{$x->id}";
        $prog = ['cuando' => 'programar', 'programada_para' => now()->addDay()->format('Y-m-d\TH:i'), 'cuenta_id' => $c->id, 'en_facebook' => true, 'en_instagram' => true];
        $this->como($dueno)->postJson("$u/estado", ['estado' => 'aprobada'])->assertStatus(422); // aún no tiene imagen
        $this->armada($dueno, $x);
        $this->como($dueno)->postJson("$u/publicar", $prog)->assertStatus(409);                 // sin aprobar
        $this->como($dueno)->postJson("$u/estado", ['estado' => 'aprobada'])->assertOk();
        $this->como($dueno)->postJson("$u/texto", ['accion' => 'guardar', 'texto' => 'Otro texto'])->assertOk()->assertJsonPath('pieza.estado', 'revisar'); // cambiar el texto pide aprobar otra vez
        $this->como($dueno)->postJson("$u/estado", ['estado' => 'aprobada'])->assertOk();
        $this->como($dueno)->postJson("$u/publicar", ['programada_para' => now()->subHour()->format('Y-m-d\TH:i')] + $prog)->assertStatus(422);
        [$ajena] = $this->tienda('vecina', true);
        $this->como($dueno)->postJson("$u/publicar", ['cuenta_id' => $this->pagina($ajena)->id] + $prog)->assertStatus(422);
        $this->como($dueno)->postJson("$u/publicar", $prog)->assertOk();
        $this->como($dueno)->postJson("$u/publicar", $prog)->assertStatus(409);
        $pub = RedPublicacion::withoutGlobalScopes()->where('tienda_id', $t->id)->get();
        $this->assertCount(1, $pub);
        $this->assertSame('programada', $pub[0]->estado); $this->assertSame('Otro texto', $pub[0]->texto); $this->assertTrue($pub[0]->en_instagram);
        Storage::disk('public')->assertExists($pub[0]->imagen);
        $this->como($dueno)->postJson("$u/texto", ['accion' => 'guardar', 'texto' => 'Tarde'])->assertStatus(409);
        $this->como($dueno)->postJson("$u/cancelar")->assertOk()->assertJsonPath('pieza.pub', null);
        $this->assertSame(0, RedPublicacion::withoutGlobalScopes()->where('tienda_id', $t->id)->count());
        Storage::disk('public')->assertExists($x->fresh()->imagen); // la pieza conserva su imagen
        $this->como($dueno)->postJson("$u/publicar", $prog)->assertOk();
    }

    public function test_si_cambia_el_precio_despues_de_aprobar_no_se_publica(): void
    {
        [$t, $dueno] = $this->tienda('precio', true);
        $c = $this->pagina($t);
        $p = $this->producto($t, 'Chaqueta Café', 125000); $q = $this->producto($t, 'Chaqueta Gris', 80000);
        $this->como($dueno)->postJson('/mis-redes/contenido/crear', ['objetivo' => 'precio', 'productos' => [$p->id, $q->id]])->assertOk();
        foreach ($this->piezas($t) as $x) {
            $this->armada($dueno, $x);
            $this->como($dueno)->postJson("/mis-redes/contenido/{$x->id}/estado", ['estado' => 'aprobada'])->assertOk();
            $this->como($dueno)->postJson("/mis-redes/contenido/{$x->id}/publicar", ['cuando' => 'programar', 'programada_para' => now()->addDay()->format('Y-m-d\TH:i'), 'cuenta_id' => $c->id, 'en_facebook' => true])->assertOk();
        }
        DB::table('productos')->where('id', $p->id)->update(['precio_venta' => 140000]);
        DB::table('redes_publicaciones')->where('tienda_id', $t->id)->update(['programada_para' => now()->subMinute()]);
        TiendaActual::set(null);
        $this->assertSame(1, Contenido::frenarPreciosViejos());
        [$a, $b] = $this->piezas($t)->all();
        $this->assertSame(['revisar', null], [$a->estado, $a->publicacion_id]);
        $this->assertSame('aprobada', $b->estado);
        $this->assertEqualsCanonicalizing(['error', 'programada'], RedPublicacion::withoutGlobalScopes()->where('tienda_id', $t->id)->pluck('estado')->all());
        $this->como($dueno)->postJson("/mis-redes/contenido/{$a->id}/estado", ['estado' => 'aprobada'])->assertStatus(422);
        $r = $this->como($dueno)->postJson("/mis-redes/contenido/{$a->id}/actualizar")->assertOk()->json('pieza');
        $this->assertStringContainsString('$140.000', $r['texto']); $this->assertSame([], $r['cambio']); $this->assertFalse($r['lista']);
    }

    public function test_lo_que_se_publicita_este_mes(): void
    {
        [$t, $dueno] = $this->tienda('mes', true);
        $a = $this->producto($t, 'Chaqueta Roja', 90000); $b = $this->producto($t, 'Chaqueta Gris', 80000); $c = $this->producto($t, 'Gorra', 20000); $cero = $this->producto($t, 'Chaqueta Cero', 0);
        $ya = ['created_at' => now(), 'updated_at' => now()];
        $chaq = DB::table('categorias')->insertGetId(['tienda_id' => $t->id, 'caracteristica_id' => DB::table('caracteristicas')->insertGetId(['nombre' => 'Chaquetas ' . uniqid()] + $ya)] + $ya);
        foreach ([$a, $b, $cero] as $p) DB::table('categoria_producto')->insert(['categoria_id' => $chaq, 'producto_id' => $p->id] + $ya);
        $m = '/mis-redes/contenido/mes';
        $pon = fn ($accion, $tipo, $id) => $this->postJson($m, compact('accion', 'tipo', 'id'));
        // Busca por categoría, nombre y código
        $this->como($dueno)->getJson("$m?q=chaqueta")->assertOk()->assertJsonPath('categorias.0.n', 2)->assertJsonCount(3, 'productos');
        $this->como($dueno)->getJson("$m?q={$c->codigo}")->assertOk()->assertJsonPath('productos.0.id', $c->id);
        // Se acumulan sin repetir y se quitan
        $this->como($dueno); $pon('agregar', 'categoria', $chaq)->assertOk()->assertJsonPath('mes.total', 2);
        foreach ([1, 2] as $x) $pon('agregar', 'producto', $c->id)->assertOk()->assertJsonPath('mes.total', 3)->assertJsonCount(2, 'mes.lista');
        $pon('agregar', 'producto', $a->id)->assertOk()->assertJsonPath('mes.total', 3); // ya estaba por la categoría
        $pon('agregar', 'producto', $cero->id)->assertStatus(422);
        $pon('quitar', 'categoria', $chaq)->assertOk()->assertJsonPath('mes.total', 2);
        $this->assertEqualsCanonicalizing([$a->id, $c->id], array_column($this->getJson('/mis-redes/contenido/productos?objetivo=precio&mes=1')->assertOk()->json(), 'id'));
        // Otro negocio no ve ni toca nada de esto
        [, $ajeno] = $this->tienda('mesotro', true);
        $this->como($ajeno); $pon('agregar', 'producto', $a->id)->assertStatus(422);
        $pon('agregar', 'categoria', $chaq)->assertStatus(422);
        $pon('quitar', 'producto', $a->id)->assertOk()->assertJsonPath('mes.total', 0);
        $this->getJson("$m?q=chaqueta")->assertOk()->assertJsonCount(0, 'categorias')->assertJsonCount(0, 'productos');
        // Al otro mes empieza en blanco y se puede repetir el anterior
        $this->travelTo(now()->startOfMonth()->addMonth()->addDays(2));
        $this->como($dueno)->get('/mis-redes/contenido')->assertOk();
        $pon('quitar', 'producto', 0)->assertOk()->assertJsonPath('mes.total', 0);
        $this->postJson($m, ['accion' => 'copiar'])->assertOk()->assertJsonPath('mes.total', 2);
    }

    public function test_solo_los_que_tienen_inventario(): void
    {
        [$t, $dueno] = $this->tienda('hay', true);
        [$con, $sin, $apagada, $servicio] = array_map(fn ($n) => $this->producto($t, $n, 50000), ['Con', 'Agotado', 'Talla apagada', 'Servicio']);
        $v = fn ($p, $talla, $stock, $estado = 1) => DB::table('producto_variantes')->insert(['tienda_id' => $t->id, 'producto_id' => $p->id, 'talla' => $talla, 'stock' => $stock, 'estado' => $estado, 'created_at' => now(), 'updated_at' => now()]);
        $v($con, 'S', 0); $v($con, 'M', 3); $v($sin, 'S', 0); $v($apagada, 'S', 5, 0);
        DB::table('productos')->where('id', $servicio->id)->update(['controla_inventario' => 0]);
        $ver = fn ($x) => collect($this->como($dueno)->getJson('/mis-redes/contenido/productos?objetivo=precio' . $x)->assertOk()->json())->pluck('quedan', 'id')->all();
        $this->assertEquals([$con->id => 3, $servicio->id => null], $ver('&hay=1'));
        $this->assertEquals([$con->id => 3, $sin->id => 0, $apagada->id => 0, $servicio->id => null], $ver(''));
    }

    public function test_tope_del_mes(): void
    {
        [$t, $dueno] = $this->tienda('tope', true);
        $p = $this->producto($t, 'Uno', 1000);
        for ($i = 0; $i < Contenido::TOPE_MES; $i++) $this->como($dueno)->postJson('/mis-redes/contenido/crear', ['objetivo' => 'precio', 'productos' => [$p->id]])->assertOk();
        $this->como($dueno)->postJson('/mis-redes/contenido/crear', ['objetivo' => 'precio', 'productos' => [$p->id]])->assertStatus(422);
        $this->assertCount(Contenido::TOPE_MES, $this->piezas($t));
    }
}
