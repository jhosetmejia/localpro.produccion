<?php

namespace App\Http\Controllers;

use App\Support\Wompi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

// Aviso de Wompi cuando cambia el estado de un pago (se verifica la firma con el secreto de eventos)
class wompiController extends Controller
{
    public function evento(Request $request)
    {
        $evento = $request->all();
        if (!Wompi::eventoValido($evento)) {
            Log::warning('Wompi: firma inválida', ['ip' => $request->ip()]);
            // Si es de Wompi y la firma no cuadra, el secreto de eventos está mal: los pagos no se activan solos
            if (data_get($evento, 'data.transaction.reference')) {
                \App\Support\FallaPago::registrar('Llegó un aviso de Wompi (webhook) con firma inválida: revisar WOMPI_EVENTS_SECRET en el .env. Mientras tanto los pagos solo se activan cuando el cliente vuelve o al revisar con Wompi.', null, [
                    'referencia' => data_get($evento, 'data.transaction.reference'),
                    'estado' => data_get($evento, 'data.transaction.status'),
                ]);
            }
            return response()->json(['ok' => false], 401);
        }
        if (data_get($evento, 'event') === 'transaction.updated' && is_array($tx = data_get($evento, 'data.transaction'))) {
            // Pagos de NES (NES-…): los cobra LocalPro y le avisa a NES
            if (\App\Support\PagosExternos::esExterna((string) ($tx['reference'] ?? ''))) {
                \App\Support\PagosExternos::procesar($tx);
            } else {
                Wompi::procesar($tx);
            }
        }
        return response()->json(['ok' => true]);
    }
}
