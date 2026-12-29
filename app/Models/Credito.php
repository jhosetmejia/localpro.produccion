<?php

namespace App\Models;

use App\Models\Concerns\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

// Lo que un cliente quedó debiendo de una venta (fiado). Los abonos se reparten del crédito más viejo al más nuevo.
class Credito extends Model
{
    use PerteneceATienda;

    protected $table = 'creditos';

    protected $fillable = ['numero', 'cliente_id', 'cliente_nombre', 'user_id', 'pos_venta_id', 'total', 'abonado', 'estado', 'vence_en'];

    protected $casts = ['vence_en' => 'date', 'total' => 'float', 'abonado' => 'float'];

    public function cliente() { return $this->belongsTo(Cliente::class); }
    public function venta() { return $this->belongsTo(PosVenta::class, 'pos_venta_id'); }
    public function user() { return $this->belongsTo(User::class); }

    public function getSaldoAttribute(): float
    {
        return $this->estado === 'anulado' ? 0.0 : max(0, round($this->total - $this->abonado, 2));
    }

    public function getVencidoAttribute(): bool
    {
        return $this->estado === 'activo' && $this->vence_en && $this->vence_en->lt(today());
    }

    /** Lo que debe un cliente hoy, sumando todas sus compras fiadas. */
    public static function deuda(?int $clienteId): float
    {
        return $clienteId ? round((float) static::where('cliente_id', $clienteId)->where('estado', 'activo')->selectRaw('SUM(total - abonado) d')->value('d'), 2) : 0.0;
    }

    public static function siguienteNumero(): string
    {
        return self::consecutivo(static::query(), 'CR-');
    }

    public static function consecutivo($consulta, string $prefijo): string
    {
        $max = (int) $consulta->selectRaw('MAX(CAST(SUBSTRING(numero, 4) AS UNSIGNED)) m')->value('m');
        return $prefijo . str_pad((string) ($max + 1), 6, '0', STR_PAD_LEFT);
    }

    /** Suma (o resta, si es negativo) a lo abonado y deja el estado al día. */
    public function mover(float $monto): void
    {
        $this->abonado = max(0, round($this->abonado + $monto, 2));
        if ($this->estado !== 'anulado') $this->estado = $this->total - $this->abonado <= 0.009 ? 'pagado' : 'activo';
        $this->save();
    }

    /**
     * Registra un abono y lo reparte entre los créditos dados, del más viejo al más nuevo.
     * Va siempre dentro de una transacción, con la tienda y los créditos ya bloqueados.
     */
    public static function abonar(Collection $creditos, float $monto, array $datos): CreditoAbono
    {
        $queda = round($monto, 2);
        $detalle = [];
        foreach ($creditos as $c) {
            if ($queda <= 0) break;
            $parte = min($queda, $c->saldo);
            if ($parte <= 0) continue;
            $c->mover($parte);
            $queda = round($queda - $parte, 2);
            $detalle[] = ['credito_id' => $c->id, 'numero' => $c->numero, 'monto' => $parte];
        }
        $cliente = $creditos->first()?->cliente_id;
        return CreditoAbono::create($datos + [
            'cliente_id' => $cliente, 'numero' => self::consecutivo(CreditoAbono::query(), 'AC-'), 'user_id' => Auth::id(),
            'monto' => round($monto - $queda, 2), 'saldo_despues' => self::deuda($cliente), 'detalle' => $detalle,
        ]);
    }
}
