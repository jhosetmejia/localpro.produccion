<?php

namespace App\Models;

use App\Models\Concerns\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;

// Devolución o cambio de una venta del POS
class Devolucion extends Model
{
    use PerteneceATienda;

    protected $table = 'devoluciones';

    protected $fillable = ['codigo', 'pos_venta_id', 'caja_id', 'user_id', 'tipo', 'metodo_pago_id', 'total', 'saldo_disponible', 'motivo', 'anulada_en', 'anulada_por'];

    protected $casts = ['anulada_en' => 'datetime'];

    /**
     * Mueve el saldo a favor con el que se pagó una venta: positivo = vuelve al cliente (se anuló o corrigió la venta),
     * negativo = se gasta más. Si el pago no es con saldo a favor no hace nada. Va dentro de una transacción.
     */
    public static function moverSaldo(PosVentaPago $pago, float $monto): void
    {
        if (!$pago->metodo || $pago->metodo->nombre !== 'Saldo a favor' || abs($monto) < 0.005) return;
        $nc = static::where('codigo', strtoupper(trim((string) $pago->referencia)))->where('tipo', 'cambio')->whereNull('anulada_en')->lockForUpdate()->first();
        if (!$nc && $monto > 0) return;
        if (!$nc || (float) $nc->saldo_disponible + $monto < -0.004) {
            throw \Illuminate\Validation\ValidationException::withMessages(['cantidades' => 'El saldo a favor del cliente no alcanza para esa diferencia. Cobre la diferencia en una venta nueva.']);
        }
        $nc->update(['saldo_disponible' => min((float) $nc->total, round((float) $nc->saldo_disponible + $monto, 2))]);
    }

    // Las que cuentan (sin las anuladas por error)
    public function scopeVigentes($q)
    {
        return $q->whereNull($this->getTable() . '.anulada_en');
    }

    public function anulador()
    {
        return $this->belongsTo(User::class, 'anulada_por');
    }

    public function items()
    {
        return $this->hasMany(DevolucionItem::class);
    }

    public function venta()
    {
        return $this->belongsTo(PosVenta::class, 'pos_venta_id');
    }

    public function metodo()
    {
        return $this->belongsTo(MetodoPago::class, 'metodo_pago_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
