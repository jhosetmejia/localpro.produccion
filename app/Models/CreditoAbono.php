<?php

namespace App\Models;

use App\Models\Concerns\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;

// Abono de un cliente a lo que debe. La plata entra a la caja abierta de quien lo recibe.
class CreditoAbono extends Model
{
    use PerteneceATienda;

    protected $table = 'credito_abonos';

    protected $fillable = ['cliente_id', 'numero', 'caja_id', 'user_id', 'metodo_pago_id', 'devolucion_id', 'monto', 'saldo_despues', 'detalle', 'nota', 'anulado'];

    protected $casts = ['monto' => 'float', 'saldo_despues' => 'float', 'detalle' => 'array', 'anulado' => 'boolean'];

    public function cliente() { return $this->belongsTo(Cliente::class); }
    public function metodo() { return $this->belongsTo(MetodoPago::class, 'metodo_pago_id'); }
    public function user() { return $this->belongsTo(User::class); }
}
