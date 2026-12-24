<?php

namespace App\Models;

use App\Models\Concerns\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;

// Personas que autorizaron recibir mensajes del negocio por WhatsApp (y las que pidieron no recibir más)
class WaAutorizacion extends Model
{
    use PerteneceATienda;

    protected $table = 'wa_autorizaciones';

    protected $fillable = ['tienda_id', 'telefono', 'nombre', 'acepta', 'lista', 'origen', 'user_id', 'acepto_at', 'baja_at'];

    protected $casts = ['acepta' => 'boolean', 'acepto_at' => 'datetime', 'baja_at' => 'datetime'];

    /**
     * Anota la autorización. Quien ya pidió la baja NO se vuelve a activar cargando una lista:
     * solo si la misma persona lo pide ($ellaLoPidio). Devuelve true si quedó autorizada.
     */
    public static function autorizar(string $telefono, ?string $nombre, string $origen, ?string $lista = null, ?int $userId = null, bool $ellaLoPidio = false): bool
    {
        $a = static::firstOrNew(['telefono' => $telefono]);
        if ($a->exists && !$a->acepta && !$ellaLoPidio) return false;
        $nueva = !$a->exists || !$a->acepta;
        $a->fill(['acepta' => true, 'nombre' => $nombre ? mb_substr($nombre, 0, 120) : $a->nombre, 'lista' => $lista ?: $a->lista]);
        if ($nueva) $a->fill(['origen' => mb_substr($origen, 0, 200), 'user_id' => $userId, 'acepto_at' => now(), 'baja_at' => null]);
        $a->save();
        return true;
    }

    // Devuelve true si es una baja nueva
    public static function darDeBaja(string $telefono, string $origen, ?string $nombre = null): bool
    {
        $a = static::firstOrNew(['telefono' => $telefono]);
        if ($a->exists && !$a->acepta) return false;
        $a->fill(['acepta' => false, 'nombre' => $a->nombre ?: $nombre, 'origen' => $a->origen ?: mb_substr($origen, 0, 200), 'baja_at' => now()])->save();
        return true;
    }
}
