<?php

namespace Tests\Feature;

use App\Models\{Plan, Separado, Tienda, User};
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// Un vendedor hace el separado y otro lo entrega: la lista y el detalle dicen quién fue cada uno
class SeparadoResponsablesTest extends TestCase
{
    public function test_quien_vendio_y_quien_entrego(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $t = (new Tienda)->forceFill(['nombre' => 'Separa', 'slug' => 'separa-resp', 'codigo' => 'SEPRESP', 'estado' => 'activa', 'tipo_negocio' => 'ropa', 'onboarding_completo' => true, 'departamento' => 'Nariño', 'ciudad' => 'Pasto', 'telefono' => '3000000000', 'pais' => 'CO', 'plan_id' => Plan::where('nombre', 'Anual')->first()->id, 'plan_vence' => today()->addYear()]);
        $t->save();
        [$ana, $beto] = array_map(fn ($n) => tap(tap((new User)->forceFill(['name' => $n, 'email' => strtolower(strtok($n, ' ')) . '@separa.co', 'password' => Hash::make('secreto123'), 'tienda_id' => $t->id]))->save())->assignRole('vendedor'), ['Anabel Vende', 'Beto Entrega']);
        $s = (new Separado)->forceFill(['tienda_id' => $t->id, 'numero' => 'SEP-900001', 'cliente_nombre' => 'Cliente Uno', 'user_id' => $ana->id, 'total' => 50000, 'abonado' => 50000, 'estado' => 'activo']);
        $s->save();

        $this->actingAs($beto)->get('/separados')->assertOk()->assertSee('Anabel Vende')->assertDontSee('Entregó:');
        $this->post('/cajas/abrir', ['monto_inicial' => 50000])->assertSessionHasNoErrors();
        $this->post(route('separados.entregar', $s))->assertSessionHasNoErrors()->assertRedirect(route('separados.show', $s));

        $this->actingAs($ana)->get('/separados?ver=entregados')->assertOk()->assertSeeInOrder(['SEP-900001', 'Vendió:', 'Anabel Vende', 'Entregó:', 'Beto Entrega']);
        $this->get(route('separados.show', $s))->assertOk()->assertSee('Vendió: Anabel Vende')->assertSee('por Beto Entrega');
        // El enlace que ve el cliente no muestra a los empleados
        $this->get(\App\Http\Controllers\separadoController::urlPublica($s->fresh()))->assertOk()->assertDontSee('Beto Entrega');
    }
}
