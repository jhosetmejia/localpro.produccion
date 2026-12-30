<?php

namespace App\Support;

/**
 * 2026-12-30: entiende los correos con los que el banco avisa que ENTRÓ un pago.
 * Para agregar un banco: su dominio en BANCOS y, si hace falta, su forma de escribir en leer().
 */
class AvisosBanco
{
    /** dominio que firma y envía => nombre */
    public const BANCOS = [
        'nequi.com.co' => 'Nequi',
        'notificacionesbancolombia.com' => 'Bancolombia',
    ];

    /** [dominio, nombre] según el remitente, o null si no es de un banco conocido. */
    public static function banco(?string $remitente): ?array
    {
        $d = strtolower(trim((string) strrchr((string) $remitente, '@'), '@ '));
        foreach (self::BANCOS as $dominio => $nombre) {
            if (Dkim::esDe($d, $dominio)) return [$dominio, $nombre];
        }
        return null;
    }

    /**
     * null = no es un pago recibido (compra, envío, publicidad).
     * ['monto' => float|null, 'pagador' => ?string]; monto null = sí habla de plata recibida pero no se entendió.
     */
    public static function leer(string $asunto, string $texto): ?array
    {
        $t = trim(preg_replace('/[\s\x{00A0}\x{200B}\x{200C}\x{FEFF}]+/u', ' ', $texto));
        $plata = '\$?\s?(\d[\d.,]*\d|\d)';

        // Bancolombia: "recibiste un pago de ANA PEREZ por $50,000.00 en tu cuenta *1234 conectada a la llave @tienda"
        if (preg_match('/recibiste (?:un pago|una transferencia|una consignaci[oó]n)[^$]{0,20}? de (.{2,80}?) por ' . $plata . '/iu', $t, $m)) {
            return ['monto' => self::monto($m[2]), 'pagador' => self::nombre($m[1])];
        }
        // Bancolombia: "Recibiste una transferencia por $50,000.00 de ANA PEREZ en tu cuenta **1234"
        if (preg_match('/recibiste (?:un pago|una transferencia|una consignaci[oó]n) por ' . $plata . '(?: de (.{2,80}?) (?:en|a) tu )?/iu', $t, $m)) {
            return ['monto' => self::monto($m[1]), 'pagador' => self::nombre($m[2] ?? null)];
        }
        // Nequi: "Recibiste 50.000 de Ana Pérez el 30 de diciembre de 2026 a las 9:05 a.m, desde el banco ..."
        if (preg_match('/recibiste ' . $plata . ' de (.{2,80}?) el \d/iu', $t, $m)) {
            return ['monto' => self::monto($m[1]), 'pagador' => self::nombre($m[2])];
        }
        // Nequi Negocios: "Detalle de tu venta por Bre-B": solo si está aprobada y trae un único valor
        if (preg_match('/tu venta por bre-?b/iu', $asunto . ' ' . $t)) {
            if (preg_match('/rechazad|fallid|reversad|devuelt|anulad/iu', $t)) return null;
            preg_match_all('/\$\s?(\d[\d.,]*\d|\d)/u', $t, $v);
            $montos = array_values(array_unique(array_map([self::class, 'monto'], $v[1])));
            return ['monto' => count($montos) === 1 && preg_match('/aprobad|exitos/iu', $t) ? $montos[0] : null, 'pagador' => null];
        }
        // Dice que recibió plata, pero con otras palabras: se guarda para revisar y no se anuncia
        return preg_match('/recibiste (?:plata|dinero|un pago|una transferencia|una consignaci[oó]n|un env[ií]o|\$?\s?\d)/iu', $asunto . ' ' . $t) ? ['monto' => null, 'pagador' => null] : null;
    }

    /** "50.000" · "50,000.00" · "1.700.202" · "$1.00" → número */
    public static function monto(string $s): ?float
    {
        $s = trim($s, '., ');
        $centavos = 0;
        if (preg_match('/^(.+)[.,](\d{2})$/', $s, $m)) [$s, $centavos] = [$m[1], (int) $m[2]];
        $n = preg_replace('/\D/', '', $s);
        return $n === '' || strlen($n) > 11 || (int) $n + $centavos === 0 ? null : (float) ((int) $n + $centavos / 100);
    }

    private static function nombre(?string $n): ?string
    {
        $n = trim(preg_replace('/[^\p{L}\p{N} .&\'-]/u', '', (string) $n));
        return $n === '' ? null : mb_convert_case(mb_substr($n, 0, 60), MB_CASE_TITLE, 'UTF-8');
    }
}
