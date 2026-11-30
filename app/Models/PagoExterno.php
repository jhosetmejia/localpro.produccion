<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Pago con Wompi de otro sistema (NES): ver App\Support\PagosExternos
class PagoExterno extends Model
{
    protected $table = 'pagos_externos';

    protected $guarded = ['id'];

    protected $casts = ['datos' => 'array', 'respuesta' => 'array', 'aprobado_at' => 'datetime', 'notificado_at' => 'datetime', 'monto' => 'float'];

    public function getCentavosAttribute(): int
    {
        return (int) round($this->monto * 100);
    }
}
