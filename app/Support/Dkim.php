<?php

namespace App\Support;

/**
 * 2026-12-30: comprueba la firma DKIM (rsa-sha256) de un correo crudo. Sirve para saber si un aviso de pago lo mandó
 * de verdad el banco: el remitente se puede falsificar, la firma no.
 * Exige que la firma sea del dominio pedido y que cubra From, To y todo el cuerpo.
 */
class Dkim
{
    /** Para pruebas: fn(string $nombre): ?string con el registro TXT. */
    public static $dns = null;

    /** @return array{ok:bool, motivo:?string, temporal:bool, huella:?string} */
    public static function verificar(string $crudo, string $dominio): array
    {
        $no = fn (string $m, bool $temporal = false) => ['ok' => false, 'motivo' => $m, 'temporal' => $temporal, 'huella' => null];
        $crudo = preg_replace("/(?<!\r)\n/", "\r\n", $crudo);
        $corte = strpos($crudo, "\r\n\r\n");
        if ($corte === false) return $no('correo incompleto');
        $cuerpo = substr($crudo, $corte + 4);
        $campos = self::campos(substr($crudo, 0, $corte + 2));
        $cuantos = array_count_values(array_column($campos, 0));
        // Con dos remitentes o dos destinatarios se podría mostrar uno y firmar otro
        if (($cuantos['from'] ?? 0) !== 1 || ($cuantos['to'] ?? 0) !== 1) return $no('encabezados repetidos o incompletos');

        $motivo = 'no trae la firma del banco';
        $temporal = false;
        foreach ($campos as [$nombre, $linea]) {
            if ($nombre !== 'dkim-signature') continue;
            $t = self::etiquetas(substr($linea, strpos($linea, ':') + 1));
            $d = strtolower($t['d'] ?? '');
            if (!self::esDe($d, $dominio)) continue;
            $firmados = array_map(fn ($h) => strtolower(trim($h)), explode(':', $t['h'] ?? ''));
            if (strtolower($t['a'] ?? '') !== 'rsa-sha256' || isset($t['l']) || !in_array('from', $firmados, true) || !in_array('to', $firmados, true)) {
                $motivo = 'la firma no cubre todo el correo';
                continue;
            }
            if (isset($t['x']) && (int) $t['x'] < time()) { $motivo = 'la firma ya venció'; continue; }
            if (!preg_match('/^[A-Za-z0-9._-]+$/', $t['s'] ?? '')) continue;
            [$ch, $cb] = array_pad(explode('/', strtolower($t['c'] ?? 'simple/simple')), 2, 'simple');

            $hash = base64_encode(hash('sha256', self::cuerpo($cuerpo, $cb), true));
            if (!hash_equals($hash, preg_replace('/\s+/', '', $t['bh'] ?? ''))) { $motivo = 'el contenido fue cambiado'; continue; }

            // Encabezados firmados: si un nombre se repite, se toman de abajo hacia arriba
            $pilas = [];
            foreach ($campos as [$n, $l]) $pilas[$n][] = $l;
            $datos = '';
            foreach ($firmados as $h) {
                if (!empty($pilas[$h])) $datos .= self::encabezado(array_pop($pilas[$h]), $ch) . "\r\n";
            }
            $datos .= self::encabezado(preg_replace('/([;:\s]b\s*=)[^;]*/', '$1', $linea, 1), $ch);

            [$clave, $falloDns] = self::clave($t['s'] . '._domainkey.' . $d);
            if (!$clave) { $motivo = 'no se pudo consultar la firma del banco'; $temporal = $temporal || $falloDns; continue; }
            $firma = base64_decode(preg_replace('/\s+/', '', $t['b'] ?? ''), true);
            if ($firma && openssl_verify($datos, $firma, $clave, OPENSSL_ALGO_SHA256) === 1) {
                return ['ok' => true, 'motivo' => null, 'temporal' => false, 'huella' => hash('sha256', $firma)];
            }
            $motivo = 'la firma no es válida';
        }

        return $no($motivo, $temporal);
    }

    /** ¿El dominio es ese o un subdominio de ese? */
    public static function esDe(string $d, string $dominio): bool
    {
        return $d === $dominio || str_ends_with($d, '.' . $dominio);
    }

    /** [[nombre en minúscula, línea original con sus dobleces], ...] */
    private static function campos(string $h): array
    {
        $r = [];
        foreach (preg_split("/\r\n(?![ \t])/", rtrim($h, "\r\n")) as $l) {
            if (($p = strpos($l, ':')) !== false) $r[] = [strtolower(trim(substr($l, 0, $p))), $l];
        }
        return $r;
    }

    private static function etiquetas(string $v): array
    {
        $r = [];
        foreach (explode(';', $v) as $p) {
            if (!str_contains($p, '=')) continue;
            [$k, $x] = explode('=', $p, 2);
            $r[trim($k)] = trim($x);
        }
        return $r;
    }

    private static function encabezado(string $l, string $modo): string
    {
        if ($modo !== 'relaxed') return $l;
        [$k, $v] = explode(':', $l, 2);
        return strtolower(trim($k)) . ':' . trim(preg_replace('/[ \t]+/', ' ', str_replace("\r\n", '', $v)));
    }

    private static function cuerpo(string $c, string $modo): string
    {
        if ($modo === 'relaxed') $c = preg_replace(['/[ \t]+(?=\r\n|$)/', '/[ \t]+/'], ['', ' '], $c);
        $c = rtrim($c, "\r\n");
        return $c === '' && $modo === 'relaxed' ? '' : $c . "\r\n";
    }

    /** [llave pública o null, ¿fue una falla del DNS?] */
    private static function clave(string $nombre): array
    {
        $txt = self::$dns ? (self::$dns)($nombre) : self::consultar($nombre);
        if ($txt === null) return [null, true];
        $p = preg_replace('/\s+/', '', self::etiquetas($txt)['p'] ?? '');
        if ($p === '') return [null, false];
        $k = openssl_pkey_get_public("-----BEGIN PUBLIC KEY-----\n" . chunk_split($p, 64, "\n") . "-----END PUBLIC KEY-----\n");
        if (!$k || (openssl_pkey_get_details($k)['bits'] ?? 0) < 1024) return [null, false];
        return [$k, false];
    }

    private static function consultar(string $nombre): ?string
    {
        $guardado = \Illuminate\Support\Facades\Cache::get('dkim:' . $nombre);
        if ($guardado) return $guardado;
        foreach (@dns_get_record($nombre, DNS_TXT) ?: [] as $r) {
            $txt = isset($r['entries']) ? implode('', $r['entries']) : ($r['txt'] ?? '');
            if (str_contains($txt, 'p=')) {
                \Illuminate\Support\Facades\Cache::put('dkim:' . $nombre, $txt, 21600);
                return $txt;
            }
        }
        return null;
    }
}
