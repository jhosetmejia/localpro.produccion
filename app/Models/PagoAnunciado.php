<?php

namespace App\Models;

use App\Models\Concerns\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;

// Pago que el banco avisó por correo (Nequi, Bancolombia). Es informativo: no toca ventas ni caja.
class PagoAnunciado extends Model
{
    use PerteneceATienda;

    protected $table = 'pagos_anunciados';

    protected $fillable = ['tienda_id', 'banco', 'cuenta', 'monto', 'pagador', 'huella', 'nota', 'texto', 'anunciar', 'avisado_en'];

    protected $casts = ['monto' => 'float', 'anunciar' => 'boolean', 'avisado_en' => 'datetime', 'texto' => 'encrypted'];
}
