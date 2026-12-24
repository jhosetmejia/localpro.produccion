<?php

namespace App\Models;

use App\Models\Concerns\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;

// Un mensaje de una campaña de WhatsApp para una persona
class WaEnvio extends Model
{
    use PerteneceATienda;

    protected $table = 'wa_envios';

    protected $fillable = ['tienda_id', 'campana_id', 'telefono', 'nombre', 'estado', 'wamid', 'error', 'enviado_en', 'respondio_en'];

    protected $casts = ['enviado_en' => 'datetime', 'respondio_en' => 'datetime'];

    public const ESTADOS = ['pendiente' => 'Por enviar', 'procesando' => 'Enviando', 'enviado' => 'Enviado', 'entregado' => 'Entregado', 'leido' => 'Leído', 'fallido' => 'No llegó', 'omitido' => 'No se envió'];

    // Orden de avance: un aviso atrasado de Meta no devuelve "leído" a "entregado"
    public const ORDEN = ['pendiente' => 0, 'procesando' => 1, 'enviado' => 2, 'entregado' => 3, 'leido' => 4];

    public function campana() { return $this->belongsTo(WaCampana::class, 'campana_id'); }
}
