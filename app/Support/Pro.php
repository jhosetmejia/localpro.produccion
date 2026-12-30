<?php

namespace App\Support;

use App\Models\Tienda;

/**
 * 2026-12-30 (Jhoset): LocalPro tiene funciones gratis y funciones Pro. Aquí se decide, en un solo lugar, quién tiene Pro.
 * Para volver Pro otra función: preguntar Pro::tiene($tienda) en el servidor (no basta con esconder el botón)
 * y mostrar el cuadro layouts/partials/solo-pro.
 */
class Pro
{
    /** Pro: plan pago al día, el mes de prueba (se promete "con todo") y los negocios del súper administrador. */
    public static function tiene(?Tienda $t): bool
    {
        if (!$t) return false;
        if ($t->usuarios()->where('es_superadmin', true)->exists()) return true;
        if ($t->plan_vencido) return false;
        return $t->plan_vence !== null || ($t->plan && !$t->plan->es_gratis);
    }
}
