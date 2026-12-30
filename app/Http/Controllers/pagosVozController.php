<?php

namespace App\Http\Controllers;

use App\Models\PagoAnunciado;
use App\Models\RedCuenta;
use App\Support\PagosVoz;
use App\Support\TiendaActual;
use Illuminate\Http\Request;

// Mi negocio → Pagos en voz: la caja dice "Pago recibido" cuando el banco avisa que entró plata (ver App\Support\PagosVoz)
class pagosVozController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:editar-negocio')->except('estado');
        $this->middleware('permission:editar-negocio|usar-pos', ['only' => ['estado']]);
    }

    public function index()
    {
        $t = TiendaActual::tienda();
        abort_unless($t && (!$t->pais || $t->pais === 'CO'), 404);
        return view('pagos-voz.index', [
            'cfg' => PagosVoz::config($t->id), 'activo' => PagosVoz::activo($t), 'error' => PagosVoz::error($t->id),
            'correos' => RedCuenta::correo()->where('estado', '<>', 'desconectada')->orderBy('page_nombre')->get(['id', 'page_nombre']),
            'pagos' => PagoAnunciado::latest('id')->limit(40)->get(),
        ]);
    }

    public function guardar(Request $request)
    {
        $t = TiendaActual::tienda();
        abort_unless($t, 404);
        $activo = $request->boolean('activo');
        $request->validate(['cuenta' => [$activo ? 'required' : 'nullable', 'integer']], ['cuenta.required' => 'Elija el correo donde le avisa el banco.']);
        $cuenta = RedCuenta::correo()->where('estado', '<>', 'desconectada')->find($request->integer('cuenta')); // solo los de esta tienda
        if ($activo && !$cuenta) return back()->withErrors('Ese correo ya no está conectado. Conéctelo de nuevo en Mis redes.');
        PagosVoz::guardar($t->id, ['activo' => $activo, 'cuenta' => $cuenta?->id, 'nombre' => $request->boolean('nombre')]);
        if ($activo) PagosVoz::revisarSiToca($t->id); // marca desde dónde empieza a leer
        return redirect()->route('pagos-voz.index')->with('success', $activo ? 'Pagos en voz encendido. Toque "Probar sonido" en cada celular o computador que vaya a sonar.' : 'Pagos en voz apagado.');
    }

    // La caja pregunta cada pocos segundos. El correo se revisa después de responder, para no hacerla esperar.
    public function estado(Request $request)
    {
        $t = TiendaActual::tienda();
        if (!PagosVoz::activo($t)) return response()->json(['activo' => false]);
        $id = $t->id;
        app()->terminating(fn () => PagosVoz::revisarSiToca($id));

        $ultimo = (int) PagoAnunciado::max('id');
        $desde = $request->integer('desde', -1);
        $conNombre = (bool) PagosVoz::config($id)['nombre'];
        $pagos = $desde < 0 ? collect() : PagoAnunciado::where('id', '>', $desde)->where('anunciar', true)
            ->where('created_at', '>', now()->subMinutes(3))->orderBy('id')->limit(10)->get();
        return response()->json([
            'activo' => true, 'ultimo' => $ultimo, 'error' => PagosVoz::error($id),
            'pagos' => $pagos->map(fn ($p) => [
                'id' => $p->id, 'valor' => dinero($p->monto), 'banco' => $p->banco, 'pagador' => $conNombre ? $p->pagador : null, 'frase' => PagosVoz::frase($p, $conNombre),
            ])->values(),
        ]);
    }
}
