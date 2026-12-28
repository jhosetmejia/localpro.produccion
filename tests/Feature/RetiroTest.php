<?php
namespace Tests\Feature;

use App\Models\{Caja, Tienda, User};
use App\Support\TiendaActual;
use Illuminate\Support\Facades\{Artisan, DB, Hash};
use Tests\TestCase;

class RetiroTest extends TestCase
{
    public function test_retiro_completo(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $t = new Tienda;
        $t->forceFill(['nombre' => 'Prueba', 'slug' => 'prueba-r', 'codigo' => 'PRB1', 'estado' => 'activa', 'onboarding_completo' => true, 'departamento' => 'Nariño', 'ciudad' => 'Pasto', 'telefono' => '3000000000', 'pais' => 'CO'])->save();
        $n = fn ($x) => tap((new User)->forceFill(['name' => $x, 'email' => strtolower($x) . '@x.co', 'password' => Hash::make('secreto123'), 'tienda_id' => $t->id]))->save();
        $dueno = $n('Duena'); $dueno->assignRole('dueno');
        $v = $n('Darly'); $v->assignRole('vendedor');
        TiendaActual::set($t->id);
        $c = Caja::create(['user_id' => $v->id, 'abierta_en' => now(), 'monto_inicial' => 0, 'estado' => 'abierta']);

        // Caja del jefe abierta por error: se anula; con movimientos o siendo vendedor, no
        $j = Caja::create(['user_id' => $dueno->id, 'abierta_en' => now()->subDays(70), 'monto_inicial' => 25000, 'estado' => 'abierta', 'nota_apertura' => 'Primera caja']);
        $this->actingAs($dueno)->get('/cajas/' . $j->id)->assertOk()->assertSee('Anular caja')->assertSee('Primera caja');
        $this->actingAs($v)->post("/cajas/{$c->id}/anular", ['motivo_anular' => 'xxx'])->assertForbidden();
        $this->actingAs($dueno)->post("/cajas/{$j->id}/anular", [])->assertSessionHasErrors('motivo_anular');
        DB::table('caja_retiros')->insert(['tienda_id' => $t->id, 'caja_id' => $j->id, 'valor' => 5, 'recibe' => 'x', 'created_at' => now()]);
        $this->actingAs($dueno)->post("/cajas/{$j->id}/anular", ['motivo_anular' => 'error'])->assertSessionHasErrors('motivo_anular');
        DB::table('caja_retiros')->delete();
        $this->actingAs($dueno)->post("/cajas/{$j->id}/anular", ['motivo_anular' => 'Se abrió por error'])->assertRedirect(route('cajas.index'));
        $this->assertSame('anulada', DB::table('cajas')->find($j->id)->estado);
        $this->assertNull(Caja::abiertaDe($dueno->id));
        $this->actingAs($dueno)->get('/cajas')->assertOk()->assertSee('Anulada');
        $this->actingAs($dueno)->get('/cajas/' . $j->id)->assertOk()->assertSee('Se abrió por error');
        $this->actingAs($dueno)->get('/cajas/' . $j->id . '/reporte')->assertRedirect();

        // Con la caja abierta la pantalla lo avisa y el servidor no deja
        $this->actingAs($dueno)->get('/users')->assertOk()->assertSee('Tiene abierta la caja #' . $c->id)->assertSee('Cerrar su caja');
        $this->actingAs($dueno)->delete('/users/' . $v->id)->assertRedirect(route('users.index'))->assertSessionHas('error');
        $this->assertNull($v->fresh()->retirado_en);
        $this->assertTrue($v->fresh()->hasRole('vendedor'));

        // Se cierra la caja y ahora sí
        $this->actingAs($dueno)->post("/cajas/{$c->id}/cerrar", ['efectivo_contado' => 0])->assertRedirect();
        $this->assertSame('cerrada', DB::table('cajas')->find($c->id)->estado);
        $this->actingAs($dueno)->delete('/users/' . $v->id, ['motivo' => 'Renuncia'])->assertSessionHas('success');
        $f = $v->fresh();
        $this->assertNotNull($f->retirado_en);
        $this->assertSame([$t->id, $dueno->id, 'Renuncia', null], [(int) $f->retirado_de, (int) $f->retirado_por, $f->retirado_motivo, $f->tienda_id]);
        $this->assertSame('Darly (ex empleado)', $f->name);
        $this->assertCount(0, $f->roles);
        $this->actingAs($dueno)->get('/users')->assertOk()->assertSee('Ex empleados')->assertSee('Renuncia');
        $this->actingAs($dueno)->get('/cajas')->assertOk()->assertSee('Se retiró el');
        $this->actingAs($dueno)->get('/cajas/' . $c->id)->assertOk()->assertSee('se retiró el');

        // Sesión vieja en el celular del ex empleado
        $this->actingAs($f)->get(route('panel'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->actingAs($f)->getJson(route('panel'))->assertStatus(401);
        // No puede volver a entrar
        auth()->logout();
        $this->post('/login', ['email' => 'darly@x.co', 'password' => 'secreto123']);
        $this->assertGuest();
        // Otro negocio no lo ve
        $t2 = $t->replicate()->forceFill(['slug' => 'prueba-r2', 'codigo' => 'PRB2']); $t2->save();
        $d2 = $n('Otro'); $d2->forceFill(['tienda_id' => $t2->id])->save(); $d2->assignRole('dueno');
        $this->actingAs($d2)->get('/users')->assertOk()->assertDontSee('Darly');

        // Retirados de antes: se rescata la fecha del correo
        Artisan::call('migrate:rollback', ['--step' => 1, '--force' => true]);
        DB::table('users')->where('id', $f->id)->update(['email' => 'retirado-' . $f->id . '-1764300000@localproo.invalid']);
        Artisan::call('migrate', ['--force' => true]);
        $r = DB::table('users')->find($f->id);
        $this->assertSame(date('Y-m-d H:i:s', 1764300000), $r->retirado_en);
        $this->assertSame($t->id, (int) $r->retirado_de);
        $this->assertNull(DB::table('users')->find($dueno->id)->retirado_en);
    }
}
