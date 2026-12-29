<?php
namespace Tests\Feature;
use App\Models\{Ajuste, Asesor, User};
use Illuminate\Support\Facades\{Hash, Mail};
use Tests\TestCase;
class FerreteriasTest extends TestCase
{
    public function test_material_blog_y_correo(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $u = function ($n, $activo, $curso) {
            $x = (new User)->forceFill(['name' => "$n Prueba", 'email' => strtolower($n) . '@fx.co', 'password' => Hash::make('secreto123')]); $x->save();
            Asesor::create(['user_id' => $x->id, 'cargo' => 'asesor', 'pais' => 'CO', 'codigo' => 'LCP-9' . $x->id, 'activo' => $activo, 'estado' => $activo ? 'activo' : 'inactivo', 'curso_aprobado_at' => $curso ? now() : null]);
            return $x->fresh();
        };
        $a = $u('Ana', true, true); $b = $u('Beto', false, true); $c = $u('Caro', true, false);
        // sin sesión -> login -> directo al material
        $this->get('/asesor/ferreterias')->assertRedirect(route('login'));
        $this->post('/login', ['email' => 'ana@fx.co', 'password' => 'secreto123'])->assertRedirect('/asesor/ferreterias');
        $r = $this->get('/asesor/ferreterias')->assertOk()->assertSee('ferreterias?asesor=' . $a->asesor->codigo)->assertDontSee('{enlace}');
        $this->assertSame(8, substr_count($r->getContent(), 'data-compartir'));
        $this->get('/asesor/estados')->assertOk()->assertSee('0:29')->assertSee('0:16')->assertSee('Todo para vender a ferreterías');
        $this->get('/asesor')->assertOk()->assertSee('Venda a ferreterías');
        \Auth::logout(); $this->flushSession();
        // entrar normal sigue llevando al panel, y el destino no acepta otra dirección
        $this->withSession(['url.intended' => 'https://malo.com/otra'])->post('/login', ['email' => 'ana@fx.co', 'password' => 'secreto123'])->assertRedirect(route('panel'));
        \Auth::logout(); $this->flushSession();
        $this->actingAs($c)->get('/asesor/ferreterias')->assertRedirect(route('curso.index'));
        \Auth::logout();
        $this->get('/blog/programa-para-ferreterias')->assertOk()->assertSee('img/ferreterias/og.jpg')->assertSee('FAQPage')->assertSee('tipo=ferreteria');
        $this->get('/blog')->assertOk()->assertSee('Programa para ferreterías');
        $this->get('/ferreterias')->assertOk()->assertSee('Guía para ferreterías');
        // correo: fuera de producción no sale; en producción una vez y solo a activos con curso
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.x.co', 'app.url' => 'https://pruebas.localproo.com']);
        Mail::shouldReceive('html')->never();
        $this->artisan('asesores:ferreterias')->assertSuccessful();
        $this->assertNull(Ajuste::valor('asesor_ferreterias_tanda'));
        Mail::clearResolvedInstances(); \Mockery::close();
        config(['app.url' => 'https://localproo.com']);
        $a1 = []; $m = \Mockery::mock(); $m->shouldReceive('html')->andReturnUsing(function ($h, $f) use (&$a1) { $x = new class { public $to; public $s; function to($t) { $this->to = $t; return $this; } function subject($s) { $this->s = $s; return $this; } }; $f($x); $a1[] = [$x->to, $x->s, $h]; });
        Mail::swap($m);
        $this->artisan('asesores:ferreterias')->assertSuccessful(); $this->artisan('asesores:ferreterias')->assertSuccessful();
        $gente = array_values(array_filter($a1, fn ($x) => is_string($x[0])));
        $this->assertSame(['ana@fx.co'], array_column($gente, 0));
        $this->assertStringContainsString('Hola, Ana', $gente[0][2]);
    }
}
