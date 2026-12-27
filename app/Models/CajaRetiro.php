<?php

namespace App\Models;

use App\Models\Concerns\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;

// Efectivo que se saca de la caja a mitad de turno (no es un gasto: lo recibe alguien del negocio)
class CajaRetiro extends Model
{
    use PerteneceATienda;

    protected $table = 'caja_retiros';

    protected $fillable = ['caja_id', 'user_id', 'valor', 'recibe', 'nota', 'anulado_en', 'anulado_por'];

    protected $casts = ['anulado_en' => 'datetime', 'valor' => 'float'];

    public function user() { return $this->belongsTo(User::class); }
    public function caja() { return $this->belongsTo(Caja::class); }
}
