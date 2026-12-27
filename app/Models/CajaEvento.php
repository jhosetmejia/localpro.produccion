<?php

namespace App\Models;

use App\Models\Concerns\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;

// Registro de lo que pasó con la caja y el dueño debe poder revisar (no se edita ni se borra desde el sistema)
class CajaEvento extends Model
{
    use PerteneceATienda;

    protected $table = 'caja_eventos';

    protected $fillable = ['caja_id', 'user_id', 'tipo', 'valor', 'detalle'];

    protected $casts = ['valor' => 'float'];

    public function user() { return $this->belongsTo(User::class); }
    public function caja() { return $this->belongsTo(Caja::class); }
}
