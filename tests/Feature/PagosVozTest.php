<?php

namespace Tests\Feature;

use App\Models\{Caja, CorreoPago, PagoAnunciado, Tienda, User};
use App\Support\{Dkim, PagosVoz, TiendaActual};
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PagosVozTest extends TestCase
{
    private $llave;

    private function correo(string $texto, array $o = []): string
    {
        $o += ['de' => 'notificaciones@nequi.com.co', 'para' => 'abril@prueba.co', 'd' => 'nequi.com.co', 'fecha' => now()->toRfc2822String()];
        $h = ['from' => 'Banco <' . $o['de'] . '>', 'to' => $o['para'], 'subject' => 'Aviso ' . uniqid(), 'date' => $o['fecha']];
        $bh = base64_encode(hash('sha256', $texto . "\r\n", true));
        $sig = "v=1; a=rsa-sha256; c=relaxed/relaxed; d={$o['d']}; s=s1; h=from:to:subject:date; bh=$bh; b=";
        $datos = implode('', array_map(fn ($k) => "$k:{$h[$k]}\r\n", array_keys($h))) . 'dkim-signature:' . $sig;
        openssl_sign($datos, $f, $this->llave, OPENSSL_ALGO_SHA256);
        return "DKIM-Signature: $sig" . base64_encode($f) . "\r\n" . implode('', array_map(fn ($k) => ucfirst($k) . ": {$h[$k]}\r\n", array_keys($h))) . "\r\n$texto\r\n";
    }

    public function test_pagos_en_voz(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $this->llave = openssl_pkey_new(['private_key_bits' => 2048]);
        $pub = preg_replace('/-----.*?-----|\s/', '', openssl_pkey_get_details($this->llave)['key']);
        Dkim::$dns = fn ($n) => preg_match('/^s1\._domainkey\.(nequi\.com\.co|ayn\.notificacionesbancolombia\.com)$/', $n) ? "v=DKIM1; p=$pub" : null;

        $tienda = fn ($n) => tap((new Tienda)->forceFill(['nombre' => "Voz $n", 'slug' => "voz-$n", 'codigo' => "VOZ$n", 'estado' => 'activa', 'tipo_negocio' => 'ropa', 'onboarding_completo' => true, 'departamento' => 'Nariño', 'ciudad' => 'Pasto', 'telefono' => '3000000000', 'pais' => 'CO']))->save();
        $t = $tienda(1); $t2 = $tienda(2);
        $anual = \App\Models\Plan::where('nombre', 'Anual')->first(); $gratis = \App\Models\Plan::gratis();
        $t->forceFill(['plan_id' => $anual->id, 'plan_vence' => today()->addYear()])->save();
        $t2->forceFill(['plan_id' => $gratis->id, 'plan_vence' => null])->save();
        $this->assertSame([true, false], [\App\Support\Pro::tiene($t->fresh()), \App\Support\Pro::tiene($t2->fresh())]);
        $u = fn ($n, $tid, $rol) => tap(tap((new User)->forceFill(['name' => $n, 'email' => strtolower($n) . '@voz.co', 'password' => Hash::make('secreto123'), 'tienda_id' => $tid]))->save())->assignRole($rol);
        $dueno = $u('Duenav', $t->id, 'dueno'); $vend = $u('Vendev', $t->id, 'vendedor'); $otro = $u('Otrov', $t2->id, 'dueno');

        $this->actingAs($dueno)->get('/pagos-en-voz')->assertOk()->assertSee('Agregar mi correo');
        $this->actingAs($vend)->get('/pagos-en-voz')->assertForbidden();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        // Sin correo no se enciende; un servidor que no contesta o un proveedor inventado no se guardan
        $this->actingAs($dueno)->post('/pagos-en-voz', ['activo' => 1])->assertSessionHasErrors();
        PagosVoz::$servidor = ['tcp://127.0.0.1', 1];
        $nuevo = ['proveedor' => 'gmail', 'email' => 'Abril@prueba.co', 'clave' => 'abcd efgh ijkl mnop'];
        $this->actingAs($dueno)->post('/pagos-en-voz/correos', $nuevo)->assertSessionHasErrors();
        $this->actingAs($dueno)->post('/pagos-en-voz/correos', ['proveedor' => '10.0.0.1'] + $nuevo)->assertSessionHasErrors('proveedor');
        $this->actingAs($vend)->post('/pagos-en-voz/correos', $nuevo)->assertForbidden();
        $this->assertSame(0, CorreoPago::withoutGlobalScopes()->count());
        CorreoPago::withoutGlobalScopes()->create(['tienda_id' => $t->id, 'email' => 'abril@prueba.co', 'proveedor' => 'gmail', 'clave' => 'secretisima']);
        $cta = CorreoPago::withoutGlobalScopes()->first();
        $this->assertStringNotContainsString('secretisima', \DB::table('correos_pagos')->value('clave'), 'la clave queda cifrada');
        $this->assertStringNotContainsString('secretisima', $this->actingAs($dueno)->get('/pagos-en-voz')->assertOk()->assertSee('abril@prueba.co')->getContent());
        // Otra tienda no lo ve, no lo quita y no enciende con él
        $this->actingAs($otro)->get('/pagos-en-voz')->assertOk()->assertDontSee('abril@prueba.co')->assertSee('Pagos en voz es una función Pro')->assertDontSee('Probar y agregar');
        $this->actingAs($otro)->post('/pagos-en-voz/correos', $nuevo)->assertSessionHasErrors();
        $t2->forceFill(['plan_vence' => today()->addDays(10)])->save();
        $this->assertTrue(\App\Support\Pro::tiene($t2->fresh()), 'el mes de prueba tiene todo');
        $t2->forceFill(['plan_vence' => today()->subDay()])->save();
        $this->assertFalse(\App\Support\Pro::tiene($t2->fresh()));
        $t2->forceFill(['plan_vence' => null])->save();
        $this->actingAs($otro)->delete('/pagos-en-voz/correos/' . $cta->id)->assertNotFound();
        $this->actingAs($vend)->delete('/pagos-en-voz/correos/' . $cta->id)->assertForbidden();
        $this->actingAs($otro)->post('/pagos-en-voz', ['activo' => 1])->assertSessionHasErrors();
        $this->assertFalse(PagosVoz::activo($t2));
        $this->actingAs($dueno)->post('/pagos-en-voz', ['activo' => 1, 'nombre' => 1])->assertSessionHasNoErrors()->assertRedirect('/pagos-en-voz');
        $this->assertTrue(PagosVoz::activo($t));

        $p = fn ($c) => PagosVoz::procesar($t->id, 'abril@prueba.co', $c);
        $ultimo = fn () => PagoAnunciado::withoutGlobalScopes()->latest('id')->first();
        $total = fn () => PagoAnunciado::withoutGlobalScopes()->count();
        $bueno = $this->correo('Recibiste 50.000 de Laura Prueba el 30 de diciembre de 2026 a las 9:05 a.m, desde el banco Uno.');
        $this->assertTrue($p($bueno)); $this->assertTrue($p($bueno));
        $this->assertSame([1, 50000.0, true, 'Laura Prueba'], [$total(), $ultimo()->monto, $ultimo()->anunciar, $ultimo()->pagador], 'el mismo aviso cuenta una vez');
        $primero = $ultimo()->id;
        $p($this->correo('Bancolombia: ABRIL, recibiste un pago de ANA GOMEZ por $1,200,000.00 en tu cuenta *1234 conectado a la llave @abril', ['de' => 'alertasynotificaciones@ayn.notificacionesbancolombia.com', 'd' => 'ayn.notificacionesbancolombia.com']));
        $this->assertSame([2, 1200000.0, true, 'Bancolombia'], [$total(), $ultimo()->monto, $ultimo()->anunciar, $ultimo()->banco]);

        // Lo que NO debe sonar
        $p(str_replace('50.000', '90.000', $this->correo('Recibiste 50.000 de Malo Uno el 30 de diciembre'))); $this->assertFalse($ultimo()->anunciar);
        $p($this->correo('Recibiste 70.000 de Malo Dos el 30 de diciembre', ['para' => 'malo@otro.co'])); $this->assertFalse($ultimo()->anunciar, 'aviso de otra persona reenviado');
        $p($this->correo('Recibiste 70.000 de Malo Tres el 30 de diciembre', ['d' => 'malo.co'])); $this->assertFalse($ultimo()->anunciar);
        $p($this->correo('Recibiste 70.000 de Tarde Uno el 30 de diciembre', ['fecha' => now()->subHours(2)->toRfc2822String()])); $this->assertFalse($ultimo()->anunciar);
        $n = $total();
        $p($this->correo('Enviaste 50.000 a Pedro el 30 de diciembre')); $p($this->correo('Recibiste 5.000 de X Y el 3', ['de' => 'a@nequi.com.co.malo.co'])); $this->assertSame($n, $total());
        Dkim::$dns = fn () => null;
        $this->assertFalse($p($this->correo('Recibiste 80.000 de Red Caida el 30 de diciembre')), 'si falla el DNS se reintenta');

        // La caja: el vendedor oye, la otra tienda no
        $r = $this->actingAs($vend)->getJson('/pagos-en-voz/estado?desde=0')->assertOk()->assertJsonCount(2, 'pagos');
        $r->assertJsonPath('pagos.0.frase', 'Pago recibido: 50000 pesos, de Laura Prueba');
        $this->actingAs($vend)->getJson('/pagos-en-voz/estado?desde=' . $primero)->assertJsonCount(1, 'pagos');
        $this->actingAs($vend)->getJson('/pagos-en-voz/estado')->assertJsonCount(0, 'pagos');
        $this->actingAs($otro)->getJson('/pagos-en-voz/estado?desde=0')->assertExactJson(['activo' => false]);
        TiendaActual::set($t->id);
        Caja::create(['user_id' => $dueno->id, 'abierta_en' => now(), 'monto_inicial' => 0, 'estado' => 'abierta']);
        $this->actingAs($dueno)->get('/pos')->assertOk()->assertSee('Activar voz de pagos');
        $this->actingAs($dueno)->get('/pagos-en-voz')->assertOk()->assertSee('Probar sonido')->assertSee('Laura Prueba');
        // Se acaba el plan: deja de sonar sin borrar nada
        $t->forceFill(['plan_id' => $gratis->id, 'plan_vence' => null])->save();
        $this->assertFalse(PagosVoz::activo($t->fresh())); $this->assertSame(1, CorreoPago::withoutGlobalScopes()->count());
        $t->forceFill(['plan_id' => $anual->id, 'plan_vence' => today()->addYear()])->save();
        $this->actingAs($dueno)->post('/pagos-en-voz', [])->assertSessionHasNoErrors();
        $this->actingAs($dueno)->get('/pos')->assertOk()->assertDontSee('Activar voz de pagos');
        $this->actingAs($dueno)->delete('/pagos-en-voz/correos/' . $cta->id)->assertSessionHasNoErrors();
        $this->assertSame(0, CorreoPago::withoutGlobalScopes()->count());
        Dkim::$dns = null; PagosVoz::$servidor = null;
    }

    public function test_lectura_del_correo(): void
    {
        // Servidor IMAP de mentira: la primera vez solo marca desde dónde empieza; la segunda trae el aviso nuevo
        $this->llave = openssl_pkey_new(['private_key_bits' => 2048]);
        $pub = preg_replace('/-----.*?-----|\s/', '', openssl_pkey_get_details($this->llave)['key']);
        Dkim::$dns = fn () => "v=DKIM1; p=$pub";
        file_put_contents('/tmp/pv.eml', $this->correo('Recibiste 12.000 de Imap Prueba el 30 de diciembre'));
        file_put_contents('/tmp/pv.php', <<<'S'
        <?php $s = stream_socket_server('tcp://127.0.0.1:19143'); $v = 0; touch('/tmp/pv.listo');
        while ($c = stream_socket_accept($s, 30)) { $v++; fwrite($c, "* OK\r\n");
          while (($l = fgets($c)) !== false) { [$t, $r] = explode(' ', trim($l), 2);
            if (str_starts_with($r, 'EXAMINE')) fwrite($c, "* OK [UIDVALIDITY 7] ok\r\n");
            if (str_starts_with($r, 'UID SEARCH')) fwrite($c, '* SEARCH ' . (str_contains($r, 'FROM') ? ($r === 'UID SEARCH UID 6:* OR FROM "nequi.com.co" FROM "notificacionesbancolombia.com"' ? 6 : '') : 5) . "\r\n");
            if (str_starts_with($r, 'UID FETCH')) { $m = file_get_contents('/tmp/pv.eml'); fwrite($c, '* 1 FETCH (BODY[]<0> {' . strlen($m) . "}\r\n$m)\r\n"); }
            fwrite($c, "$t OK listo\r\n"); if ($r === 'LOGOUT') break; } fclose($c); }
        S);
        @unlink('/tmp/pv.listo');
        $pr = proc_open(['php', '/tmp/pv.php'], [], $x);
        for ($i = 0; $i < 50 && !file_exists('/tmp/pv.listo'); $i++) usleep(100000);
        $t = tap((new Tienda)->forceFill(['nombre' => 'Voz 3', 'slug' => 'voz-3', 'codigo' => 'VOZ3', 'estado' => 'activa', 'tipo_negocio' => 'ropa', 'onboarding_completo' => true, 'departamento' => 'Nariño', 'ciudad' => 'Pasto', 'telefono' => '3000000000', 'pais' => 'CO']))->save();
        $t = Tienda::where('slug', 'voz-3')->first();
        // Tres correos: el primero caído, los otros dos sirven (el aviso va dirigido a abril@prueba.co)
        PagosVoz::$servidor = ['tcp://127.0.0.1', 19143];
        PagosVoz::conectar($t->id, 'gmail', 'otro@prueba.co', 'x'); PagosVoz::conectar($t->id, 'gmail', 'abril@prueba.co', 'x', 'Nequi de María');
        $this->assertSame(['7:5', '7:5'], CorreoPago::withoutGlobalScopes()->where('tienda_id', $t->id)->pluck('leido')->all());
        CorreoPago::withoutGlobalScopes()->where('email', 'otro@prueba.co')->update(['clave' => 'dañada']); // no se puede descifrar: falla solo ese
        PagosVoz::guardar($t->id, ['activo' => true, 'nombre' => true]);
        $q = fn () => PagoAnunciado::withoutGlobalScopes()->where('tienda_id', $t->id);
        PagosVoz::revisarSiToca($t->id);
        $this->assertSame(0, $q()->count(), 'la primera vuelta solo marca desde dónde empieza');
        PagosVoz::revisarSiToca($t->id);
        $this->assertSame(0, $q()->count(), 'no revisa más seguido de lo permitido');
        for ($i = 0; $i < 2; $i++) { $this->travel(PagosVoz::CADA + 1)->seconds(); PagosVoz::revisarSiToca($t->id); }
        $this->assertStringContainsString('otro@prueba.co', (string) PagosVoz::error($t->id));
        $this->assertStringNotContainsString('abril@prueba.co', (string) PagosVoz::error($t->id));
        $this->assertSame('Nequi de María', $q()->first()?->cuenta);
        proc_terminate($pr);
        $this->assertSame([1, 12000.0, true], [$q()->count(), $q()->first()?->monto, (bool) $q()->first()?->anunciar]);
        Dkim::$dns = null; PagosVoz::$servidor = null;
    }
}
