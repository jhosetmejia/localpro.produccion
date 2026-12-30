<?php

namespace App\Http\Controllers;

use App\Models\Caja;
use App\Models\CajaRetiro;
use App\Models\Negocio;
use App\Support\CajaSegura;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

// Cada vendedor abre su caja con una base y la cierra con su cuadre. El cajero cuenta a ciegas (App\Support\CajaSegura);
// el dueño o administrador ve todo, puede cerrar la caja de otro y corregir un conteo.
class cajaController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:usar-pos', ['only' => ['abrir', 'guardarApertura', 'actual', 'cerrar', 'guardarCierre', 'retiro']]);
        $this->middleware('permission:ver-cajas|usar-pos', ['only' => ['index', 'show', 'reporte', 'explicar']]);
        $this->middleware(function ($request, $next) {
            abort_unless(CajaSegura::encargado(), 403, 'Solo el dueño o el administrador puede hacer esto.');
            return $next($request);
        })->only(['cerrarOtra', 'guardarCierreOtra', 'recontar', 'anularRetiro', 'seguridad', 'anular']);
    }

    public function index(Request $request)
    {
        $todas = Auth::user()->can('ver-cajas-todas');
        $cajas = Caja::with('user:id,name,retirado_en')
            ->when(!$todas, fn ($q) => $q->where('user_id', Auth::id()))
            ->orderByRaw("estado = 'abierta' desc")
            ->latest('abierta_en')
            ->paginate(25);
        $ciego = CajaSegura::aCiegas();
        $entro = Caja::entroPorCaja($cajas->pluck('id')->all());
        // Lo que debe haber: guardado en el cierre o, si sigue abierta, calculado en este momento
        $debe = $cajas->getCollection()->mapWithKeys(fn ($c) => [$c->id => $c->estado === 'cerrada' ? (float) $c->efectivo_esperado : ($ciego ? null : $c->efectivoEsperado())])->all();
        return view('caja.index', compact('cajas', 'todas', 'ciego', 'entro', 'debe') + [
            'encargado' => CajaSegura::encargado(),
            'cfg' => CajaSegura::config(),
        ]);
    }

    public function abrir()
    {
        if (Caja::abiertaDe(Auth::id())) {
            return redirect()->route('pos.index');
        }
        $recibe = $this->cajonDeOtro();
        // Un solo cajón: si lo recibe de otro, lo que esta persona dejó antes ya no cuenta
        return view('caja.abrir', ['ultima' => $recibe && CajaSegura::config()['un_cajon'] ? null : $this->ultimaCerrada(), 'recibe' => $recibe]);
    }

    private function ultimaCerrada(): ?Caja
    {
        return Caja::where('user_id', Auth::id())->where('estado', 'cerrada')->latest('cerrada_en')->first();
    }

    /**
     * 2026-12-30: cambio de turno. Si después de mi último cierre otra persona cerró su caja y dejó plata en el cajón, puede
     * que yo reciba ese mismo cajón. Si alguien más ya abrió con esa plata, no se ofrece otra vez.
     */
    private function cajonDeOtro(): ?Caja
    {
        $c = Caja::with('user:id,name')->where('estado', 'cerrada')->latest('cerrada_en')->latest('id')->first();
        if (!$c || (int) $c->user_id === (int) Auth::id() || $c->deja_en_caja === null || !$c->cerrada_en) return null;
        $recibido = Caja::where('abierta_en', '>=', $c->cerrada_en)->where('estado', '<>', 'anulada')
            ->whereBetween('monto_inicial', [(float) $c->deja_en_caja - 0.009, (float) $c->deja_en_caja + 0.009])->exists();
        return $recibido ? null : $c;
    }

    public function guardarApertura(Request $request)
    {
        $datos = $request->validate([
            'monto_inicial' => 'required|numeric|min:0|max:999999999',
            'nota_apertura' => 'nullable|string|max:255',
        ], [], ['monto_inicial' => 'base de caja']);

        // La base debe ser lo que quedó en el cajón: en mi último cierre o en el del compañero que entrega turno; si no, hay que decir por qué
        $dejo = $this->ultimaCerrada()?->deja_en_caja;
        $recibe = $this->cajonDeOtro();
        if ($recibe && CajaSegura::config()['un_cajon']) $dejo = null; // un solo cajón: solo vale lo que dejó el último que cerró
        $igual = fn ($v) => $v !== null && abs((float) $datos['monto_inicial'] - (float) $v) < CajaSegura::minimo();
        $distinta = ($dejo !== null || $recibe) && !$igual($dejo) && !$igual($recibe?->deja_en_caja);
        if ($recibe && !$igual($dejo) && $igual($recibe->deja_en_caja) && trim((string) ($datos['nota_apertura'] ?? '')) === '') {
            $datos['nota_apertura'] = mb_substr('Recibió el cajón de ' . ($recibe->user->name ?? 'otro vendedor') . ' (cuadre #' . $recibe->id . ')', 0, 255);
        }
        $quedo = $recibe ? 'En el cierre de ' . ($recibe->user->name ?? 'otro vendedor') : 'En su último cierre';
        if ($recibe) $dejo = $recibe->deja_en_caja;
        if ($distinta && !CajaSegura::encargado() && mb_strlen(trim((string) ($datos['nota_apertura'] ?? ''))) < 3) {
            throw ValidationException::withMessages(['nota_apertura' => $quedo . ' quedaron ' . dinero($dejo) . ' en el cajón y ahora puso ' . dinero($datos['monto_inicial']) . '. Escriba en la nota por qué cambió.']);
        }

        DB::transaction(function () use ($datos, $distinta, $dejo) {
            // Evita dos cajas abiertas del mismo vendedor (doble clic)
            $existe = Caja::where('user_id', Auth::id())->where('estado', 'abierta')->lockForUpdate()->exists();
            if (!$existe) {
                $caja = Caja::create([
                    'user_id' => Auth::id(),
                    'abierta_en' => now(),
                    'monto_inicial' => $datos['monto_inicial'],
                    'nota_apertura' => $datos['nota_apertura'] ?? null,
                    'estado' => 'abierta',
                ]);
                if ($distinta) {
                    CajaSegura::evento('base_distinta', $caja, (float) $datos['monto_inicial'] - (float) $dejo, 'Quedaron ' . dinero($dejo) . ' y abrió con ' . dinero($datos['monto_inicial'])
                        . (!empty($datos['nota_apertura']) ? '. Dijo: ' . $datos['nota_apertura'] : ''));
                }
            }
        }, 3);

        return redirect()->route('pos.index')->with('success', 'Caja abierta. ¡Buenas ventas!');
    }

    public function actual()
    {
        $caja = Caja::abiertaDe(Auth::id());
        if (!$caja) {
            return redirect()->route('cajas.abrir');
        }
        return redirect()->route('cajas.show', $caja);
    }

    public function show(Caja $caja)
    {
        $this->autorizar($caja);
        $caja->load('user:id,name,retirado_en');
        $ciego = $caja->estado === 'abierta' && CajaSegura::aCiegas();
        $encargado = CajaSegura::encargado();
        return view('caja.show', [
            'caja' => $caja,
            'ciego' => $ciego,
            'encargado' => $encargado,
            'totales' => $ciego ? collect() : $caja->totalesPorMetodo(),
            'ventas' => $caja->ventas()->with('pagos.metodo')->latest()->get(),
            'esperado' => $ciego ? null : ($caja->estado === 'abierta' ? $caja->efectivoEsperado() : (float) $caja->efectivo_esperado),
            'reembolsos' => $ciego ? collect() : $caja->reembolsosPorMetodo(),
            'anulable' => $encargado && $caja->sinMovimientos(),
            'eventos' => $encargado ? $caja->eventos()->with('user:id,name')->latest('id')->limit(50)->get() : collect(),
        ]);
    }

    public function cerrar()
    {
        $caja = Caja::abiertaDe(Auth::id());
        if (!$caja) {
            return redirect()->route('cajas.abrir');
        }
        return $this->pantallaCierre($caja);
    }

    // El dueño cierra la caja de un vendedor que se fue sin cerrarla
    public function cerrarOtra(Caja $caja)
    {
        if ($caja->estado !== 'abierta') return redirect()->route('cajas.show', $caja);
        return $this->pantallaCierre($caja);
    }

    private function pantallaCierre(Caja $caja)
    {
        $caja->load('user:id,name');
        $ciego = CajaSegura::aCiegas();
        $datos = ['caja' => $caja, 'ciego' => $ciego, 'ajena' => (int) $caja->user_id !== (int) Auth::id(), 'encargado' => CajaSegura::encargado()];
        // A ciegas: los valores ni siquiera viajan al navegador
        if ($ciego) {
            return view('caja.cerrar', $datos + ['totales' => collect(), 'reembolsos' => collect(), 'esperado' => null, 'bs' => $caja->manejaBs() ? ['esperado' => null] : null]);
        }
        return view('caja.cerrar', $datos + [
            'totales' => $caja->totalesPorMetodo(),
            'reembolsos' => $caja->reembolsosPorMetodo(),
            'esperado' => $caja->efectivoEsperado(),
            // Venezuela: el efectivo en bolívares se cuenta aparte
            'bs' => $caja->manejaBs() ? ['esperado' => $caja->efectivoBsEsperado(), 'tasa' => \App\Support\TiendaActual::tienda()->tasa_bs_vigente] : null,
        ]);
    }

    public function guardarCierre(Request $request)
    {
        $caja = Caja::abiertaDe(Auth::id());
        if (!$caja) {
            return redirect()->route('cajas.abrir');
        }
        return $this->hacerCierre($request, $caja);
    }

    public function guardarCierreOtra(Request $request, Caja $caja)
    {
        return $this->hacerCierre($request, $caja);
    }

    private function hacerCierre(Request $request, Caja $caja)
    {
        $encargado = CajaSegura::encargado();
        $datos = $request->validate([
            'efectivo_contado' => 'required|numeric|min:0|max:999999999',
            'efectivo_bs_contado' => ($caja->manejaBs() ? 'required' : 'nullable') . '|numeric|min:0|max:99999999999',
            'deja_en_caja' => ($encargado ? 'nullable' : 'required') . '|numeric|min:0|lte:efectivo_contado',
            'entrega_a' => 'nullable|string|max:80',
            'nota_cierre' => 'nullable|string|max:255',
        ], [
            'deja_en_caja.required' => 'Diga cuánto efectivo deja en el cajón para el próximo turno (puede ser 0).',
            'deja_en_caja.lte' => 'No puede dejar en el cajón más de lo que contó.',
        ], ['efectivo_contado' => 'efectivo contado', 'efectivo_bs_contado' => 'bolívares contados', 'deja_en_caja' => 'lo que queda en el cajón']);

        $cerro = DB::transaction(function () use ($caja, $datos) {
            $caja = Caja::whereKey($caja->id)->lockForUpdate()->first();
            if ($caja->estado !== 'abierta') {
                return false;
            }
            $esperado = $caja->efectivoEsperado();
            // Venezuela: la diferencia de los bolívares se suma en dólares a la tasa de hoy
            $bs = [];
            $difBs = 0.0;
            if ($caja->manejaBs()) {
                $esperadoBs = $caja->efectivoBsEsperado();
                $contadoBs = (float) ($datos['efectivo_bs_contado'] ?? 0);
                $tasa = (float) \App\Support\TiendaActual::tienda()->tasa_bs_vigente;
                $difBs = $tasa > 0 ? ($contadoBs - $esperadoBs) / $tasa : 0.0;
                $bs = ['efectivo_bs_esperado' => $esperadoBs, 'efectivo_bs_contado' => $contadoBs];
            }
            $caja->update($bs + [
                'cerrada_en' => now(),
                'cerrada_por' => Auth::id(),
                'total_ventas' => (float) $caja->ventas()->where('estado', 'pagada')->sum('total'),
                'efectivo_esperado' => $esperado,
                'efectivo_contado' => $datos['efectivo_contado'],
                'diferencia' => round((float) $datos['efectivo_contado'] - $esperado + $difBs, 2),
                'deja_en_caja' => $datos['deja_en_caja'] ?? null,
                'entrega_a' => $datos['entrega_a'] ?? null,
                'nota_cierre' => $datos['nota_cierre'] ?? null,
                'estado' => 'cerrada',
            ]);
            $d = (float) $caja->diferencia;
            if (abs($d) >= CajaSegura::minimo()) {
                CajaSegura::evento($d < 0 ? 'faltante' : 'sobrante', $caja, $d, 'Debía haber ' . dinero($esperado) . ' y contó ' . dinero($datos['efectivo_contado']));
            }
            if ((int) $caja->user_id !== (int) Auth::id()) {
                CajaSegura::evento('cerrada_por_otro', $caja, null, 'La cerró ' . Auth::user()->name);
            }
            return true;
        }, 3);

        $caja->refresh();
        if (!$cerro) return redirect()->route('cajas.show', $caja)->with('success', 'Esta caja ya estaba cerrada.');
        // Si no cuadró, el cajero ve el resultado y explica qué pasó
        if (abs((float) $caja->diferencia) >= CajaSegura::minimo() || (int) $caja->user_id !== (int) Auth::id()) {
            return redirect()->route('cajas.show', $caja)->with('success', 'Caja cerrada.');
        }
        return redirect()->route('cajas.reporte', $caja)->with('success', 'Caja cerrada.');
    }

    // Caja abierta por error: se anula (no se cierra con una base que nunca existió). Solo si no tuvo ningún movimiento.
    public function anular(Request $request, Caja $caja)
    {
        $d = $request->validate(['motivo_anular' => 'required|string|min:3|max:200'], ['motivo_anular.required' => 'Escriba por qué se anula la caja.', 'motivo_anular.min' => 'Escriba un poco más: por qué se anula.']);
        DB::transaction(function () use ($caja, $d) {
            $c = Caja::exigirAbierta($caja->id);
            if (!$c->sinMovimientos()) {
                throw ValidationException::withMessages(['motivo_anular' => 'Esta caja ya tiene movimientos: no se puede anular. Cuente la plata y ciérrela.']);
            }
            $c->update(['estado' => 'anulada', 'cerrada_en' => now(), 'cerrada_por' => Auth::id(), 'nota_cierre' => $d['motivo_anular']]);
            CajaSegura::evento('caja_anulada', $c, (float) $c->monto_inicial, 'Motivo: ' . $d['motivo_anular']);
        });
        return redirect()->route('cajas.index')->with('success', 'Caja #' . $caja->id . ' anulada. No cuenta en ningún cuadre.');
    }

    // El cajero (o el encargado) explica el faltante o sobrante. Se escribe una sola vez: después no se cambia.
    public function explicar(Request $request, Caja $caja)
    {
        $this->autorizar($caja);
        abort_unless($caja->estado === 'cerrada' && $caja->explicacion === null, 422, 'Esta caja ya tiene una explicación.');
        $d = $request->validate(['explicacion' => 'required|string|min:5|max:160'], ['explicacion.required' => 'Escriba qué pasó.', 'explicacion.min' => 'Escriba un poco más: qué pasó con la plata.']);
        $caja->update(['explicacion' => $d['explicacion'] . ' — ' . Auth::user()->name]);
        return back()->with('success', 'Explicación guardada. El dueño la puede ver.');
    }

    // El dueño corrige el conteo si el cajero digitó mal al cerrar
    public function recontar(Request $request, Caja $caja)
    {
        $d = $request->validate([
            'efectivo_contado' => 'required|numeric|min:0|max:999999999',
            'motivo' => 'required|string|min:3|max:200',
        ], ['motivo.required' => 'Escriba por qué se corrige el conteo.'], ['efectivo_contado' => 'efectivo contado']);
        DB::transaction(function () use ($caja, $d) {
            $c = Caja::whereKey($caja->id)->lockForUpdate()->first();
            abort_unless($c->estado === 'cerrada', 422, 'La caja todavía está abierta.');
            $antes = (float) $c->efectivo_contado;
            $nuevo = (float) $d['efectivo_contado'];
            // Si había dejado todo (o más de lo que ahora se contó), lo que queda en el cajón se ajusta
            $deja = $c->deja_en_caja;
            if ($deja !== null && (abs((float) $deja - $antes) < 0.004 || (float) $deja > $nuevo)) $deja = $nuevo;
            $c->update(['efectivo_contado' => $nuevo, 'deja_en_caja' => $deja, 'diferencia' => round((float) $c->diferencia + $nuevo - $antes, 2)]);
            CajaSegura::evento('conteo_corregido', $c, $nuevo, 'Antes ' . dinero($antes) . '. Motivo: ' . $d['motivo']);
        });
        return back()->with('success', 'Conteo corregido. Queda anotado quién lo cambió y por qué.');
    }

    // Sacar efectivo a mitad de turno: baja lo que debe haber y queda quién lo recibió
    public function retiro(Request $request)
    {
        $caja = Caja::abiertaDe(Auth::id());
        if (!$caja) return redirect()->route('cajas.abrir');
        $d = $request->validate([
            'valor' => 'required|numeric|min:0.01|max:999999999',
            'recibe' => 'required|string|min:2|max:80',
            'nota' => 'nullable|string|max:255',
        ], ['recibe.required' => 'Escriba quién recibe la plata.'], ['valor' => 'valor del retiro', 'recibe' => 'quién recibe']);
        DB::transaction(function () use ($caja, $d) {
            $c = Caja::exigirAbierta($caja->id);
            // A quien cuenta a ciegas no se le dice cuánto hay (sería una forma de averiguarlo)
            if (!CajaSegura::aCiegas() && (float) $d['valor'] > $c->efectivoEsperado() + 0.004) {
                throw ValidationException::withMessages(['valor' => 'En la caja solo debe haber ' . dinero($c->efectivoEsperado()) . '.']);
            }
            CajaRetiro::create(['caja_id' => $c->id, 'user_id' => Auth::id()] + $d);
            CajaSegura::evento('retiro', $c, (float) $d['valor'], 'Lo recibió ' . $d['recibe'] . (!empty($d['nota']) ? ' · ' . $d['nota'] : ''));
        });
        return redirect()->route('cajas.show', $caja)->with('success', 'Retiro de ' . dinero($d['valor']) . ' registrado.');
    }

    public function anularRetiro(CajaRetiro $retiro)
    {
        DB::transaction(function () use ($retiro) {
            $c = Caja::whereKey($retiro->caja_id)->lockForUpdate()->firstOrFail();
            $r = CajaRetiro::whereKey($retiro->id)->lockForUpdate()->first();
            if ($r->anulado_en) return;
            $antes = $c->efectivoEsperado();
            $r->update(['anulado_en' => now(), 'anulado_por' => Auth::id()]);
            $c->recalcularCierre($antes);
            CajaSegura::evento('retiro_anulado', $c, (float) $r->valor, 'Lo había recibido ' . $r->recibe);
        });
        return back()->with('success', 'Retiro anulado: esa plata vuelve a contar en la caja.');
    }

    // Reglas de la caja del negocio
    public function seguridad(Request $request)
    {
        $d = $request->validate([
            'ciega' => 'nullable|boolean',
            'un_cajon' => 'nullable|boolean',
            'tope_desc' => 'nullable|numeric|min:0|max:100',
            'foto_desde' => 'nullable|numeric|min:0|max:999999999',
            'clave' => ['nullable', 'string', 'regex:/^\d{4,8}$/'],
            'quitar_clave' => 'nullable|boolean',
        ], ['clave.regex' => 'La clave debe tener de 4 a 8 números.'], ['tope_desc' => 'tope de descuento', 'foto_desde' => 'valor desde el que se pide foto']);
        CajaSegura::guardar('ciega', $request->boolean('ciega') ? '1' : '0');
        CajaSegura::guardar('un_cajon', $request->boolean('un_cajon') ? '1' : '0');
        CajaSegura::guardar('tope_desc', $d['tope_desc'] ?? '');
        CajaSegura::guardar('foto_desde', $d['foto_desde'] ?? '');
        if (!empty($d['clave'])) CajaSegura::guardar('clave', Hash::make($d['clave']));
        elseif ($request->boolean('quitar_clave')) CajaSegura::guardar('clave', '');
        return redirect()->route('cajas.index')->with('success', 'Seguridad de la caja guardada.');
    }

    // Informe de cierre imprimible en 80 mm
    public function reporte(Caja $caja)
    {
        $this->autorizar($caja);
        if ($caja->estado === 'anulada') return redirect()->route('cajas.show', $caja);
        // Con la caja abierta, el informe mostraría lo que debe haber
        if ($caja->estado === 'abierta' && CajaSegura::aCiegas()) return redirect()->route('cajas.show', $caja);
        return view('caja.reporte', [
            'caja' => $caja->load('user:id,name'),
            'totales' => $caja->totalesPorMetodo(),
            'reembolsos' => $caja->reembolsosPorMetodo(),
            'anuladas' => $caja->ventas()->where('estado', 'anulada')->count(),
            'numVentas' => $caja->ventas()->where('estado', 'pagada')->count(),
            'negocio' => Negocio::datos(),
        ]);
    }

    private function autorizar(Caja $caja): void
    {
        abort_unless((int) $caja->user_id === (int) Auth::id() || Auth::user()->can('ver-cajas-todas'), 403);
    }
}
