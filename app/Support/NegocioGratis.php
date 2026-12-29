<?php

namespace App\Support;

use App\Models\Ajuste;
use App\Models\Asesor;
use App\Models\Plan;
use App\Models\Tienda;
use Illuminate\Support\Facades\DB;

/**
 * 2026-12-29 (Jhoset): beneficio de los asesores activos: un negocio propio con el plan anual gratis por un año.
 * Uno por asesor y una sola vez (ajuste asesor_negocio_gratis:{id} = id del negocio). No crea pago: no cuenta como
 * venta de la meta, ni como ingreso, ni genera comisiones. Al terminar el año el negocio renueva pagando su plan.
 */
class NegocioGratis
{
    public static function clave(Asesor $a): string
    {
        return 'asesor_negocio_gratis:' . $a->id;
    }

    /** Negocio al que ya le dio su año gratis (null = todavía lo puede usar) */
    public static function usado(Asesor $a): ?Tienda
    {
        $id = (int) Ajuste::valor(self::clave($a));
        return $id ? (Tienda::find($id) ?? (new Tienda)->forceFill(['id' => $id, 'nombre' => 'Negocio ' . $id])) : null;
    }

    /** Asesor aprobado, con su curso y activo */
    public static function puede(Asesor $a): bool
    {
        return $a->activo && $a->estado === 'activo' && $a->curso_aprobado_at !== null && Ajuste::valor(self::clave($a)) === null;
    }

    /** Sus negocios que pueden recibirlo: a su nombre, activos y que nunca han pagado un plan */
    public static function opciones(Asesor $a)
    {
        return Tienda::with('plan')->where('asesor_id', $a->id)->where('estado', 'activa')
            ->where(fn ($q) => $q->whereNull('tipo_negocio')->orWhere('tipo_negocio', '<>', 'creador'))
            ->orderBy('nombre')->get()->filter(fn ($t) => AvisosPlan::esPrueba($t))->values();
    }

    /** Activa el año gratis. Devuelve el mensaje de error, o null si quedó listo. */
    public static function activar(Asesor $a, int $tiendaId): ?string
    {
        $plan = Wompi::planAnual();
        if (!$plan) {
            return 'En este momento no se puede activar. Escríbale a LocalPro.';
        }
        return DB::transaction(function () use ($a, $tiendaId, $plan) {
            // Dos toques seguidos: el segundo espera al primero y ya lo encuentra usado
            $a = Asesor::whereKey($a->id)->lockForUpdate()->firstOrFail();
            if (!self::puede($a)) {
                return 'Ya usó su año gratis, o su usuario de asesor no está activo.';
            }
            $t = self::opciones($a)->firstWhere('id', $tiendaId);
            if (!$t) {
                return 'Elija un negocio inscrito con su enlace y que todavía no haya pagado un plan.';
            }
            // Los días de prueba que le quedan no se pierden: el año empieza cuando terminan
            $desde = $t->plan_vence && $t->plan_vence->isFuture() ? $t->plan_vence->copy()->addDay() : today();
            $t->forceFill(['plan_id' => $plan->id, 'plan_vence' => $desde->addDays($plan->dias - 1)])->save();
            Ajuste::guardar(self::clave($a), $t->id);
            RedComercial::historial($a, 'beneficio', 'Activó su año gratis de asesor en ' . $t->nombre . ' · hasta el ' . $t->plan_vence->format('d/m/Y'));
            return null;
        });
    }
}
