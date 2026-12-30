<?php

namespace App\Http\Controllers;

use App\Models\Caja;
use App\Models\Cliente;
use App\Models\Credito;
use App\Models\CreditoAbono;
use App\Models\MetodoPago;
use App\Models\Negocio;
use App\Models\Tienda;
use App\Support\CajaSegura;
use App\Support\TiendaActual;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/**
 * Créditos (fiados): quién debe, cuánto y desde cuándo. Se fía desde la caja (POS → Cobrar → "Fiar lo que falta") y aquí se
 * reciben los abonos, que entran a la caja abierta de quien los recibe.
 */
class creditoController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $u = $request->user();
            abort_unless($u && ($u->es_superadmin || $u->can('usar-creditos') || $u->can('usar-pos')), 403);
            return $next($request);
        })->except('publico');
    }

    /** ¿Esta persona puede dejar una venta fiada? (recibir abonos puede cualquiera que use la caja) */
    public static function puedeFiar(): bool
    {
        $u = Auth::user();
        return $u && \App\Support\Pro::tiene(TiendaActual::tienda()) && ($u->can('usar-creditos') || CajaSegura::encargado($u)) && (TiendaActual::tienda()?->enMenu('creditos') ?? true);
    }

    public function index(Request $request)
    {
        $ver = in_array($request->get('ver'), ['vencidos', 'aldia'], true) ? $request->get('ver') : 'todos';
        $q = trim((string) $request->get('q'));
        $hoy = today()->toDateString();
        $lista = Credito::with('cliente.persona')
            ->where('estado', 'activo')->whereNotNull('cliente_id')
            ->when($q !== '', fn ($w) => $w->whereHas('cliente.persona', fn ($p) => $p->where(fn ($x) => $x->where('razon_social', 'like', "%$q%")
                ->orWhere('telefono', 'like', "%$q%")->orWhere('numero_documento', 'like', "%$q%"))))
            ->groupBy('cliente_id')
            ->selectRaw('cliente_id, COUNT(*) compras, SUM(total - abonado) debe, MIN(vence_en) vence, MIN(created_at) desde, SUM(CASE WHEN vence_en < ? THEN total - abonado ELSE 0 END) vencido', [$hoy])
            ->when($ver === 'vencidos', fn ($w) => $w->havingRaw('MIN(vence_en) < ?', [$hoy]))
            ->when($ver === 'aldia', fn ($w) => $w->havingRaw('(MIN(vence_en) IS NULL OR MIN(vence_en) >= ?)', [$hoy]))
            ->orderByRaw('MIN(vence_en) IS NULL, MIN(vence_en)')->paginate(30)->withQueryString();

        $act = Credito::where('estado', 'activo');
        return view('credito.index', [
            'lista' => $lista, 'ver' => $ver, 'q' => $q,
            'kpi' => [
                'debe' => (float) (clone $act)->sum(DB::raw('total - abonado')),
                'clientes' => (clone $act)->distinct()->count('cliente_id'),
                'vencido' => (float) (clone $act)->whereDate('vence_en', '<', today())->sum(DB::raw('total - abonado')),
                'mes' => (float) CreditoAbono::where('anulado', false)->whereNotNull('caja_id')->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('monto'),
            ],
        ]);
    }

    // La cuenta de un cliente: lo que se llevó fiado, sus abonos y el cuadro para recibir otro
    public function cuenta(Cliente $cliente)
    {
        $creditos = Credito::with('venta.items')->where('cliente_id', $cliente->id)->orderByRaw("estado = 'activo' desc")->latest('id')->limit(100)->get();
        abort_if($creditos->isEmpty(), 404);
        $deuda = Credito::deuda($cliente->id);
        return view('credito.cuenta', [
            'cliente' => $cliente->load('persona'), 'creditos' => $creditos, 'deuda' => $deuda,
            'vencido' => $creditos->where('vencido', true)->sum('saldo'),
            'abonos' => CreditoAbono::with(['metodo', 'user:id,name'])->where('cliente_id', $cliente->id)->latest('id')->limit(100)->get(),
            'metodos' => self::metodos(), 'caja' => Caja::abiertaDe(Auth::id()),
            'puedeAnular' => correccionVentaController::esAdmin(),
            'recordatorio' => self::recordatorio($cliente, $deuda), 'publico' => self::urlPublica($cliente),
        ]);
    }

    public function abonar(Request $request, Cliente $cliente)
    {
        $d = $request->validate(['monto' => 'required|numeric|min:0.01|max:9999999999', 'metodo_id' => 'required|integer', 'nota' => 'nullable|string|max:200'],
            ['monto.required' => 'Escriba cuánto abona.', 'monto.min' => 'El abono debe ser mayor que cero.', 'metodo_id.required' => 'Elija cómo pagó.']);
        $caja = Caja::abiertaDe(Auth::id());
        if (!$caja) return redirect()->route('cajas.abrir')->with('info', 'Abra su caja para recibir el abono.');
        $metodo = self::metodos()->firstWhere('id', (int) $d['metodo_id']);
        if (!$metodo) return back()->withErrors('Elija un método de pago válido.');

        $abono = DB::transaction(function () use ($cliente, $d, $metodo, $caja) {
            Tienda::whereKey(TiendaActual::id())->lockForUpdate()->first(); // numeración
            Caja::exigirAbierta($caja->id);
            $creditos = Credito::where('cliente_id', $cliente->id)->where('estado', 'activo')->orderBy('id')->lockForUpdate()->get();
            $debe = round($creditos->sum('saldo'), 2);
            $monto = round((float) $d['monto'], 2);
            if ($debe <= 0) throw ValidationException::withMessages(['monto' => 'Este cliente no debe nada.']);
            if ($monto > $debe + 0.001) throw ValidationException::withMessages(['monto' => 'Solo debe ' . dinero($debe) . '. No puede abonar más.']);
            return Credito::abonar($creditos, $monto, ['caja_id' => $caja->id, 'metodo_pago_id' => $metodo->id, 'nota' => $d['nota'] ?? null]);
        }, 3);
        return redirect()->route('creditos.cuenta', $cliente)->with('abono_nuevo', $abono->id)
            ->with('success', $abono->saldo_despues > 0 ? 'Abono ' . $abono->numero . ' registrado. Queda debiendo ' . dinero($abono->saldo_despues) . '.' : '¡Quedó a paz y salvo! Abono ' . $abono->numero . ' registrado.');
    }

    // Abono registrado por error: deja de contar en la caja (si ya cerró, se recalcula el cierre) y la deuda vuelve
    public function anularAbono(CreditoAbono $abono)
    {
        abort_unless(correccionVentaController::esAdmin(), 403, 'Solo el dueño o el administrador puede anular un abono.');
        DB::transaction(function () use ($abono) {
            $caja = $abono->caja_id ? Caja::whereKey($abono->caja_id)->lockForUpdate()->first() : null;
            $a = CreditoAbono::whereKey($abono->id)->lockForUpdate()->firstOrFail();
            if ($a->anulado) throw ValidationException::withMessages(['abono' => 'Ese abono ya está anulado.']);
            if (!$a->caja_id) throw ValidationException::withMessages(['abono' => 'Este abono viene de una devolución de mercancía: no se puede anular aquí.']);
            $antes = $caja ? $caja->efectivoEsperado() : 0.0;
            $creditos = Credito::whereIn('id', array_column($a->detalle, 'credito_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($a->detalle as $x) {
                $creditos->get($x['credito_id'])?->mover(-(float) $x['monto']);
            }
            $a->update(['anulado' => true, 'nota' => mb_substr(trim(($a->nota ? $a->nota . ' · ' : '') . 'ANULADO por ' . (Auth::user()->name ?? '') . ' el ' . now()->format('d/m/Y h:i a')), 0, 255)]);
            $caja?->recalcularCierre($antes);
        }, 3);
        return back()->with('success', 'Abono ' . $abono->numero . ' anulado: ya no cuenta en la caja y la deuda volvió a quedar como estaba.');
    }

    public function recibo(CreditoAbono $abono)
    {
        $cliente = $abono->cliente()->with('persona')->first();
        return view('credito.recibo', ['a' => $abono->load('metodo', 'user:id,name'), 'cliente' => $cliente, 'negocio' => Negocio::datos(),
            'tel' => self::telefono($cliente), 'wa' => self::mensajeAbono($abono, $cliente)]);
    }

    // Lo que ve el cliente desde el enlace de WhatsApp (firmado, sin entrar al sistema)
    public function publico(Cliente $cliente)
    {
        TiendaActual::set($cliente->tienda_id);
        $cliente->load('persona');
        return view('credito.publico', [
            'cliente' => $cliente, 'tienda' => Tienda::find($cliente->tienda_id), 'deuda' => Credito::deuda($cliente->id),
            'creditos' => Credito::with('venta.items')->where('cliente_id', $cliente->id)->where('estado', 'activo')->orderBy('id')->get(),
            'abonos' => CreditoAbono::where('cliente_id', $cliente->id)->where('anulado', false)->latest('id')->limit(20)->get(),
        ]);
    }

    private static function metodos()
    {
        return correccionVentaController::metodosCambio();
    }

    public static function telefono(?Cliente $c): ?string
    {
        return $c?->persona?->telefono ? numero_whatsapp($c->persona->telefono) : null;
    }

    public static function urlPublica(Cliente $c): string
    {
        return url(URL::signedRoute('creditos.publico', ['cliente' => $c->id], null, false));
    }

    public static function recordatorio(Cliente $c, float $debe): string
    {
        return 'Hola ' . strtok((string) $c->persona?->razon_social, ' ') . ' 👋 Le escribimos de ' . Negocio::datos()->nombre . '. Su saldo pendiente es de *' . dinero($debe)
            . "*. Vea el detalle de sus compras y abonos aquí: " . self::urlPublica($c) . "\n\n¡Gracias por su confianza!";
    }

    public static function mensajeAbono(CreditoAbono $a, ?Cliente $c): string
    {
        return 'Hola ' . strtok((string) $c?->persona?->razon_social, ' ') . ' 👋 En ' . Negocio::datos()->nombre . ' recibimos su abono de *' . dinero($a->monto) . '* (recibo ' . $a->numero . ").\n\n"
            . ($a->saldo_despues > 0 ? 'Queda debiendo: *' . dinero($a->saldo_despues) . "*\n" : "✅ ¡Quedó a paz y salvo!\n")
            . ($c ? "\nVea su cuenta aquí: " . self::urlPublica($c) : '');
    }
}
