<?php

namespace Tests\Feature;

use App\Models\{Caja, CajaEvento, Plan, Tienda, User};
use App\Support\{CajaSegura, TiendaActual};
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// Cambio de turno: un vendedor cierra, deja plata en el cajón y otro lo recibe (caso real de Abril Store, 2026-12-30)
class CambioTurnoTest extends TestCase
{
    private function tienda(string $n): array
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $t = (new Tienda)->forceFill(['nombre' => "Turno $n", 'slug' => "turno-$n", 'codigo' => 'TUR' . strtoupper($n), 'estado' => 'activa', 'tipo_negocio' => 'ropa', 'onboarding_completo' => true, 'departamento' => 'Nariño', 'ciudad' => 'Pasto', 'telefono' => '3000000000', 'pais' => 'CO', 'plan_id' => Plan::where('nombre', 'Anual')->first()->id, 'plan_vence' => today()->addYear()]);
        $t->save();
        $u = fn ($nom, $rol) => tap(tap((new User)->forceFill(['name' => $nom, 'email' => strtolower($nom) . "@$n.co", 'password' => Hash::make('secreto123'), 'tienda_id' => $t->id]))->save())->assignRole($rol);
        return [$t, $u('Duena', 'dueno'), $u('Juan', 'vendedor'), $u('Jessica', 'vendedor')];
    }

    private function abrir(User $u, $monto, ?string $nota = null)
    {
        $this->travel(1)->minutes();
        return $this->actingAs($u)->post('/cajas/abrir', ['monto_inicial' => $monto, 'nota_apertura' => $nota]);
    }

    private function cerrar(User $u, $monto): void
    {
        $this->travel(1)->minutes();
        $this->actingAs($u)->post('/cajas/cerrar', ['efectivo_contado' => $monto, 'deja_en_caja' => $monto])->assertSessionHasNoErrors();
        $this->assertNull(Caja::withoutGlobalScopes()->where('user_id', $u->id)->where('estado', 'abierta')->first());
    }

    private function caja(User $u): ?Caja
    {
        return Caja::withoutGlobalScopes()->where('user_id', $u->id)->where('estado', 'abierta')->latest('id')->first();
    }

    private function avisos(Caja $c): int
    {
        return CajaEvento::withoutGlobalScopes()->where('caja_id', $c->id)->where('tipo', 'base_distinta')->count();
    }

    // Jessica había dejado 76.500; después Juan cierra y deja 606.700
    private function preparar(User $juan, User $jessica): void
    {
        $this->abrir($jessica, 76500)->assertSessionHasNoErrors();
        $this->cerrar($jessica, 76500);
        $this->abrir($juan, 606700, 'Base nueva')->assertSessionHasNoErrors();
        $this->cerrar($juan, 606700);
    }

    public function test_recibe_el_cajon_del_companero(): void
    {
        [$t, , $juan, $jessica] = $this->tienda('a');
        $this->preparar($juan, $jessica);
        $this->actingAs($jessica)->get('/cajas/abrir')->assertOk()->assertSee('Recibo el cajón de Juan')->assertSee('606.700')->assertSee('76.500');

        // Una cantidad que no es de nadie: pide la nota y no abre
        $this->abrir($jessica, 500000)->assertSessionHasErrors('nota_apertura');
        $this->assertNull($this->caja($jessica));

        // La del compañero: abre sin nota, sin aviso y queda escrito de quién la recibió
        $this->abrir($jessica, 606700)->assertSessionHasNoErrors();
        $c = $this->caja($jessica);
        $this->assertStringContainsString('Recibió el cajón de Juan', $c->nota_apertura);
        $this->assertSame(0, $this->avisos($c));

        // Esa plata ya la tiene Jessica: a Juan no se le ofrece y sigue con lo suyo
        $this->actingAs($juan)->get('/cajas/abrir')->assertOk()->assertDontSee('Recibo el cajón de');
    }

    public function test_cada_uno_con_su_cajon(): void
    {
        [, , $juan, $jessica] = $this->tienda('b');
        $this->preparar($juan, $jessica);
        $this->abrir($jessica, 76500)->assertSessionHasNoErrors();
        $this->assertSame(0, $this->avisos($this->caja($jessica)));
    }

    public function test_un_solo_cajon_avisa_al_dueno(): void
    {
        [$t, $duena, $juan, $jessica] = $this->tienda('c');
        $this->actingAs($juan)->post('/cajas/seguridad', ['un_cajon' => 1])->assertForbidden();
        $this->actingAs($duena)->post('/cajas/seguridad', ['ciega' => 1, 'un_cajon' => 1])->assertSessionHasNoErrors();
        $this->actingAs($duena)->get('/cajas')->assertOk()->assertSee('Todos usan el mismo cajón');
        TiendaActual::set($t->id);
        $this->assertTrue(CajaSegura::config()['un_cajon']);
        $this->preparar($juan, $jessica);
        $this->actingAs($jessica)->get('/cajas/abrir')->assertOk()->assertSee('Recibo el cajón de Juan')->assertDontSee('Lo que dejé en mi último cierre');
        $this->abrir($jessica, 76500)->assertSessionHasErrors('nota_apertura');
        $this->abrir($jessica, 76500, 'El resto se lo llevaron')->assertSessionHasNoErrors();
        $this->assertSame(1, $this->avisos($this->caja($jessica)));
    }

    public function test_no_mezcla_negocios_ni_estorba_al_primer_dia(): void
    {
        [, , $juan, $jessica] = $this->tienda('d');
        $this->preparar($juan, $jessica);
        [, , $otro] = $this->tienda('e');
        $this->actingAs($otro)->get('/cajas/abrir')->assertOk()->assertDontSee('Recibo el cajón de')->assertDontSee('606.700');
        $this->abrir($otro, 50000)->assertSessionHasNoErrors();
        $this->assertSame(0, $this->avisos($this->caja($otro)));
        // Mi propio cierre sigue funcionando igual
        $this->cerrar($otro, 80000);
        $this->abrir($otro, 50000)->assertSessionHasErrors('nota_apertura');
        $this->abrir($otro, 80000)->assertSessionHasNoErrors();
    }
}
