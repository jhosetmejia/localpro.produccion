<?php

namespace App\Models;

use App\Models\Concerns\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;

// Envío masivo de una plantilla de WhatsApp a las personas autorizadas
class WaCampana extends Model
{
    use PerteneceATienda;

    protected $table = 'wa_campanas';

    protected $fillable = ['cuenta_id', 'plantilla_id', 'user_id', 'nombre', 'lista', 'estado', 'programada_para', 'terminada_en', 'error'];

    protected $casts = ['programada_para' => 'datetime', 'terminada_en' => 'datetime'];

    public const ESTADOS = ['borrador' => ['Borrador', '#6b7570'], 'enviando' => ['Enviando', '#2f7cf6'], 'pausada' => ['Pausada', '#f5a300'], 'terminada' => ['Terminada', '#16b34a'], 'cancelada' => ['Cancelada', '#9aa69e']];

    public function cuenta() { return $this->belongsTo(RedCuenta::class, 'cuenta_id'); }
    public function plantilla() { return $this->belongsTo(WaPlantilla::class, 'plantilla_id'); }
    public function envios() { return $this->hasMany(WaEnvio::class, 'campana_id'); }

    public function getEstadoTextoAttribute(): string
    {
        if ($this->estado === 'enviando' && $this->programada_para?->isFuture()) return 'Programada';
        return self::ESTADOS[$this->estado][0] ?? $this->estado;
    }

    public function getEstadoColorAttribute(): string { return self::ESTADOS[$this->estado][1] ?? '#6b7570'; }

    /** Cuántos van: total, enviados (incluye entregados y leídos), entregados, leidos, fallidos, omitidos, pendientes, respondieron */
    public function resumen(): array
    {
        $n = $this->envios()->selectRaw('estado, COUNT(*) n')->groupBy('estado')->pluck('n', 'estado');
        $s = fn (...$e) => (int) collect($e)->sum(fn ($x) => $n[$x] ?? 0);
        return ['total' => (int) $n->sum(), 'enviados' => $s('enviado', 'entregado', 'leido'), 'entregados' => $s('entregado', 'leido'), 'leidos' => $s('leido'),
            'fallidos' => $s('fallido'), 'omitidos' => $s('omitido'), 'pendientes' => $s('pendiente', 'procesando'),
            'respondieron' => $this->envios()->whereNotNull('respondio_en')->count()];
    }
}
