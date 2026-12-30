<?php

namespace App\Http\Controllers;

use App\Models\Negocio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

// Datos del negocio y logo que salen en el tiquete y la factura
class negocioController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:editar-negocio');
    }

    public function edit()
    {
        return view('negocio.edit', ['negocio' => Negocio::datos(), 'paises' => \App\Support\Paises::lista(), 'tipos' => \App\Models\Tienda::TIPOS]);
    }

    public function update(Request $request)
    {
        $negocio = Negocio::datos();
        $datos = $request->validate([
            'nombre' => 'required|string|max:80',
            'slug' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', \Illuminate\Validation\Rule::unique('tiendas', 'slug')->ignore($negocio->id),
                // 2026-11-25: el @ es único entre negocios y personas (LP Chat, PFN, NES).
                function ($a, $v, $fail) use ($negocio) {
                    if (\Illuminate\Support\Facades\Schema::hasColumn('lpchat_usuarios', 'usuario')
                        && \App\Models\LpchatUsuario::where('usuario', $v)->where(fn ($q) => $q->whereNull('tienda_id')->orWhere('tienda_id', '!=', $negocio->id))->exists()) {
                        $fail('Esa dirección ya la tiene una persona en LP Chat, escoge otra.');
                    }
                }],
            'catalogo_activo' => 'nullable|boolean',
            'catalogo_agotados' => 'nullable|boolean',
            'carta_tema' => 'nullable|in:' . implode(',', array_keys(\App\Models\Tienda::CARTA_TEMAS)),
            'mod_medida' => 'nullable|boolean',
            'mod_vencimiento' => 'nullable|boolean',
            'mod_recetas' => 'nullable|boolean',
            'mod_alquiler' => 'nullable|boolean',
            'mod_obituarios' => 'nullable|boolean',
            'mod_pantallas' => 'nullable|boolean',
            'mod_eventos' => 'nullable|boolean',
            'mod_contable' => 'nullable|boolean',
            'mod_consultorio' => 'nullable|boolean',
            'mod_pedidos' => 'nullable|boolean',
            'mod_servicios' => 'nullable|boolean',
            'actividad' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Models\Tienda::ACTIVIDADES))],
            'mod_360' => 'nullable|boolean',
            'pais' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Support\Paises::LISTA))],
            'tipo_negocio' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Models\Tienda::TIPOS))],
            'nit' => 'nullable|string|max:30',
            'regimen' => 'nullable|string|max:40',
            'resolucion_numero' => 'nullable|string|max:40',
            'resolucion_fecha' => 'nullable|date',
            'resolucion_vigencia' => 'nullable|date',
            'resolucion_prefijo' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9]+$/'],
            'resolucion_desde' => 'nullable|integer|min:1',
            'resolucion_hasta' => 'nullable|integer|min:1|gte:resolucion_desde',
            'direccion' => 'nullable|string|max:120',

            'telefono' => ['required', 'string', 'max:30', \App\Support\Validar::celular($request->input('pais'))],
            'email' => 'nullable|email|max:120',
            'mensaje_tiquete' => 'nullable|string|max:255',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
        ] + \App\Support\Ubicaciones::reglas($request->input('pais'), $request->input('departamento')), \App\Support\Ubicaciones::mensajes() + ['telefono.required' => 'Escriba el celular o WhatsApp del negocio.']);

        if (array_key_exists('telefono', $datos)) {
            $datos['telefono'] = \App\Support\Validar::limpiarTel($datos['telefono'], $request->input('pais') ?: null) ?: null;
        }

        if ($request->hasFile('logo')) {
            if ($negocio->logo_path) {
                Storage::disk('public')->delete($negocio->logo_path);
            }
            $datos['logo_path'] = $request->file('logo')->store('negocio', 'public');
        }
        if ($request->boolean('quitar_logo') && $negocio->logo_path) {
            Storage::disk('public')->delete($negocio->logo_path);
            $datos['logo_path'] = null;
        }
        unset($datos['logo']);
        $datos['catalogo_activo'] = $request->boolean('catalogo_activo');
        $datos['catalogo_agotados'] = $request->boolean('catalogo_agotados', true);
        $datos['cliente_obligatorio'] = !$request->boolean('permitir_sin_cliente'); // por defecto la caja pide el cliente
        foreach (['mod_medida', 'mod_vencimiento', 'mod_recetas', 'mod_alquiler', 'mod_obituarios', 'mod_eventos', 'mod_contable', 'mod_consultorio', 'mod_pedidos', 'mod_servicios', 'mod_pantallas'] as $m) {
            $datos[$m] = $request->boolean($m);
        }
        // Al pasar a consultorio se enciende solo el módulo de pacientes e historia clínica
        if (in_array($datos['tipo_negocio'], \App\Models\Tienda::TIPOS_CONSULTORIO, true) && $negocio->tipo_negocio !== $datos['tipo_negocio']) {
            $datos['mod_consultorio'] = true;
            if ($negocio->menu_oculto === null || $datos['tipo_negocio'] === 'odontologia') $datos['menu_oculto'] = \App\Models\Tienda::MENU_OCULTO_POR_TIPO[$datos['tipo_negocio']];
            // Odontología: la historia clínica sale con la plantilla dental y el odontograma
            if ($datos['tipo_negocio'] === 'odontologia') {
                \App\Models\Ajuste::guardar('t' . $negocio->id . '_hc_plantilla', 'odontologia');
                $datos['mod_alquiler'] = false;
            }
        }
        $datos['usa_tallas'] = \App\Models\Tienda::TIPOS[$datos['tipo_negocio']][2];
        // Al pasar a funeraria se enciende solo el módulo de obituarios
        if ($datos['tipo_negocio'] === 'contable' && $negocio->tipo_negocio !== 'contable') {
            $datos['mod_contable'] = true;
        }
        // Al pasar a eventos se enciende solo el módulo de eventos y entradas
        if ($datos['tipo_negocio'] === 'eventos' && $negocio->tipo_negocio !== 'eventos') {
            $datos['mod_eventos'] = true;
            if ($negocio->menu_oculto === null) $datos['menu_oculto'] = \App\Models\Tienda::MENU_OCULTO_POR_TIPO['eventos'];
        }
        if ($datos['tipo_negocio'] === 'funeraria' && $negocio->tipo_negocio !== 'funeraria') {
            $datos['mod_obituarios'] = true;
            if ($negocio->menu_oculto === null) $datos['menu_oculto'] = \App\Models\Tienda::MENU_OCULTO_POR_TIPO['funeraria'];
        }

        // Vende / solo alquila / vende y alquila: enciende o apaga Alquiler y muestra o esconde la caja de venta y el inventario
        $actividad = $datos['actividad'] ?? null;
        unset($datos['actividad']);
        $antes = $negocio->actividad_actual;
        // Plataforma 360: solo para quien alquila
        if ($request->has('mod_360') || $actividad) {
            $datos['mod_360'] = in_array($actividad ?: $antes, ['alquila', 'ambos'], true) && $request->boolean('mod_360');
        }
        if ($actividad) {
            $datos = array_merge($datos, \App\Models\Tienda::ajustesActividad($datos['menu_oculto'] ?? $negocio->menu_oculto, $datos['tipo_negocio'], $actividad, $antes));
        } else {
            $datos['mod_alquiler'] = (bool) $negocio->mod_alquiler;
        }

        $negocio->update($datos);
        if ($actividad && $actividad !== $antes) {
            $txt = ['alquila' => 'Su negocio quedó como "Solo alquila": entra directo a Alquileres y la caja de venta y los separados quedaron escondidos.',
                'ambos' => 'Su negocio quedó como "Vende y alquila": volvieron a aparecer la caja de venta y los separados, y Alquiler sigue en el menú.',
                'vende' => 'Su negocio quedó como "Vende": Alquiler ya no sale en el menú (sus alquileres no se borraron).'][$actividad];
            return back()->with('success', 'Datos del negocio guardados. ' . $txt);
        }
        return back()->with('success', 'Datos del negocio guardados.');
    }

    // Un clic desde Productos: el negocio empieza a manejar servicios (sin stock) o los apaga
    public function activarServicios(Request $request)
    {
        $negocio = Negocio::datos();
        $on = $request->boolean('activar', true);
        $negocio->update(['mod_servicios' => $on]);
        return redirect()->route('productos.index', $on ? ['ver' => 'servicios'] : [])->with('success', $on
            ? 'Listo: ya puede crear y administrar servicios. No llevan inventario y siempre están disponibles para vender.'
            : 'Servicios apagados. Los que ya tenía siguen a la venta como productos sin control de stock.');
    }
}
