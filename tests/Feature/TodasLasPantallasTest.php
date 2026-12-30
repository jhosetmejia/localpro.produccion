<?php

namespace Tests\Feature;

use App\Models\{Plan, Tienda, User};
use App\Support\TiendaActual;
use Illuminate\Support\Facades\{Hash, Http, Route};
use Tests\TestCase;

// Abre todas las pantallas sin parámetros como visitante, dueño, vendedor y administrador: ninguna puede dar error 500
class TodasLasPantallasTest extends TestCase
{
    // Salen a otros servicios o cierran la sesión
    private const SALTAR = '#logout|salir|google|facebook|meta/|conectar|callback|oauth|webhook|stream|_ignition|sanctum#i';

    public function test_ninguna_pantalla_da_error(): void
    {
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response([], 200)]);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $personas = ['visitante' => null];
        foreach (['ropa', 'restaurante', 'odontologia'] as $tipo) {
            $t = (new Tienda)->forceFill(['nombre' => "Pantallas $tipo", 'slug' => "pantallas-$tipo", 'codigo' => 'PAN' . strtoupper(substr($tipo, 0, 3)), 'estado' => 'activa', 'tipo_negocio' => $tipo, 'onboarding_completo' => true, 'departamento' => 'Nariño', 'ciudad' => 'Pasto', 'telefono' => '3000000000', 'pais' => 'CO', 'plan_id' => Plan::where('nombre', 'Anual')->first()->id, 'plan_vence' => today()->addYear()]);
            $t->save();
            foreach (['dueno', 'vendedor'] as $rol) {
                $u = (new User)->forceFill(['name' => ucfirst($rol), 'email' => "$rol@pantallas-$tipo.co", 'password' => Hash::make('secreto123'), 'tienda_id' => $t->id]);
                $u->save(); $u->assignRole($rol);
                $personas["$rol de $tipo"] = $u;
            }
        }
        $personas['administrador general'] = User::where('es_superadmin', true)->orderBy('id')->first();

        $rutas = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => in_array('GET', $r->methods(), true) && !str_contains($r->uri(), '{') && !$r->getDomain() && !preg_match(self::SALTAR, $r->uri()))
            ->map(fn ($r) => '/' . ltrim($r->uri(), '/'))->unique()->values();
        $this->assertGreaterThan(100, $rutas->count());

        $fallas = []; $bien = 0; $abrio = [];
        foreach ($personas as $quien => $u) {
            foreach ($rutas as $ruta) {
                $this->app['auth']->forgetGuards(); $this->flushSession(); TiendaActual::set($u?->tienda_id);
                $nivel = ob_get_level();
                if ($u) $this->actingAs($u);
                $r = $this->get($ruta);
                while (ob_get_level() > $nivel) ob_end_clean();
                if ($r->getStatusCode() < 500) { $bien++; if ($r->getStatusCode() === 200) $abrio[$quien] = ($abrio[$quien] ?? 0) + 1; continue; }
                $e = $r->exception;
                $fallas[$ruta . ' ' . ($e ? substr($e->getMessage(), 0, 160) . ' @' . basename($e->getFile()) . ':' . $e->getLine() : $r->getStatusCode())][] = $quien;
            }
        }
        fwrite(STDERR, "\nPantallas abiertas sin error: $bien (" . $rutas->count() . " direcciones). Se vieron completas: " . json_encode($abrio, JSON_UNESCAPED_UNICODE) . "\n");
        foreach ($personas as $quien => $u) $this->assertGreaterThan(20, $abrio[$quien] ?? 0, "$quien casi no pudo abrir pantallas: el ensayo no está revisando nada");
        $this->assertSame([], array_map(fn ($q) => implode(', ', $q), $fallas));
    }
}
