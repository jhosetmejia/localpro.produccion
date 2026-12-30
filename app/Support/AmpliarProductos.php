<?php

namespace App\Support;

use App\Models\Ajuste;
use App\Models\PagoSuscripcion;
use App\Models\Tienda;
use Illuminate\Support\Str;

/**
 * Paquetes de productos extra para planes pagos (ej. $20.000 por cada 100 productos más).
 * El precio y la cantidad se cambian en Admin → Planes y cobros.
 * 2026-12-29 (Jhoset): se paga en línea desde Mi plan (pago único) y el límite sube solo al aprobarse; ya no manda a WhatsApp.
 */
class AmpliarProductos
{
    public static function cantidad(): int
    {
        return max(1, (int) Ajuste::valor('productos_paquete_cantidad', 100));
    }

    public static function precio(): int
    {
        return max(0, (int) Ajuste::valor('productos_paquete_precio', 20000));
    }

    // Precio del paquete en dólares (negocios de Venezuela)
    public static function precioUsd(): float
    {
        return max(0, (float) Ajuste::valor('productos_paquete_precio_usd', 5));
    }

    // Precio del paquete en la moneda de cobro de la tienda (la actual si no se indica)
    public static function precioPara(?Tienda $tienda = null): float
    {
        $tienda ??= TiendaActual::tienda();
        $m = $tienda?->moneda_cobro ?? Moneda::COP;
        return Moneda::esExtranjera($m) ? Moneda::convertir(self::precioUsd(), Moneda::USD, $m) : self::precio();
    }

    public static function precioTexto(?Tienda $tienda = null, int $paquetes = 1): string
    {
        $tienda ??= TiendaActual::tienda();
        return Moneda::formato(self::precioPara($tienda) * $paquetes, $tienda?->moneda_cobro ?? Moneda::COP);
    }

    /** Frase corta: "$20.000 por cada 100 productos más" (US$5 o su valor en Bs en Venezuela) */
    public static function oferta(?Tienda $tienda = null): string
    {
        return self::precioTexto($tienda) . ' por cada ' . self::cantidad() . ' productos más (pago único)';
    }

    /** Crea el pago pendiente de un paquete. Al aprobarse (PagoSuscripcion::aprobar) se suman los productos. */
    public static function crearPago(Tienda $tienda, ?int $usuario, ?string $nota = null): PagoSuscripcion
    {
        $moneda = $tienda->moneda_cobro;
        $monto = round(self::precioPara($tienda), 2);
        return PagoSuscripcion::create([
            'tienda_id' => $tienda->id,
            'plan_id' => null, // no es un plan: así no cuenta como venta ni renovación
            'productos_extra' => self::cantidad(),
            'monto' => $monto,
            'moneda' => $moneda,
            'cobro_cop' => Moneda::esExtranjera($moneda) ? Moneda::aCop($monto, $moneda) : null,
            'metodo' => 'wompi',
            'referencia' => 'LP-EXT-' . $tienda->id . '-' . now()->format('ymdHis') . '-' . Str::upper(Str::random(4)),
            'estado' => 'pendiente',
            'registrado_por' => $usuario,
            'nota' => $nota,
        ]);
    }
}
