<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PagoSuscripcion extends Model
{
    protected $table = 'pagos_suscripcion';

    // Pagos de prueba (php artisan wompi:prueba): activan el plan pero no generan comisiones ni cuentan como pago anterior
    public const PREFIJO_PRUEBA = 'LP-PRUEBA-';

    public function getEsPruebaAttribute(): bool
    {
        return str_starts_with((string) $this->referencia, self::PREFIJO_PRUEBA);
    }

    protected $fillable = ['productos_extra', 'donacion', 'tienda_id', 'plan_id', 'monto', 'moneda', 'cobro_cop', 'metodo', 'referencia', 'estado', 'periodo_desde', 'periodo_hasta', 'nota', 'registrado_por', 'respuesta', 'abono_saldo'];

    protected $casts = ['periodo_desde' => 'date', 'periodo_hasta' => 'date', 'respuesta' => 'array'];

    // Formas en que el súper administrador puede recibir un pago por fuera de la pasarela
    public const FORMAS_MANUALES = ['efectivo' => 'Efectivo', 'nequi' => 'Nequi', 'transferencia' => 'Transferencia'];

    // Se puede aprobar a mano: está pendiente y no es un pago de prueba
    public function getAprobableAttribute(): bool
    {
        return $this->estado === 'pendiente' && !$this->es_prueba;
    }

    // Paquete de productos extra (pago único): no es una venta ni una renovación de plan
    public function getEsAmpliacionAttribute(): bool
    {
        return (int) $this->productos_extra > 0;
    }

    // Solo pagos de planes (sin los paquetes de productos extra)
    public function scopeDePlan($q)
    {
        return $q->whereNull('productos_extra');
    }

    // Qué se pagó: "100 productos más" o el nombre del plan
    public function getConceptoAttribute(): string
    {
        return $this->es_ampliacion
            ? number_format((int) $this->productos_extra, 0, ',', '.') . ' productos más'
            : (string) ($this->plan->nombre ?? 'Plan');
    }

    // Expresión SQL del valor del pago en pesos (los de otra moneda con lo que cobró Wompi o a la tasa del día), para sumar ingresos
    public static function sqlEnCop(): \Illuminate\Contracts\Database\Query\Expression
    {
        return \Illuminate\Support\Facades\DB::raw(\App\Support\Moneda::sqlACop('monto', 'moneda', 'cobro_cop'));
    }

    // Valor de este pago en pesos colombianos
    public function getMontoCopAttribute(): float
    {
        return \App\Support\Moneda::esExtranjera($this->moneda)
            ? (float) ($this->cobro_cop ?? \App\Support\Moneda::aCop($this->monto, $this->moneda))
            : (float) $this->monto;
    }

    // $220.000 o US$55 según la moneda del pago
    public function getMontoTextoAttribute(): string
    {
        return \App\Support\Moneda::formato($this->monto, $this->moneda ?: 'COP');
    }

    // Enlace firmado al comprobante (soporte de pago y vigencia del servicio): lo abre el negocio o su contador sin entrar
    public function getUrlComprobanteAttribute(): string
    {
        return url(\Illuminate\Support\Facades\URL::signedRoute('pagar.comprobante', ['pago' => $this->id], null, false));
    }

    // "un (1) año", "tres (3) meses", "15 días" según el período pagado
    public function getDuracionTextoAttribute(): string
    {
        if ($this->es_ampliacion) return 'pago único';
        $dias = $this->periodo_desde && $this->periodo_hasta
            ? $this->periodo_desde->diffInDays($this->periodo_hasta) + 1
            : (int) ($this->plan->dias ?? 0);
        if ($dias <= 0) return 'sin vencimiento';
        $letras = [1 => 'un', 2 => 'dos', 3 => 'tres', 4 => 'cuatro', 5 => 'cinco', 6 => 'seis', 7 => 'siete', 8 => 'ocho', 9 => 'nueve', 10 => 'diez', 11 => 'once', 12 => 'doce'];
        if ($dias >= 360) {
            $n = max(1, (int) round($dias / 365));
            return ($letras[$n] ?? $n) . " ({$n}) " . ($n === 1 ? 'año' : 'años');
        }
        if ($dias >= 28) {
            $n = max(1, (int) round($dias / 30));
            return ($letras[$n] ?? $n) . " ({$n}) " . ($n === 1 ? 'mes' : 'meses');
        }
        return $dias . ' ' . ($dias === 1 ? 'día' : 'días');
    }

    public function tienda()
    {
        return $this->belongsTo(Tienda::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Aprueba el pago y extiende el plan de la tienda desde su vencimiento (o desde hoy si ya venció).
     */
    public function aprobar(): void
    {
        if ($this->estado === 'aprobado') {
            return;
        }
        // Paquete de productos extra: solo sube el límite. No toca el plan ni su fecha, y no genera comisiones ni referidos
        if ($this->es_ampliacion) {
            \Illuminate\Support\Facades\DB::transaction(function () {
                $this->update(['estado' => 'aprobado']);
                Tienda::whereKey($this->tienda_id)->increment('productos_extra', (int) $this->productos_extra);
            });
            return;
        }
        $tienda = $this->tienda;
        $plan = $this->plan;
        // 2026-12-21 (Jhoset): quien paga durante la prueba gratis no pierde los días que le quedan: el plan arranca al terminar la prueba
        $enPrueba = $plan->dias && \App\Support\AvisosPlan::esPrueba($tienda);
        $desde = $tienda->plan_vence && $tienda->plan_vence->isFuture() && ((int) $tienda->plan_id === (int) $plan->id || $enPrueba)
            ? $tienda->plan_vence->copy()->addDay()
            : today();
        $hasta = $plan->dias ? $desde->copy()->addDays($plan->dias - 1) : null;

        $this->update(['estado' => 'aprobado', 'periodo_desde' => $desde, 'periodo_hasta' => $hasta]);
        $tienda->forceFill(['plan_id' => $plan->id, 'plan_vence' => $hasta, 'estado' => 'activa'])->save();

        // Comisiones de la red comercial (si el negocio llegó por un asesor)
        try {
            \App\Support\Comisiones::generar($this->fresh());
        } catch (\Throwable $e) {
            report($e);
        }
        // Referidos entre negocios: descuenta el saldo usado y abona al negocio que lo invitó
        try {
            \App\Support\Referidos::alAprobar($this->fresh());
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
