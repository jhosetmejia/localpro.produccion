<?php

namespace App\Models;

use App\Models\Concerns\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

// Plantilla de WhatsApp: el mensaje que Meta revisa y aprueba antes de poder mandarlo en una campaña
class WaPlantilla extends Model
{
    use PerteneceATienda;

    protected $table = 'wa_plantillas';

    protected $fillable = ['cuenta_id', 'titulo', 'nombre', 'idioma', 'categoria', 'cuerpo', 'imagen', 'boton_texto', 'boton_url', 'estado', 'motivo', 'meta_id'];

    // Se mandan a Meta antes de guardarla en la base, así que no pueden depender de los valores por defecto de la tabla
    protected $attributes = ['idioma' => 'es', 'categoria' => 'MARKETING', 'estado' => 'PENDING'];

    public const ESTADOS = ['PENDING' => ['En revisión de Meta', '#f5a300'], 'APPROVED' => ['Aprobada', '#16b34a'], 'REJECTED' => ['Rechazada', '#d61f69'],
        'PAUSED' => ['Pausada por Meta', '#8a6400'], 'DISABLED' => ['Desactivada por Meta', '#6b7570']];

    public const CATEGORIAS = ['MARKETING' => 'Promoción', 'UTILITY' => 'Aviso'];

    public const BOTON_BAJA = 'No recibir más';
    public const PIE_BAJA = 'Responda BAJA para no recibir más mensajes.';

    public function cuenta() { return $this->belongsTo(RedCuenta::class, 'cuenta_id'); }

    public function getEstadoTextoAttribute(): string { return self::ESTADOS[$this->estado][0] ?? $this->estado; }
    public function getEstadoColorAttribute(): string { return self::ESTADOS[$this->estado][1] ?? '#6b7570'; }
    public function getCategoriaTextoAttribute(): string { return self::CATEGORIAS[$this->categoria] ?? $this->categoria; }
    public function getImagenUrlAttribute(): ?string { return $this->imagen ? url(Storage::url($this->imagen)) : null; }

    // Primer nombre limpio (Meta no acepta saltos de línea ni muchos espacios en los datos)
    public static function primerNombre(?string $nombre): string
    {
        $n = trim(preg_replace('/\s+/u', ' ', (string) $nombre));
        $n = $n === '' ? '' : explode(' ', $n)[0];
        return $n === '' ? 'cliente' : mb_substr(mb_convert_case($n, MB_CASE_TITLE), 0, 40);
    }

    // El mensaje como lo recibe la persona
    public function textoPara(?string $nombre): string
    {
        return str_replace('{nombre}', self::primerNombre($nombre), $this->cuerpo);
    }
}
