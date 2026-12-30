<?php

namespace Tests\Feature;

use App\Models\{Caja, PagoAnunciado, RedCuenta, Tienda, User};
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
        $u = fn ($n, $tid, $rol) => tap(tap((new User)->forceFill(['name' => $n, 'email' => strtolower($n) . '@voz.co', 'password' => Hash::make('secreto123'), 'tienda_id' => $tid]))->save())->assignRole($rol);
        $dueno = $u('Duenav', $t->id, 'dueno'); $vend = $u('Vendev', $t->id, 'vendedor'); $otro = $u('Otrov', $t2->id, 'dueno');

        $this->actingAs($dueno)->get('/pagos-en-voz')->assertOk()->assertSee('Conectar mi correo');
        $this->actingAs($vend)->get('/pagos-en-voz')->assertForbidden();
        $cta = (new RedCuenta)->forceFill(['tienda_id' => $t->id, 'tipo' => 'correo', 'page_id' => 'correo:abril@prueba.co', 'page_nombre' => 'abril@prueba.co', 'page_token' => json_encode(['email' => 'abril@prueba.co', 'usuario' => 'x', 'clave' => 'x', 'imap_host' => 'tcp://127.0.0.1', 'imap_port' => 1]), 'estado' => 'activa']);
        $cta->save();

        // Otra tienda no puede usar ese correo
        $this->actingAs($otro)->post('/pagos-en-voz', ['cuenta' => $cta->id, 'activo' => 1])->assertSessionHasErrors();
        $this->assertFalse(PagosVoz::activo($t2));
        $this->actingAs($dueno)->post('/pagos-en-voz', ['cuenta' => $cta->id, 'activo' => 1, 'nombre' => 1])->assertSessionHasNoErrors()->assertRedirect('/pagos-en-voz');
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
        $this->actingAs($dueno)->post('/pagos-en-voz', ['cuenta' => $cta->id])->assertSessionHasNoErrors();
        $this->actingAs($dueno)->get('/pos')->assertOk()->assertDontSee('Activar voz de pagos');
        Dkim::$dns = null;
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
        $cta = (new RedCuenta)->forceFill(['tienda_id' => $t->id, 'tipo' => 'correo', 'page_id' => 'correo:i@prueba.co', 'page_nombre' => 'i@prueba.co', 'page_token' => json_encode(['email' => 'abril@prueba.co', 'usuario' => 'x', 'clave' => 'x', 'imap_host' => 'tcp://127.0.0.1', 'imap_port' => 19143]), 'estado' => 'activa']);
        $cta->save();
        PagosVoz::guardar($t->id, ['activo' => true, 'cuenta' => $cta->id, 'nombre' => true]);
        PagosVoz::revisarSiToca($t->id);
        $q = fn () => PagoAnunciado::withoutGlobalScopes()->where('tienda_id', $t->id);
        $this->assertSame(0, $q()->count());
        PagosVoz::revisarSiToca($t->id);
        $this->assertSame(0, $q()->count(), 'no revisa más seguido de lo permitido');
        $this->travel(PagosVoz::CADA + 1)->seconds();
        PagosVoz::revisarSiToca($t->id);
        proc_terminate($pr);
        $this->assertSame([1, 12000.0, true], [$q()->count(), $q()->first()?->monto, (bool) $q()->first()?->anunciar]);
        Dkim::$dns = null;
    }
}
