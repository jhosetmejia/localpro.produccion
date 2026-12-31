<?php

namespace App\Models;

use App\Models\Concerns\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

// Una pieza para redes (publicación o reel) hecha con productos del negocio. Nada se publica sin que alguien la apruebe.
class ContenidoPieza extends Model
{
    use PerteneceATienda;

    protected $table = 'contenido_piezas';

    protected $fillable = ['user_id', 'tipo', 'objetivo', 'plantilla', 'productos', 'frase', 'texto', 'imagen', 'video', 'duracion', 'estado', 'publicacion_id', 'aprobada_por', 'aprobada_en'];

    protected $casts = ['productos' => 'array', 'duracion' => 'float', 'aprobada_en' => 'datetime'];

    public function publicacion() { return $this->belongsTo(RedPublicacion::class, 'publicacion_id'); }

    public function getEsReelAttribute(): bool
    {
        return $this->tipo === 'reel';
    }

    /** Ya tiene su imagen (y su video, si es reel) */
    public function getListaAttribute(): bool
    {
        return $this->imagen && (!$this->es_reel || $this->video);
    }

    public function borrarArchivos(): void
    {
        foreach (array_filter([$this->imagen, $this->video]) as $r) Storage::disk('public')->delete($r);
    }
}
