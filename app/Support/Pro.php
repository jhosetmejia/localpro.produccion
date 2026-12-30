<?php

namespace App\Support;

use App\Models\Tienda;
use App\Models\User;

/**
 * 2026-12-30 (Jhoset): LocalPro tiene plan Gratis ($0, limitado) y plan Pro (todo el sistema). Al terminar la prueba o el plan
 * pago ya no se bloquea todo: el negocio pasa a Gratis. Aquí se decide, en un solo lugar, quién tiene Pro y qué es gratis.
 *
 * Lo que no esté en RUTAS_GRATIS es Pro: una función nueva queda Pro sola. Lo hace cumplir RequiereTienda en el servidor.
 */
class Pro
{
    public const MAX_PRODUCTOS = 100;
    public const MAX_USUARIOS = 1; // vende el dueño

    // Precio nuevo del plan anual. Las condiciones de uso prometen avisar 30 días antes todo cambio de precio.
    public const PRECIO_NUEVO = 250000;
    public const PRECIO_DESDE = '2027-02-01';

    public const RUTAS_GRATIS = [
        // Vender
        'panel', 'pos.*', 'cajas.*', 'devoluciones.*', 'metodos-pago.*', 'impresora.*',
        'productos.*', 'variantes.*', 'categorias.*', 'marcas.*', 'presentaciones.*',
        'clientes.index', 'clientes.create', 'clientes.store', 'clientes.show', 'clientes.edit', 'clientes.update', 'clientes.destroy',
        // Su cuenta y su negocio
        'negocio.*', 'menu.*', 'users.*', 'cuenta.*', 'primeros.pasos', 'bienvenida.*', 'notificaciones.*', 'aprende.*', 'plan.*', 'beneficios.*', 'logout',
        // Estas se cuidan solas: muestran el cuadro Pro y dejan quitar los correos ya guardados
        'pagos-voz.*',
    ];

    // Excepciones dentro de lo gratis
    private const RUTAS_PRO = ['pos.a-separado', 'negocio.gratis.*'];

    /** Pro: plan pago o prueba vigentes, sin fecha de vencimiento (cortesía del administrador) o negocio del súper administrador. */
    public static function tiene(?Tienda $t): bool
    {
        return $t && (!$t->plan_vencido || $t->usuarios()->where('es_superadmin', true)->exists());
    }

    /** null = puede entrar; si no, el motivo para mostrarle. */
    public static function bloqueo(Tienda $t, User $u, $request): ?string
    {
        if ($u->es_superadmin || self::tiene($t)) return null;
        if (!self::esDueno($t, $u) && !$request->routeIs('plan.*', 'cuenta.*', 'logout')) {
            return 'El plan Gratis es para un solo usuario: el dueño. Con Pro vuelve a entrar todo el equipo.';
        }
        return $request->routeIs(...self::RUTAS_GRATIS) && !$request->routeIs(...self::RUTAS_PRO) ? null : 'Esta función es del plan Pro. Lo que ya tenía aquí sigue guardado.';
    }

    private static function esDueno(Tienda $t, User $u): bool
    {
        $id = $t->usuarios()->whereHas('roles', fn ($q) => $q->where('name', 'dueno'))->orderBy('id')->value('id') ?? $t->usuarios()->orderBy('id')->value('id');
        return (int) $id === (int) $u->id;
    }

    /** Todavía no rige el precio nuevo: "Desde el 1 de febrero de 2027: $250.000 al año". */
    public static function avisoPrecio(): ?string
    {
        if (today()->toDateString() >= self::PRECIO_DESDE) return null;
        return 'Desde el ' . \Carbon\Carbon::parse(self::PRECIO_DESDE)->locale('es')->isoFormat('D [de] MMMM [de] YYYY') . ' el plan anual cuesta ' . Moneda::formato(self::PRECIO_NUEVO, 'COP') . '. Quien pague antes conserva el precio de hoy por todo su año.';
    }
}
