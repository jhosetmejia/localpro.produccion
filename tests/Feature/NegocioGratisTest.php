<?php
namespace Tests\Feature;
use App\Models\{Ajuste, Asesor, Comision, PagoSuscripcion, Plan, Tienda, User};
use App\Support\{CursoAsesor, Meta100, NegocioGratis};
use Illuminate\Support\Facades\{DB, Hash, Mail};
use Tests\TestCase;
class NegocioGratisTest extends TestCase
{
    private static int $n = 0;
    private function asesor($n, $estado, $curso, $mods = [], $tel = null) {
        $x = (new User)->forceFill(['name' => "$n Prueba", 'email' => strtolower($n) . '@ng.co', 'telefono' => $tel ?? '30000000' . (10 + ++self::$n), 'password' => Hash::make('secreto123')]); $x->save();
        return Asesor::create(['user_id' => $x->id, 'cargo' => 'asesor', 'pais' => 'CO', 'codigo' => 'LCP-0' . (8000 + $x->id), 'activo' => $estado === 'activo', 'estado' => $estado, 'curso_modulos' => $mods, 'curso_aprobado_at' => $curso ? now() : null]);
    }
    private function tienda($n, $a, $x = []) { return tap((new Tienda)->forceFill($x + ['nombre' => $n, 'slug' => 'ng-' . strtolower($n), 'codigo' => "NG$n", 'estado' => 'activa', 'pais' => 'CO', 'asesor_id' => $a?->id, 'plan_id' => Plan::prueba()?->id, 'plan_vence' => today()->addDays(10)]))->save(); }

    public function test_un_negocio_gratis_por_asesor(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $anual = \App\Support\Wompi::planAnual(); $this->assertNotNull($anual);
        $a = $this->asesor('Ana', 'activo', true); $b = $this->asesor('Beto', 'activo', true); $c = $this->asesor('Caro', 'capacitacion', false);
        $this->actingAs($a->user)->get('/asesor')->assertOk()->assertSee('gratis por 1 año')->assertSee('Primero registre su negocio');
        $this->tienda('Uno', $a); $this->tienda('Dos', $a); $this->tienda('Ajena', $b); $this->tienda('Pago', $a, ['plan_id' => $anual->id]);
        $id = fn ($n) => Tienda::where('nombre', $n)->value('id');
        $ventas = Meta100::resumen()['ventas']; $pagos = PagoSuscripcion::count(); $com = Comision::count();
        $this->actingAs($a->user)->get('/asesor')->assertOk()->assertSee('<option value="' . $id('Uno') . '"', false)->assertDontSee('<option value="' . $id('Pago') . '"', false)->assertDontSee('Ajena');
        $post = fn ($u, $t) => $this->actingAs($u)->post('/asesor/negocio-gratis', ['tienda_id' => $t]);
        $post($a->user, $id('Ajena'))->assertSessionHasErrors(); $post($a->user, $id('Pago'))->assertSessionHasErrors(); $post($a->user, null)->assertSessionHasErrors();
        $post($c->user, $id('Uno'))->assertRedirect(route('curso.index'));
        $this->assertNull(NegocioGratis::usado($a));
        $post($a->user, $id('Uno'))->assertSessionHas('success');
        $t = Tienda::find($id('Uno'));
        $this->assertSame((int) $anual->id, (int) $t->plan_id);
        $this->assertSame(today()->addDays(10 + $anual->dias)->toDateString(), $t->plan_vence->toDateString());
        $post($a->user, $id('Dos'))->assertSessionHasErrors();
        $this->assertNotSame((int) $anual->id, (int) Tienda::find($id('Dos'))->plan_id);
        $this->assertSame([$ventas, $pagos, $com], [Meta100::resumen()['ventas'], PagoSuscripcion::count(), Comision::count()]);
        $this->assertSame(1, DB::table('asesor_historial')->where('asesor_id', $a->id)->where('accion', 'beneficio')->count());
        $this->actingAs($a->user)->get('/asesor')->assertOk()->assertSee('Su negocio gratis: Uno');
        $this->assertStringContainsString('ya lo usó', \App\Http\Controllers\AsistenteController::asesorContexto($a));
        $this->assertStringContainsString('BENEFICIO SIN USAR', \App\Http\Controllers\AsistenteController::asesorContexto($b));
        \Auth::logout();
        $this->get('/trabajo')->assertOk()->assertSee('Un negocio propio gratis por 1 año');
        $this->get(route('legal.terminos'))->assertOk()->assertSee('Negocio gratis del asesor');
    }

    public function test_correo_solo_a_quien_le_falta_la_prueba(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-29 19:00', 'America/Bogota'));
        $todas = CursoAsesor::obligatorias();
        $this->asesor('Lista', 'capacitacion', false, $todas); $this->asesor('Media', 'capacitacion', false, [$todas[0]]);
        $this->asesor('Activa', 'activo', true, $todas, '3009998877'); $this->asesor('Doble', 'capacitacion', false, $todas, '300 999 8877');
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.x.co', 'app.url' => 'https://pruebas.localproo.com']);
        $out = []; $m = \Mockery::mock(); $m->shouldReceive('html')->andReturnUsing(function ($h, $f) use (&$out) { $x = new class { public $to; public $s; function to($t) { $this->to = $t; return $this; } function subject($s) { $this->s = $s; return $this; } }; $f($x); if (is_string($x->to)) $out[] = [$x->to, $x->s, $h]; });
        Mail::swap($m);
        $this->artisan('asesores:solo-prueba')->assertSuccessful(); $this->assertSame([], $out);
        config(['app.url' => 'https://localproo.com']);
        $this->artisan('asesores:solo-prueba')->assertSuccessful(); $this->artisan('asesores:solo-prueba')->assertSuccessful();
        $this->assertSame(['lista@ng.co'], array_column($out, 0));
        $this->assertStringContainsString('Hola, Lista. Ya terminó', $out[0][2]); $this->assertStringContainsString('gratis por un año', $out[0][2]);
    }
}
