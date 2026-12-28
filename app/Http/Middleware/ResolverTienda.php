<?php

namespace App\Http\Middleware;

use App\Support\Paises;
use App\Support\TiendaActual;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Define la tienda de la petición: la del usuario, o la que el superadministrador está viendo.
 * Va antes de SubstituteBindings para que ni siquiera por URL se puedan abrir datos de otra tienda.
 */
class ResolverTienda
{
    public function handle(Request $request, Closure $next)
    {
        TiendaActual::set(null);

        // Empleado retirado con la sesión todavía abierta en algún celular: se le cierra en ese momento
        if (Auth::user()?->retirado_en) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return $request->expectsJson()
                ? response()->json(['message' => 'Su usuario fue retirado del negocio.'], 401)
                : redirect()->route('login')->withErrors('Su usuario fue retirado del negocio.');
        }

        if ($user = Auth::user()) {
            $id = $user->tienda_id;
            if ($user->es_superadmin) {
                // El superadministrador trabaja por defecto como "cliente interno" (panel de LocalPro, sin tienda).
                // Ve una tienda solo si entra a una o si elige "Mi tienda" en el selector de vista.
                if ($request->session()->has('tienda_visitada')) {
                    $id = (int) $request->session()->get('tienda_visitada');
                } elseif ($request->session()->get('vista_admin') !== 'tienda') {
                    $id = null;
                }
            }
            TiendaActual::set($id ?: null);

            // Horas y fechas en la zona horaria del país de la tienda
            if ($t = TiendaActual::tienda()) {
                $zona = Paises::datos($t->pais)['zona'];
                config(['app.timezone' => $zona]);
                date_default_timezone_set($zona);
            }
        }

        return $next($request);
    }
}
