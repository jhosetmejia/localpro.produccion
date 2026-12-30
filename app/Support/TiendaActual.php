<?php

namespace App\Support;

use App\Models\Tienda;

/**
 * La tienda con la que se está trabajando en esta petición.
 * Todo lo que pertenece a una tienda se filtra y se guarda con este id.
 */
class TiendaActual
{
    private static ?int $id = null;
    private static ?Tienda $tienda = null;

    public static function set(?int $id): void
    {
        self::$id = $id;
        self::$tienda = null;
    }

    public static function id(): ?int
    {
        return self::$id;
    }

    public static function tienda(): ?Tienda
    {
        if (self::$id && (!self::$tienda || self::$tienda->id !== self::$id)) {
            self::$tienda = Tienda::find(self::$id);
        }
        return self::$id ? self::$tienda : null;
    }

    /**
     * Revisa el límite del plan (usuarios o productos). Devuelve un mensaje si ya llegó al máximo.
     */
    public static function limitePlan(string $que): ?string
    {
        $u = self::uso($que);
        if (!$u || $u['actual'] < $u['max']) {
            return null;
        }
        if ($que === 'usuarios') {
            return $u['gratis']
                ? "El plan Gratis permite " . ($u['max'] === 1 ? "un solo usuario: el dueño" : "el dueño y " . ($u['max'] - 1) . " vendedores") . ". Pásate a Pro en \"Mi plan\" para agregar más personas."
                : "Su plan {$u['plan']} permite hasta {$u['max']} usuarios. Mejore su plan en \"Mi plan\" para agregar más.";
        }
        return $u['gratis']
            ? "El plan Gratis permite hasta {$u['max']} productos. Pásate a Pro en \"Mi plan\" para crear más productos."
            : "Llegaste al límite de {$u['max']} productos de tu plan. Amplíalo en \"Mi plan\": " . AmpliarProductos::oferta() . '.';
    }

    /** ['actual','max','plan','gratis','extra'] o null si el plan no tiene límite */
    public static function uso(string $que): ?array
    {
        // Plan Gratis: límites fijos, sin importar qué plan tuvo antes
        if (self::tienda() && !Pro::tiene(self::tienda())) {
            $actual = $que === 'usuarios' ? \App\Models\User::where('tienda_id', self::id())->count() : \App\Models\Producto::where('estado', 1)->count();
            return ['actual' => $actual, 'max' => $que === 'usuarios' ? Pro::MAX_USUARIOS : Pro::MAX_PRODUCTOS, 'plan' => 'Gratis', 'gratis' => true, 'extra' => 0];
        }
        $plan = self::tienda()?->plan;
        $max = $que === 'usuarios' ? $plan?->max_usuarios : $plan?->max_productos;
        if (!$max) {
            return null;
        }
        $gratis = (float) $plan->precio <= 0 && !$plan->dias;
        // Paquetes de productos extra comprados a LocalPro (solo cuentan en planes pagos)
        $extra = $que === 'productos' && !$gratis ? (int) (self::tienda()->productos_extra ?? 0) : 0;
        $actual = $que === 'usuarios'
            ? \App\Models\User::where('tienda_id', self::id())->count()
            : \App\Models\Producto::where('estado', 1)->count(); // los ocultos no cuentan para el límite
        return ['actual' => $actual, 'max' => (int) $max + $extra, 'plan' => $plan->nombre, 'gratis' => $gratis, 'extra' => $extra];
    }

    /**
     * Ejecuta algo como si se estuviera dentro de otra tienda (o de ninguna).
     */
    public static function como(?int $id, callable $fn)
    {
        $antes = self::$id;
        self::set($id);
        try {
            return $fn();
        } finally {
            self::set($antes);
        }
    }
}
