<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Support\TiendaActual;
use Illuminate\Http\JsonResponse;

/**
 * 2026-11-30 (Jhoset): LocalProCut como CapCut, con "Kit de marca" y "Plantillas".
 * Si la persona entró a LocalPro, el editor trae solo el logo, los datos y los productos (con foto y precio) de su negocio.
 * Las direcciones van sin dominio (el editor solo se conecta a localproo.com).
 */
class cutMarcaController extends Controller
{
    public function datos(): JsonResponse
    {
        $t = auth()->check() ? TiendaActual::tienda() : null;
        if (! $t) {
            return response()->json(['ok' => true, 'sesion' => auth()->check(), 'negocio' => null, 'productos' => []]);
        }
        $ruta = fn (?string $u) => $u ? (parse_url($u, PHP_URL_PATH) ?: null).((parse_url($u, PHP_URL_QUERY) ?? '') !== '' ? '?'.parse_url($u, PHP_URL_QUERY) : '') : null;
        $productos = Producto::query()->where('estado', 1)->whereNotNull('img_path')->orderByDesc('updated_at')->limit(60)->get()
            ->map(function ($p) use ($ruta) {
                $foto = $ruta($p->foto_url);
                if (! $foto) {
                    return null;
                }
                $antes = (float) $p->precio_antes > (float) $p->precio_venta ? dinero($p->precio_antes) : null;

                return ['id' => $p->id, 'nombre' => $p->nombre, 'precio' => (float) $p->precio_venta > 0 ? dinero($p->precio_venta) : '', 'antes' => $antes, 'foto' => $foto];
            })->filter()->values();

        return response()->json(['ok' => true, 'sesion' => true,
            'negocio' => [
                'nombre' => $t->nombre,
                'logo' => $ruta($t->logo_url),
                'whatsapp' => $t->telefono ? numero_whatsapp($t->telefono) : null,
                'telefono' => $t->telefono,
                'direccion' => trim(($t->direccion ?? '').($t->ciudad ? ', '.$t->ciudad : ''), ', '),
                'link' => preg_replace('#^https?://#', '', $t->url_catalogo),
            ],
            'productos' => $productos]);
    }
}
