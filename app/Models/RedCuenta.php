<?php

namespace App\Models;

use App\Models\Concerns\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;

// Página de Facebook (y su Instagram profesional, si lo tiene) o un correo (tipo 'correo') conectado a una tienda.
// En los correos, page_id = 'correo:<email>', page_nombre = el correo y page_token = la configuración cifrada (JSON).
class RedCuenta extends Model
{
    use PerteneceATienda;

    protected $table = 'redes_cuentas';

    protected $fillable = ['tipo', 'page_id', 'page_nombre', 'page_foto', 'page_token', 'ig_id', 'ig_usuario', 'ig_foto', 'conectado_por', 'estado', 'error', 'sincronizado_en', 'waba_id'];

    protected $casts = ['page_token' => 'encrypted', 'sincronizado_en' => 'datetime'];

    protected $hidden = ['page_token'];

    public function conversaciones() { return $this->hasMany(RedConversacion::class, 'cuenta_id'); }

    // Solo las cuentas de Facebook/Instagram (las de Meta)
    public function scopeMeta($q)
    {
        return $q->where(fn ($w) => $w->where('tipo', 'meta')->orWhereNull('tipo'));
    }

    public function scopeCorreo($q)
    {
        return $q->where('tipo', 'correo');
    }

    // Número de WhatsApp por la API oficial (envíos masivos y chats)
    public function scopeWhatsapp($q)
    {
        return $q->where('tipo', 'whatsapp');
    }

    public function getEsWhatsappAttribute(): bool
    {
        return $this->tipo === 'whatsapp';
    }

    // Acceso al número guardado cifrado (token, pin)
    public function getWhatsappTokenAttribute(): array
    {
        if (!$this->es_whatsapp) return [];
        $c = json_decode((string) $this->page_token, true);
        return is_array($c) ? $c : [];
    }

    // Canales de YouTube (solo para publicar videos; no tienen bandeja de mensajes)
    public function scopeYoutube($q)
    {
        return $q->where('tipo', 'youtube');
    }

    // Las cuentas que tienen mensajes: Facebook/Instagram y correo
    public function scopeConBandeja($q)
    {
        return $q->where(fn ($w) => $w->whereNull('tipo')->orWhere('tipo', '<>', 'youtube'));
    }

    public function getEsCorreoAttribute(): bool
    {
        return $this->tipo === 'correo';
    }

    // Foto de la cuenta. Las de Facebook/Instagram que guarda Meta vencen a los días (salían rotas):
    // para las páginas se usa la dirección fija de su foto de perfil, que no vence.
    public function getFotoUrlAttribute(): ?string
    {
        if ($this->es_correo || $this->es_whatsapp) return null;
        if ($this->es_youtube) return $this->page_foto;
        return preg_match('/^\d+$/', (string) $this->page_id) ? 'https://graph.facebook.com/' . $this->page_id . '/picture?type=normal' : ($this->page_foto ?: $this->ig_foto);
    }

    public function getEsYoutubeAttribute(): bool
    {
        return $this->tipo === 'youtube';
    }

    // YouTube: llaves de acceso de Google guardadas cifradas (access, refresh, vence)
    public function getYoutubeTokenAttribute(): array
    {
        if (!$this->es_youtube) return [];
        $c = json_decode((string) $this->page_token, true);
        return is_array($c) ? $c : [];
    }

    public function guardarYoutubeToken(array $t): void
    {
        $this->forceFill(['page_token' => json_encode($t)])->save();
    }

    // Configuración del correo (servidor, usuario, clave…) guardada cifrada
    public function getCorreoConfigAttribute(): array
    {
        if (!$this->es_correo) return [];
        $c = json_decode((string) $this->page_token, true);
        return is_array($c) ? $c : [];
    }

    public function guardarCorreoConfig(array $cfg): void
    {
        $this->forceFill(['page_token' => json_encode($cfg)])->save();
    }

    public function getTieneInstagramAttribute(): bool
    {
        return filled($this->ig_id);
    }
}
