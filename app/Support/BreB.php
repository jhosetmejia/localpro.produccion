<?php

namespace App\Support;

use App\Models\Ajuste;

/**
 * 2026-12-19 (Jhoset): Wompi cobra mucha comisión. Bre-B (pagos inmediatos del Banco de la República) permite recibir
 * a una llave (celular, correo, cédula o código de comercio) sin pasar por la pasarela.
 * Se activa poniendo la llave en Admin → Planes y cobros. Vacía = todo sigue como antes (solo Wompi).
 * No hay API del banco: la persona sube el comprobante y el súper admin lo aprueba en Admin → Pagos Bre-B.
 */
class BreB
{
    public static function llave(): string
    {
        return trim((string) self::ajuste('breb_llave'));
    }

    public static function titular(): string
    {
        return trim((string) self::ajuste('breb_titular'));
    }

    public static function banco(): string
    {
        return trim((string) self::ajuste('breb_banco'));
    }

    /** Imagen del QR que da la app del banco (opcional), en el disco público. */
    public static function qrUrl(): ?string
    {
        $p = trim((string) self::ajuste('breb_qr'));

        return $p !== '' ? asset('storage/'.$p) : null;
    }

    public static function activo(): bool
    {
        return self::llave() !== '';
    }

    private static function ajuste(string $clave): ?string
    {
        try {
            return Ajuste::valor($clave, '');
        } catch (\Throwable $e) {
            return '';
        }
    }
}
