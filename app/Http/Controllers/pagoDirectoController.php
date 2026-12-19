<?php

namespace App\Http\Controllers;

use App\Models\PagoExterno;
use App\Models\User;
use App\Support\BreB;
use App\Support\PagosExternos;
use App\Support\Wompi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * 2026-12-19 (Jhoset): página de pago de LocalPro para los pagos de NES/PFN (App\Support\PagosExternos).
 * Dos caminos: Bre-B a la llave de LocalPro (sin comisión; la persona sube el comprobante y el súper admin aprueba)
 * o Wompi (tarjeta, PSE, Nequi) como antes. Al aprobarse, el otro sistema entrega solo (mismo aviso que Wompi).
 */
class pagoDirectoController extends Controller
{
    private const DISCO = 'local';
    private const CARPETA = 'comprobantes-breb';

    private function pago(string $ref): PagoExterno
    {
        return PagoExterno::where('referencia', $ref)->firstOrFail();
    }

    private function volver(PagoExterno $p): string
    {
        $base = rtrim((string) config('lpchat.origenes.'.$p->origen.'.volver'), '/');
        $v = $p->volver ?: $base;

        return $v.(str_contains($v, '?') ? '&' : '?').http_build_query(['pago' => $p->referencia, 'estado' => $p->estado]);
    }

    public function show(Request $request, string $ref)
    {
        $p = $this->pago($ref);
        if ($p->estado !== 'pendiente') {
            return redirect()->away($this->volver($p));
        }

        return view('pago-directo.show', [
            'p' => $p, 'breb' => BreB::activo(), 'llave' => BreB::llave(), 'titular' => BreB::titular(), 'banco' => BreB::banco(),
            'qr' => BreB::qrUrl(), 'wompi' => Wompi::activo(), 'volver' => $this->volver($p),
            'sistema' => ['nes' => 'Nariño Exposhow', 'pfn' => 'Pasto Fight Night'][$p->origen] ?? 'LocalPro',
        ]);
    }

    /** Pagar con Wompi (tarjeta, PSE, Nequi): el mismo checkout de siempre. */
    public function wompi(string $ref)
    {
        $p = $this->pago($ref);
        abort_unless(Wompi::activo() && $p->estado === 'pendiente', 404);

        return redirect()->away(PagosExternos::urlCheckout($p));
    }

    /** La persona ya pagó por Bre-B y sube el comprobante. */
    public function comprobante(Request $request, string $ref)
    {
        $p = $this->pago($ref);
        abort_unless(BreB::activo(), 404);
        if ($p->estado !== 'pendiente') {
            return redirect()->away($this->volver($p));
        }
        $request->validate([
            'comprobante' => 'required|file|max:8192|mimes:jpg,jpeg,png,webp,heic,heif,pdf',
        ], [
            'comprobante.required' => 'Suba la foto o captura del comprobante.',
            'comprobante.max' => 'El archivo es muy pesado (máximo 8 MB). Suba una captura de pantalla.',
            'comprobante.mimes' => 'Suba una foto, captura de pantalla o PDF del comprobante.',
        ]);
        $ruta = $request->file('comprobante')->store(self::CARPETA.'/'.now()->format('Y-m'), self::DISCO);
        $primera = ! $p->breb_at;
        $p->forceFill(['comprobante_path' => $ruta, 'breb_at' => now(), 'medio' => 'BREB'])->save();
        if ($primera) {
            $this->avisarAdmins($p);
        }

        return redirect()->to(url(\Illuminate\Support\Facades\URL::signedRoute('pagoDirecto.show', ['ref' => $p->referencia], now()->addDays(3), false)))
            ->with('enviado', true);
    }

    private function avisarAdmins(PagoExterno $p): void
    {
        $correos = User::where('es_superadmin', true)->pluck('email')->filter()->all();
        if (! $correos) {
            return;
        }
        $txt = 'Llegó un comprobante Bre-B por revisar: '.strtoupper($p->origen).' · '.$p->concepto.' · '
            .\App\Support\Moneda::formato($p->monto, 'COP', true).' · '.($p->nombre ?: 'sin nombre').".\n\n"
            .'Revise que la plata esté en la cuenta y apruebe aquí (se entrega solo): '.route('admin.pagosBreb');
        \Illuminate\Support\defer(function () use ($correos, $txt, $p) {
            try {
                Mail::raw($txt, fn ($m) => $m->to($correos)->subject('💸 Comprobante Bre-B '.$p->referencia));
            } catch (\Throwable $e) {
                Log::warning('Bre-B: no se pudo avisar por correo', ['ref' => $p->referencia, 'e' => $e->getMessage()]);
            }
        });
    }

    // ===== Súper admin =====

    public function admin(Request $request)
    {
        $pend = PagoExterno::whereNotNull('breb_at')->where('estado', 'pendiente')->orderBy('breb_at')->get();
        $hechos = PagoExterno::whereNotNull('breb_at')->where('estado', '!=', 'pendiente')->latest('updated_at')->limit(40)->get();

        return view('pago-directo.admin', [
            'pend' => $pend, 'hechos' => $hechos, 'llave' => BreB::llave(),
            'hoy' => (int) PagoExterno::where('medio', 'BREB')->where('estado', 'aprobado')->where('aprobado_at', '>=', now('America/Bogota')->startOfDay()->utc())->sum('monto'),
        ]);
    }

    public function archivo(PagoExterno $pago)
    {
        abort_unless($pago->comprobante_path && Storage::disk(self::DISCO)->exists($pago->comprobante_path), 404);

        return Storage::disk(self::DISCO)->response($pago->comprobante_path);
    }

    public function aprobar(PagoExterno $pago)
    {
        abort_unless($pago->breb_at, 404);
        $p = PagosExternos::aprobarManual($pago, (int) Auth::id());

        return back()->with('success', 'Aprobado: '.$p->referencia.($p->notificado_at ? '. Ya se entregó en '.strtoupper($p->origen).'.' : '. Se entrega en unos minutos.'));
    }

    public function rechazar(Request $request, PagoExterno $pago)
    {
        abort_unless($pago->breb_at, 404);
        $request->validate(['motivo' => 'nullable|string|max:150']);
        PagosExternos::rechazarManual($pago, (int) Auth::id(), (string) ($request->input('motivo') ?: 'la plata no llegó'));

        return back()->with('success', 'Rechazado: '.$pago->referencia);
    }
}
