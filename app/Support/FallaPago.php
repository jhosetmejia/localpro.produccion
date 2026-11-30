<?php

namespace App\Support;

use App\Models\ErrorCliente;
use App\Models\PagoSuscripcion;

/**
 * Fallas de los pagos de planes que no pasan en el navegador de LocalPro (Wompi, PSE, bancos)
 * y por eso lp-opinion.js no las ve. Se anotan desde el servidor en Admin → Opiniones y fallas, módulo "pagos",
 * agrupadas por tipo (la misma falla suma "veces"; si vuelve a pasar después de resuelta, se reabre).
 */
class FallaPago
{
    public const MODULO = 'pagos';

    public static function registrar(string $mensaje, ?PagoSuscripcion $pago = null, array $datos = []): void
    {
        try {
            $firma = sha1(self::MODULO . '|' . preg_replace('/\d+(\.\d+)?/', '#', $mensaje));
            $ahora = now();
            if ($pago) {
                $pago->loadMissing(['tienda', 'plan']);
                $datos = array_merge([
                    'negocio' => $pago->tienda ? $pago->tienda->nombre . ' (#' . $pago->tienda_id . ')' : '#' . $pago->tienda_id,
                    'telefono' => $pago->tienda->telefono ?? null,
                    'plan' => $pago->plan->nombre ?? null,
                    'valor' => $pago->monto_texto,
                    'referencia' => $pago->referencia,
                    'medio' => data_get($pago->respuesta, 'payment_method_type'),
                    'creado' => optional($pago->created_at)->format('d/m/Y H:i'),
                ], $datos);
            }
            $datos = array_filter($datos, fn ($v) => $v !== null && $v !== '');
            $pagina = $pago ? route('admin.tiendas.show', $pago->tienda_id) : url('/admin/pagos');

            $e = ErrorCliente::where('firma', $firma)->first();
            if ($e) {
                $e->forceFill([
                    'veces' => $e->veces + 1,
                    'usuarios' => $e->usuarios + 1,
                    'ultima_vez' => $ahora,
                    'pagina' => $pagina,
                    'datos' => $datos,
                    'resuelto' => false,
                ])->save();
            } else {
                ErrorCliente::create([
                    'firma' => $firma, 'modulo' => self::MODULO, 'mensaje' => mb_substr($mensaje, 0, 480),
                    'donde' => 'servidor', 'pagina' => $pagina, 'navegador' => 'Servidor LocalPro (Wompi)',
                    'datos' => $datos, 'veces' => 1, 'usuarios' => 1, 'primera_vez' => $ahora, 'ultima_vez' => $ahora,
                ]);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
