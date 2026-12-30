<?php

namespace App\Http\Controllers;

use App\Models\CorreoPago;
use App\Models\PagoAnunciado;
use App\Support\Correo;
use App\Support\PagosVoz;
use App\Support\Pro;
use App\Support\TiendaActual;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Mi negocio → Pagos en voz: la caja dice "Pago recibido" cuando el banco avisa que entró plata (ver App\Support\PagosVoz)
class pagosVozController extends Controller
{
    private const SOLO_PRO = 'Pagos en voz es una función Pro. Active su plan en "Mi plan" para usarla.';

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
            'cfg' => PagosVoz::config($t->id), 'activo' => PagosVoz::activo($t), 'pro' => Pro::tiene($t),
            'correos' => CorreoPago::orderBy('id')->get(), 'max' => PagosVoz::MAX_CORREOS, 'proveedores' => PagosVoz::PROVEEDORES,
            'pagos' => PagoAnunciado::latest('id')->limit(40)->get(),
        ]);
    }

    public function guardar(Request $request)
    {
        $t = TiendaActual::tienda();
        abort_unless($t, 404);
        $activo = $request->boolean('activo');
        if ($activo && !Pro::tiene($t)) return back()->withErrors(self::SOLO_PRO);
        if ($activo && !CorreoPago::exists()) return back()->withErrors('Primero agregue el correo donde le avisa el banco.');
        PagosVoz::guardar($t->id, ['activo' => $activo, 'nombre' => $request->boolean('nombre')]);
        return redirect()->route('pagos-voz.index')->with('success', $activo ? 'Pagos en voz encendido. Toque "Probar sonido" en cada celular o computador que vaya a sonar.' : 'Pagos en voz apagado.');
    }

    // Agrega un correo (o cambia la clave de uno que ya está). Se prueba la conexión antes de guardar.
    public function agregar(Request $request)
    {
        $t = TiendaActual::tienda();
        abort_unless($t, 404);
        if (!Pro::tiene($t)) return back()->withErrors(self::SOLO_PRO);
        $d = $request->validate([
            'proveedor' => ['required', Rule::in(array_keys(PagosVoz::PROVEEDORES))],
            'email' => 'required|email|max:150', 'clave' => 'required|string|max:200', 'nombre' => 'nullable|string|max:60',
        ], ['email.email' => 'Escriba un correo válido.', 'clave.required' => 'Pegue la contraseña de aplicación.']);
        $email = mb_strtolower(trim($d['email']));
        if (!CorreoPago::where('email', $email)->exists() && CorreoPago::count() >= PagosVoz::MAX_CORREOS) {
            return back()->withErrors('Puede tener hasta ' . PagosVoz::MAX_CORREOS . ' correos. Quite uno para agregar otro.');
        }
        $clave = $d['proveedor'] === 'hostinger' ? $d['clave'] : preg_replace('/\s+/', '', $d['clave']); // Google la muestra con espacios
        if (preg_match('/[\r\n\0]/', $clave)) return back()->withErrors('La contraseña no es válida.');
        $primero = !CorreoPago::exists();
        try {
            PagosVoz::conectar($t->id, $d['proveedor'], $email, $clave, trim((string) ($d['nombre'] ?? '')) ?: null);
        } catch (\Throwable $e) {
            return back()->withInput($request->except('clave'))->withErrors('No se pudo conectar ' . $email . ': ' . Correo::limpiar($e->getMessage()));
        }
        if ($primero) PagosVoz::guardar($t->id, ['activo' => true] + PagosVoz::config($t->id));
        return redirect()->route('pagos-voz.index')->with('success', 'Se conectó ' . $email . '. Desde ahora se leen ahí los avisos de pago.');
    }

    public function quitar(int $correo)
    {
        $c = CorreoPago::findOrFail($correo); // solo los de esta tienda
        $c->delete(); // se borra con su clave
        if (!CorreoPago::exists()) PagosVoz::guardar(TiendaActual::id(), ['activo' => false] + PagosVoz::config(TiendaActual::id()));
        return redirect()->route('pagos-voz.index')->with('success', 'Se quitó ' . $c->email . ' y se borró su contraseña de LocalPro.');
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
                'id' => $p->id, 'valor' => dinero($p->monto), 'banco' => $p->cuenta ?: $p->banco, 'pagador' => $conNombre ? $p->pagador : null, 'frase' => PagosVoz::frase($p, $conNombre),
            ])->values(),
        ]);
    }
}
