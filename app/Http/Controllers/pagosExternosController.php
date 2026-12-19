<?php

namespace App\Http\Controllers;

use App\Models\PagoExterno;
use App\Support\PagosExternos;
use App\Support\Wompi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

// 2026-11-30 (Jhoset): pagos con Wompi de NES a través de LocalPro (ver App\Support\PagosExternos)
class pagosExternosController extends Controller
{
    /** NES pide un pago (servidor a servidor, firmado). Devuelve la URL del checkout de Wompi. */
    public function crear(Request $request, string $origen)
    {
        abort_unless(isset(PagosExternos::PREFIJOS[$origen]), 404);
        $cuerpo = $request->getContent();
        if (! PagosExternos::firmaValida($origen, $cuerpo, $request->header('X-LPChat-Firma'))) {
            return response()->json(['ok' => false, 'error' => 'Firma inválida'], 401);
        }
        if (! Wompi::activo() && ! \App\Support\BreB::activo()) {
            return response()->json(['ok' => false, 'error' => 'El pago en línea no está disponible en este momento.'], 503);
        }
        $d = json_decode($cuerpo, true) ?: [];
        $v = Validator::make($d, [
            'tipo' => 'required|string|max:30',
            'concepto' => 'required|string|max:160',
            'monto' => 'required|integer|min:'.PagosExternos::MINIMO.'|max:20000000',
            'ref_origen' => 'nullable|string|max:80',
            'usuario' => 'nullable|string|max:40',
            'email' => 'nullable|string|max:160',
            'nombre' => 'nullable|string|max:120',
            'telefono' => 'nullable|string|max:30',
            'volver' => 'nullable|string|max:500',
            'datos' => 'nullable|array',
            'ts' => 'required|integer',
        ], [], ['monto' => 'valor']);
        if ($v->fails()) {
            return response()->json(['ok' => false, 'error' => $v->errors()->first()], 422);
        }
        if (abs(time() - (int) $d['ts']) > 600) {
            return response()->json(['ok' => false, 'error' => 'Solicitud vencida'], 401);
        }
        // Solo se vuelve a la página del mismo sistema
        $base = rtrim((string) config('lpchat.origenes.'.$origen.'.volver'), '/');
        if (! empty($d['volver']) && ! str_starts_with((string) $d['volver'], $base.'/')) {
            $d['volver'] = null;
        }
        $pago = PagosExternos::crear($origen, $d);

        return response()->json(['ok' => true, 'referencia' => $pago->referencia, 'url' => PagosExternos::urlPago($pago)]);
    }

    /** NES pregunta el estado de un pago (si sigue pendiente, se le pregunta a Wompi). */
    public function estado(Request $request, string $origen)
    {
        abort_unless(isset(PagosExternos::PREFIJOS[$origen]), 404);
        $cuerpo = $request->getContent();
        if (! PagosExternos::firmaValida($origen, $cuerpo, $request->header('X-LPChat-Firma'))) {
            return response()->json(['ok' => false], 401);
        }
        $ref = (string) (json_decode($cuerpo, true)['referencia'] ?? '');
        $p = PagoExterno::where('origen', $origen)->where('referencia', $ref)->first();
        if (! $p) {
            return response()->json(['ok' => false, 'error' => 'No existe'], 404);
        }
        $p = PagosExternos::revisar($p);

        return response()->json(['ok' => true] + PagosExternos::datosAviso($p));
    }

    /** Wompi devuelve aquí a la persona: se confirma el pago, se avisa al sistema y se la manda de vuelta. */
    public function retorno(Request $request)
    {
        $p = PagoExterno::where('referencia', (string) $request->query('ref'))->firstOrFail();
        if ($p->estado === 'pendiente' && ($id = $request->query('id'))) {
            $tx = Wompi::transaccion((string) $id);
            if ($tx && ($tx['reference'] ?? '') === $p->referencia) {
                $p = PagosExternos::procesar($tx) ?? $p;
            }
        }
        $p->refresh();
        if ($p->estado !== 'pendiente' && ! $p->notificado_at) {
            PagosExternos::avisar($p);
        }
        $base = rtrim((string) config('lpchat.origenes.'.$p->origen.'.volver'), '/');
        $volver = $p->volver ?: $base;
        $sep = str_contains($volver, '?') ? '&' : '?';

        return redirect()->away($volver.$sep.http_build_query(['pago' => $p->referencia, 'estado' => $p->estado]));
    }
}
