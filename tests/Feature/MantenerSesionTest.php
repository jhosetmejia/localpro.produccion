<?php

namespace Tests\Feature;

use App\Models\{Plan, Tienda, User};
use Illuminate\Support\Facades\{Auth, Hash};
use Tests\TestCase;

// "Mantener sesión iniciada": sigue adentro cuando la sesión vence, solo si la marcó, y se corta al cambiar la clave, salir o retirarlo
class MantenerSesionTest extends TestCase
{
    private function usuario(string $n): User
    {
        $this->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Routing\Middleware\ThrottleRequests::class]);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $t = (new Tienda)->forceFill(['nombre' => "Sesion $n", 'slug' => "sesion-$n", 'codigo' => 'SES' . strtoupper($n), 'estado' => 'activa', 'tipo_negocio' => 'ropa', 'onboarding_completo' => true, 'departamento' => 'Nariño', 'ciudad' => 'Pasto', 'telefono' => '3000000000', 'pais' => 'CO', 'plan_id' => Plan::where('nombre', 'Anual')->first()->id, 'plan_vence' => today()->addYear()]);
        $t->save();
        $u = (new User)->forceFill(['name' => 'Dueno', 'email' => "dueno@sesion-$n.co", 'password' => Hash::make('secreto123'), 'tienda_id' => $t->id]);
        $u->save(); $u->assignRole('dueno');
        return $u;
    }

    private function entrar(User $u, bool $recordar): ?array
    {
        $r = $this->post('/login', ['email' => $u->email, 'password' => 'secreto123'] + ($recordar ? ['recordar' => 1] : []))->assertRedirect(route('panel'));
        $c = $r->getCookie(Auth::guard('web')->getRecallerName());
        return $c ? [$c->getName(), $c->getValue(), $c->getExpiresTime()] : null;
    }

    /** Horas después: la sesión venció y solo queda la cookie */
    private function volver(?array $c)
    {
        $this->app['auth']->forgetGuards(); $this->flushSession();
        $this->defaultCookies = [];
        return ($c ? $this->withCookie($c[0], $c[1]) : $this)->get('/cajas');
    }

    public function test_mantener_sesion_iniciada(): void
    {
        $this->get('/login')->assertOk()->assertSee('Mantener sesión iniciada');
        $u = $this->usuario('a');
        $this->assertNull($this->entrar($u, false));
        $this->volver(null)->assertRedirect(route('login'));

        $c = $this->entrar($u, true);
        $this->assertEqualsWithDelta(now()->addDays(90)->timestamp, $c[2], 120);
        $this->volver($c)->assertOk()->assertSee('Cajas');

        // Cambió la clave: ese equipo tiene que volver a entrar
        $u->fresh()->update(['password' => Hash::make('secreto123')]);
        $this->volver($c)->assertRedirect(route('login'));

        // Cerró la sesión
        $c = $this->entrar($u, true);
        $this->get('/logout');
        $this->volver($c)->assertRedirect(route('login'));

        // Lo retiraron del negocio
        $c = $this->entrar($u, true);
        User::whereKey($u->id)->update(['retirado_en' => now()]);
        $this->volver($c)->assertRedirect(route('login'));
    }
}
