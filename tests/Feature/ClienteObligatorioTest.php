<?php

namespace Tests\Feature;

use App\Models\{Caja, Cliente, MetodoPago, Persona, Plan, PosVenta, Producto, ProductoVariante, Tienda, User};
use App\Support\TiendaActual;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// La caja no cobra sin los datos del cliente, a menos que el dueño lo permita en Datos del negocio (2026-12-30)
class ClienteObligatorioTest extends TestCase
{
    public function test_no_factura_sin_cliente(): void
    {
        $this->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Routing\Middleware\ThrottleRequests::class]);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $tienda = fn ($n) => tap((new Tienda)->forceFill(['nombre' => "Clientes $n", 'slug' => "clientes-$n", 'codigo' => "CLI$n", 'estado' => 'activa', 'tipo_negocio' => 'moda', 'onboarding_completo' => true, 'departamento' => 'Nariño', 'ciudad' => 'Pasto', 'telefono' => '3001234567', 'pais' => 'CO', 'plan_id' => Plan::where('nombre', 'Anual')->first()->id, 'plan_vence' => today()->addYear()]))->save();
        $t = $tienda(1); $otra = $tienda(2);
        $this->assertTrue((bool) $t->fresh()->cliente_obligatorio, 'un negocio nuevo pide el cliente');
        $u = fn ($n, $rol) => tap(tap((new User)->forceFill(['name' => $n, 'email' => strtolower($n) . '@cli.co', 'password' => Hash::make('secreto123'), 'tienda_id' => $t->id]))->save())->assignRole($rol);
        $duena = $u('Duenacl', 'dueno'); $vend = $u('Vendecl', 'vendedor');
        // Cliente de OTRO negocio: no sirve para saltarse la regla
        $pe = (new Persona)->forceFill(['tienda_id' => $otra->id, 'razon_social' => 'De otra', 'telefono' => '3110000000', 'tipo_persona' => 'natural', 'estado' => 1, 'direccion' => 'x', 'documento_id' => \App\Models\Documento::first()->id, 'numero_documento' => '555']);
        $pe->save(); $ajeno = (new Cliente)->forceFill(['tienda_id' => $otra->id, 'persona_id' => $pe->id]); $ajeno->save();
        TiendaActual::set($t->id);
        $ef = MetodoPago::firstOrCreate(['nombre' => 'Efectivo'], ['es_efectivo' => true, 'activo' => true, 'orden' => 1]);
        $p = (new Producto)->forceFill(['tienda_id' => $t->id, 'nombre' => 'Gorra', 'codigo' => 'CLI-G', 'precio_venta' => 20000, 'estado' => 1, 'controla_inventario' => true]); $p->save();
        $v = ProductoVariante::create(['producto_id' => $p->id, 'talla' => 'U', 'color' => 'Rojo', 'stock' => 10]);
        Caja::create(['user_id' => $vend->id, 'abierta_en' => now(), 'monto_inicial' => 0, 'estado' => 'abierta']);
        $vender = fn (array $mas = []) => $this->actingAs($vend)->postJson('/pos/ventas', ['items' => [['variante_id' => $v->id, 'cantidad' => 1]], 'pagos' => [['metodo_id' => $ef->id, 'monto' => 20000]]] + $mas);

        $vender()->assertStatus(422)->assertJsonValidationErrors('cliente_id');
        $vender(['cliente_nombre' => 'Solo nombre'])->assertStatus(422);
        $vender(['cliente_id' => 99999999])->assertStatus(422);
        $vender(['cliente_id' => $ajeno->id])->assertStatus(422);
        $this->assertSame(10.0, (float) $v->fresh()->stock);
        // Crear cliente: el nombre solo no basta
        $this->actingAs($vend)->postJson('/pos/clientes', ['nombre' => 'Maria Ruiz'])->assertStatus(422);
        $id = $this->actingAs($vend)->postJson('/pos/clientes', ['nombre' => 'Maria Ruiz', 'telefono' => '3205556677'])->assertOk()->json('id');
        $r = $vender(['cliente_id' => $id])->assertOk();
        $this->assertSame($id, (int) PosVenta::find($r->json('id'))->cliente_id);
        $this->actingAs($vend)->get('/pos')->assertOk()->assertSee('CLIENTE_OBLIGATORIO = true', false);

        // Solo el dueño lo cambia, en Datos del negocio
        $form = ['nombre' => $t->nombre, 'slug' => $t->slug, 'pais' => 'CO', 'tipo_negocio' => 'moda', 'departamento' => 'Nariño', 'ciudad' => 'Pasto', 'telefono' => '3001234567'];
        $this->actingAs($vend)->put('/negocio', $form + ['permitir_sin_cliente' => 1]);
        $this->assertTrue((bool) $t->fresh()->cliente_obligatorio);
        $this->actingAs($duena)->get('/negocio')->assertOk()->assertSee('Permitir seguir sin cliente');
        $this->actingAs($duena)->put('/negocio', $form + ['permitir_sin_cliente' => 1])->assertSessionHasNoErrors();
        $this->assertFalse((bool) $t->fresh()->cliente_obligatorio);
        $vender()->assertOk();
        $this->actingAs($vend)->get('/pos')->assertOk()->assertSee('CLIENTE_OBLIGATORIO = false', false);
        $this->actingAs($duena)->put('/negocio', $form + ['permitir_sin_cliente' => 0])->assertSessionHasNoErrors();
        $vender()->assertStatus(422);
        $this->assertTrue((bool) $otra->fresh()->cliente_obligatorio, 'no toca a los otros negocios');
    }
}
