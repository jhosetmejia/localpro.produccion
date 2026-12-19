<?php

namespace App\Http\Controllers;

use App\Models\PagoSuscripcion;
use App\Support\OnePay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

// 2026-12-19 (Jhoset): pago de planes por Bre-B con OnePay (ver App\Support\OnePay). Se confirma solo.
class onepayController extends Controller
{
    /** Crea el cobro y manda a la página con el QR. La usan pagarController (enlace) y planController (Mi plan). */
    public static function iniciar(PagoSuscripcion $pago)
    {
        try {
            OnePay::crearCobro($pago, 'Plan '.($pago->plan->nombre ?? 'LocalPro'));
        } catch (\RuntimeException $e) {
            $pago->update(['estado' => 'rechazado', 'nota' => 'Bre-B: no se pudo crear el cobro']);

            return back()->withErrors($e->getMessage());
        }

        return redirect()->to(self::url('onepay.pagina', $pago));
    }

    public static function url(string $ruta, PagoSuscripcion $pago): string
    {
        return url(URL::signedRoute($ruta, ['ref' => $pago->referencia], now()->addDays(2), false));
    }

    private function pago(string $ref): PagoSuscripcion
    {
        return PagoSuscripcion::with(['tienda', 'plan'])->where('referencia', $ref)->whereNotNull('onepay_id')->firstOrFail();
    }

    public function pagina(string $ref)
    {
        $pago = $this->pago($ref);
        if ($pago->estado !== 'pendiente') {
            return redirect()->route('pagar.retorno', ['ref' => $pago->referencia]);
        }
        $c = (array) data_get($pago->respuesta, 'onepay', []);

        return view('pagar.breb', [
            'pago' => $pago, 'tienda' => $pago->tienda, 'qr' => data_get($c, 'qr.image'), 'alias' => data_get($c, 'key.alias'),
            'vence' => data_get($c, 'expires_at'), 'prueba' => (bool) data_get($c, 'is_test', OnePay::esPruebas()),
            'estadoUrl' => self::url('onepay.estado', $pago),
        ]);
    }

    /** La página pregunta cada pocos segundos; a OnePay se le pregunta máximo cada 8 s por pago. */
    public function estado(string $ref)
    {
        $pago = $this->pago($ref);
        if ($pago->estado === 'pendiente' && Cache::add('onepay_rev_'.$pago->id, 1, 8)) {
            $pago = OnePay::revisar($pago);
        }

        return response()->json([
            'estado' => $pago->estado,
            'ir' => $pago->estado === 'pendiente' ? null : route('pagar.retorno', ['ref' => $pago->referencia]),
        ]);
    }

    /** Aviso de OnePay (webhook). Se verifica token y firma; luego se confirma preguntándole a OnePay. */
    public function aviso(Request $request)
    {
        $cuerpo = $request->getContent();
        if (! OnePay::avisoValido($cuerpo, $request->header('x-webhook-token'), $request->header('Signature'))) {
            Log::warning('OnePay: aviso con firma inválida', ['ip' => $request->ip()]);

            return response()->json(['ok' => false], 401);
        }
        $ev = json_decode($cuerpo, true) ?: [];
        $id = (string) data_get($ev, 'data.id', '');
        if (in_array((string) data_get($ev, 'event'), ['charge.paid', 'charge.failed'], true) && $id !== ''
            && ($pago = PagoSuscripcion::where('onepay_id', $id)->first())) {
            // Lo que manda es lo que diga OnePay al consultarlo; si no responde, vale el aviso firmado
            OnePay::aplicar($pago, OnePay::cobro($id) ?: (array) data_get($ev, 'data', []));
        }

        return response()->json(['ok' => true]);
    }
}
