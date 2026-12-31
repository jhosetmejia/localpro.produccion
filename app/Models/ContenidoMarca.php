<?php

namespace App\Models;

use App\Models\Concerns\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

// "Mi marca": logo, colores, tono y datos con los que salen todas las piezas del negocio
class ContenidoMarca extends Model
{
    use PerteneceATienda;

    protected $table = 'contenido_marcas';

    protected $fillable = ['logo', 'color', 'acento', 'vende', 'direccion', 'whatsapp', 'desde_anio', 'tono', 'historia', 'evitar', 'hashtags'];

    public const TONOS = ['usted' => 'De usted, cercano', 'tu' => 'De tú, juvenil', 'formal' => 'Formal'];

    /** La marca guardada, o una armada con los datos que ya tiene el negocio (sin guardar) */
    public static function de(Tienda $t): self
    {
        return self::first() ?? new self([
            'color' => '#111111', 'acento' => '#ffffff', 'tono' => 'usted', 'direccion' => $t->direccion ? mb_substr($t->direccion, 0, 160) : null,
            'whatsapp' => $t->telefono, 'hashtags' => '#' . preg_replace('/[^\p{L}\p{N}]/u', '', $t->nombre) . ($t->ciudad ? ' #' . preg_replace('/[^\p{L}\p{N}]/u', '', $t->ciudad) : ''),
        ]);
    }

    public function logoUrl(?Tienda $t): ?string
    {
        return $this->logo ? Storage::disk('public')->url($this->logo) : $t?->logo_url;
    }
}
