<?php

namespace Tests\Feature;

use App\Models\{Cliente, Persona, Plan, Tienda, User};
use App\Support\TiendaActual;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// Contactar clientes (a cada número se le escribe una vez) y enlaces compartidos del panel
class ContactarCompartirTest extends TestCase
{
    public function test_contactar_y_compartir(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $t = (new Tienda)->forceFill(['nombre' => 'Contacta', 'slug' => 'contacta', 'codigo' => 'CON1', 'estado' => 'activa', 'tipo_negocio' => 'ropa', 'onboarding_completo' => true, 'departamento' => 'Nariño', 'ciudad' => 'Pasto', 'telefono' => '3000000000', 'pais' => 'CO', 'plan_id' => Plan::where('nombre', 'Anual')->first()->id, 'plan_vence' => today()->addYear()]);
        $t->save();
        $u = fn ($n, $rol) => tap(tap((new User)->forceFill(['name' => $n, 'email' => strtolower($n) . '@contacta.co', 'password' => Hash::make('secreto123'), 'tienda_id' => $t->id]))->save())->assignRole($rol);
        $duena = $u('Duenac', 'dueno'); $admin = $u('Adminc', 'administrador');
        TiendaActual::set($t->id);
        $p = (new Persona)->forceFill(['tienda_id' => $t->id, 'razon_social' => 'Ana Prueba', 'telefono' => '3001112233', 'tipo_persona' => 'natural', 'estado' => 1, 'direccion' => 'x', 'documento_id' => \App\Models\Documento::first()->id, 'numero_documento' => '900112233']);
        $p->save();
        $c = (new Cliente)->forceFill(['tienda_id' => $t->id, 'persona_id' => $p->id]);
        $c->save();
        $ruta = "/clientes/{$c->id}/contactado";

        $this->actingAs($duena)->get('/clientes/contactar')->assertOk()->assertSee('Ana Prueba')->assertSee('id="lpCompartir"', false);
        $this->actingAs($duena)->postJson($ruta, ['estado' => 'enviado'])->assertOk()->assertJson(['ok' => true]);
        // Se cortó la conexión después de guardar: puede reintentar enseguida
        $this->actingAs($duena)->postJson($ruta, ['estado' => 'enviado'])->assertOk();
        // Otra persona no le puede volver a escribir, ni ella misma más tarde
        $this->actingAs($admin)->postJson($ruta, ['estado' => 'enviado'])->assertStatus(409)->assertJson(['repetido' => true]);
        $this->travel(11)->minutes();
        $this->actingAs($duena)->postJson($ruta, ['estado' => 'enviado'])->assertStatus(409);
        $this->actingAs($duena)->postJson($ruta, ['estado' => 'deshacer'])->assertOk();
        $this->actingAs($admin)->postJson($ruta, ['estado' => 'enviado'])->assertOk();

        // Enlace compartido: pide entrar y lleva a esa pantalla; sin la marca, al inicio de siempre
        $this->app['auth']->logout(); $this->flushSession();
        $this->get('/clientes/contactar?compartido=1')->assertRedirect(route('login'));
        $this->post('/login', ['email' => 'duenac@contacta.co', 'password' => 'secreto123'])->assertRedirect(url('/clientes/contactar?compartido=1'));
        $this->app['auth']->logout(); $this->flushSession();
        $this->get('/clientes/contactar')->assertRedirect(route('login'));
        $this->post('/login', ['email' => 'duenac@contacta.co', 'password' => 'secreto123'])->assertRedirect(route('panel'));
        $this->app['auth']->logout(); $this->flushSession();
        $this->withSession(['url.intended' => 'https://malo.example/x?compartido=1'])->post('/login', ['email' => 'duenac@contacta.co', 'password' => 'secreto123'])->assertRedirect(route('panel'));
    }
}
