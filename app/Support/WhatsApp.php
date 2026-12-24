<?php

namespace App\Support;

use App\Models\Ajuste;
use App\Models\RedConversacion;
use App\Models\RedCuenta;
use App\Models\RedMensaje;
use App\Models\Tienda;
use App\Models\WaAutorizacion;
use App\Models\WaCampana;
use App\Models\WaEnvio;
use App\Models\WaPlantilla;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * WhatsApp por la API oficial de Meta (Cloud API): plantillas, campañas masivas y respuestas en la bandeja de "Mis redes".
 * El número es una RedCuenta tipo 'whatsapp': page_id = id del número en Meta, waba_id = cuenta de WhatsApp,
 * page_token = {token, pin} cifrado. Usa la misma app de Meta de "Mis redes" (llaves y webhook).
 */
class WhatsApp
{
    // Fallas que son de la cuenta (no de la persona): se pausa la campaña en vez de quemar toda la lista
    private const DE_CUENTA = [
        0 => 'La conexión con WhatsApp venció. Vuelva a conectar el número.',
        3 => 'La app de Meta no tiene permiso para enviar por este número.',
        10 => 'La app de Meta no tiene permiso para enviar por este número.',
        190 => 'La conexión con WhatsApp venció. Vuelva a conectar el número.',
        200 => 'La app de Meta no tiene permiso para enviar por este número.',
        368 => 'Meta bloqueó temporalmente esta cuenta por incumplir sus políticas. Revise el Administrador de WhatsApp.',
        131031 => 'Meta bloqueó esta cuenta de WhatsApp. Revise el Administrador de WhatsApp.',
        131042 => 'Falta el medio de pago: agréguelo en el Administrador de WhatsApp de Meta para poder enviar.',
        131045 => 'El número no está bien registrado en Meta. Vuelva a conectarlo.',
        131048 => 'Meta frenó los envíos de este número porque varias personas lo reportaron o lo bloquearon. Espere unos días y escriba solo a quien lo autorizó.',
        132001 => 'La plantilla no existe en Meta o todavía no está aprobada.',
        132007 => 'La plantilla incumple las políticas de WhatsApp.',
        132015 => 'Meta pausó esta plantilla porque a la gente no le gustó. Cámbiela o use otra.',
        132016 => 'Meta desactivó esta plantilla. Cree una nueva.',
        133010 => 'El número no está registrado en la API de WhatsApp. Vuelva a conectarlo.',
    ];

    // Vamos muy rápido o se llegó al tope del día: se deja para más tarde, sin perder a nadie
    private const DE_LIMITE = [4, 80007, 130429, 131056, 133016];

    private const DE_PERSONA = [
        131026 => 'El número no tiene WhatsApp o no puede recibir este mensaje.',
        131047 => 'Pasaron más de 24 horas desde su último mensaje.',
        131049 => 'Meta no lo entregó: esa persona ya recibió muchas promociones estos días.',
        131050 => 'La persona pidió no recibir promociones.',
        131051 => 'Tipo de mensaje no permitido.',
        130472 => 'Meta no entrega promociones a este número por ahora.',
        131021 => 'Es el mismo número que envía.',
    ];

    // ---------- Configuración ----------
    public static function configId(): ?string
    {
        $c = preg_replace('/\D/', '', (string) Ajuste::valor('meta_wa_config_id'));
        return $c !== '' ? $c : (config('whatsapp.config_id') ?: null);
    }

    // ¿Este negocio ya puede conectar su número solo? (Meta aprobó la app, o es un negocio de prueba)
    public static function puedeConectar(?Tienda $t): bool
    {
        return Meta::activo() && self::configId() && Meta::tiendaConAcceso($t);
    }

    public static function cuenta(): ?RedCuenta
    {
        return RedCuenta::whatsapp()->where('estado', '<>', 'desconectada')->latest('id')->first();
    }

    // Se muestra la pestaña si ya tiene número, si ya lo puede conectar o si entra el administrador de LocalPro
    public static function visible(): bool
    {
        return self::cuenta() || self::puedeConectar(TiendaActual::tienda()) || (bool) auth()->user()?->es_superadmin;
    }

    // ---------- Teléfonos ----------
    // 300 123 4567 → 573001234567. Con "+" adelante se respeta el indicativo escrito. null si no sirve.
    public static function telefono(?string $tel): ?string
    {
        $tel = trim((string) $tel);
        $n = preg_replace('/\D/', '', $tel);
        if ($n === '') return null;
        if (!str_starts_with($tel, '+')) $n = (string) numero_whatsapp($n);
        if (str_starts_with($n, '57')) return preg_match('/^573\d{9}$/', $n) ? $n : null; // en Colombia, solo celulares
        return strlen($n) >= 10 && strlen($n) <= 15 ? $n : null;
    }

    // ---------- Horario legal ----------
    /**
     * Ley 2300 de 2023 (arts. 3 y 5): publicidad solo de lunes a viernes 7 a. m.–7 p. m. y sábados 8 a. m.–3 p. m., nunca domingos ni festivos.
     */
    public static function enHorario(?Carbon $f = null): bool
    {
        $f = ($f ?: now())->copy()->setTimezone('America/Bogota');
        if ($f->isSunday() || self::esFestivo($f)) return false;
        $h = $f->hour + $f->minute / 60;
        return $f->isSaturday() ? $h >= 8 && $h < 15 : $h >= 7 && $h < 19;
    }

    // Próximo momento permitido (el mismo si ya está en horario)
    public static function proximoHorario(?Carbon $f = null): Carbon
    {
        $f = ($f ?: now())->copy()->setTimezone('America/Bogota');
        for ($i = 0; $i < 15 && !self::enHorario($f); $i++) {
            $abre = $f->copy()->setTime($f->isSaturday() ? 8 : 7, 0);
            if ($f->lt($abre) && self::enHorario($abre)) return $abre->setTimezone(config('app.timezone'));
            $f = $f->addDay()->startOfDay();
        }
        return $f->setTimezone(config('app.timezone'));
    }

    // Festivos de Colombia (Ley 51 de 1983): fijos, los que pasan al lunes y los que dependen de la Pascua
    public static function esFestivo(Carbon $f): bool
    {
        static $cache = [];
        $a = $f->year;
        if (!isset($cache[$a])) {
            $dias = [];
            foreach (['01-01', '05-01', '07-20', '08-07', '12-08', '12-25'] as $d) $dias[] = "$a-$d";
            $lunes = fn (Carbon $c) => $c->isMonday() ? $c : $c->next(Carbon::MONDAY);
            foreach (['01-06', '03-19', '06-29', '08-15', '10-12', '11-01', '11-11'] as $d) $dias[] = $lunes(Carbon::parse("$a-$d"))->toDateString();
            // Domingo de Pascua (algoritmo de Gauss/Meeus)
            $g = $a % 19; $b = intdiv($a, 100); $c = $a % 100;
            $h = (19 * $g + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
            $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
            $m = intdiv($g + 11 * $h + 22 * $l, 451);
            $x = $h + $l - 7 * $m + 114;
            $pascua = Carbon::create($a, intdiv($x, 31), $x % 31 + 1);
            foreach ([-3, -2, 43, 64, 71] as $n) $dias[] = $pascua->copy()->addDays($n)->toDateString();
            $cache[$a] = array_flip($dias);
        }
        return isset($cache[$a][$f->toDateString()]);
    }

    // ---------- Costo aproximado (lo cobra Meta directamente al negocio) ----------
    public static function costoCop(int $n, string $categoria): float
    {
        $tasa = (float) Ajuste::valor('tasa_usd_cop') ?: (float) config('whatsapp.tasa_cop');
        return $n * (config('whatsapp.precios.' . $categoria) ?? config('whatsapp.precios.MARKETING')) * $tasa;
    }

    // ---------- Conexión del número ----------
    /** Después del registro integrado de Meta: cambia el código por el acceso y conecta. */
    public static function conectarConCodigo(string $code, string $waba, ?string $numeroId, ?int $userId): RedCuenta
    {
        $r = self::pedir('get', 'oauth/access_token', null, ['client_id' => config('services.meta.app_id'), 'client_secret' => config('services.meta.app_secret'), 'code' => $code]);
        return self::conectar((string) ($r['access_token'] ?? throw new RuntimeException('Meta no entregó el acceso.')), $waba, $numeroId, $userId);
    }

    public static function conectar(string $token, string $waba, ?string $numeroId, ?int $userId): RedCuenta
    {
        // El número tiene que ser de esa cuenta de WhatsApp: se pregunta a Meta, no se le cree al navegador
        $lista = self::pedir('get', $waba . '/phone_numbers', $token, ['fields' => 'id,display_phone_number,verified_name,platform_type,is_on_biz_app'])['data'] ?? [];
        $num = $numeroId ? collect($lista)->firstWhere('id', $numeroId) : ($lista[0] ?? null);
        if (!$num) throw new RuntimeException('Ese número no está en la cuenta de WhatsApp indicada.');
        $tid = TiendaActual::id();
        if (RedCuenta::withoutGlobalScopes()->whatsapp()->where('page_id', $num['id'])->where('tienda_id', '<>', $tid)->where('estado', '<>', 'desconectada')->exists()) {
            throw new RuntimeException('Ese número ya está conectado en otro negocio de LocalPro. Desconéctelo allá primero.');
        }
        $otra = self::cuenta();
        if ($otra && $otra->page_id !== (string) $num['id']) throw new RuntimeException('Su negocio ya tiene un número conectado (' . $otra->page_nombre . '). Desconéctelo para usar otro.');

        $c = RedCuenta::firstOrNew(['page_id' => (string) $num['id']]);
        $pin = $c->exists ? ($c->whatsapp_token['pin'] ?? null) : null;
        // Si el número sigue en el celular (coexistencia) o ya está en la API, no se registra otra vez
        if (empty($num['is_on_biz_app']) && ($num['platform_type'] ?? '') !== 'CLOUD_API') {
            $pin = $pin ?: (string) random_int(100000, 999999);
            self::pedir('post', $num['id'] . '/register', $token, ['messaging_product' => 'whatsapp', 'pin' => $pin]);
        }
        self::pedir('post', $waba . '/subscribed_apps', $token);
        $c->forceFill([
            'tipo' => 'whatsapp', 'waba_id' => $waba, 'page_nombre' => mb_substr(trim(($num['verified_name'] ?? '') . ' ' . ($num['display_phone_number'] ?? '')), 0, 120) ?: 'WhatsApp',
            'page_token' => json_encode(['token' => $token, 'pin' => $pin]), 'conectado_por' => $userId, 'estado' => 'activa', 'error' => null, 'sincronizado_en' => now(),
        ])->save();
        return $c;
    }

    public static function desconectar(RedCuenta $c): void
    {
        try {
            self::pedir('delete', $c->waba_id . '/subscribed_apps', $c->whatsapp_token['token'] ?? '');
        } catch (\Throwable $e) {
            Log::info('WhatsApp desconectar: ' . Meta::sinLlaves($e->getMessage()));
        }
        WaCampana::withoutGlobalScopes()->where('cuenta_id', $c->id)->where('estado', 'enviando')->update(['estado' => 'pausada', 'error' => 'Se desconectó el número.']);
    }

    // ---------- Plantillas ----------
    /** Manda la plantilla a Meta para que la apruebe. */
    public static function crearPlantilla(WaPlantilla $p): void
    {
        $c = $p->cuenta;
        $promo = $p->categoria === 'MARKETING';
        $comp = [];
        if ($p->imagen) $comp[] = ['type' => 'HEADER', 'format' => 'IMAGE', 'example' => ['header_handle' => [self::subirEjemplo($c, Storage::disk('public')->path($p->imagen))]]];
        $cuerpo = ['type' => 'BODY', 'text' => str_replace('{nombre}', '{{1}}', $p->cuerpo)];
        if (str_contains($p->cuerpo, '{nombre}')) $cuerpo['example'] = ['body_text' => [['María']]];
        $comp[] = $cuerpo;
        if ($promo) $comp[] = ['type' => 'FOOTER', 'text' => WaPlantilla::PIE_BAJA];
        $botones = [];
        if ($p->boton_url) $botones[] = ['type' => 'URL', 'text' => $p->boton_texto ?: 'Ver más', 'url' => $p->boton_url];
        if ($promo) $botones[] = ['type' => 'QUICK_REPLY', 'text' => WaPlantilla::BOTON_BAJA];
        if ($botones) $comp[] = ['type' => 'BUTTONS', 'buttons' => $botones];
        $r = self::pedir('post', $c->waba_id . '/message_templates', $c->whatsapp_token['token'] ?? '', ['name' => $p->nombre, 'language' => $p->idioma, 'category' => $p->categoria, 'components' => $comp]);
        $p->fill(['meta_id' => (string) ($r['id'] ?? ''), 'estado' => self::estadoPlantilla($r['status'] ?? 'PENDING'), 'categoria' => $r['category'] ?? $p->categoria])->save();
    }

    // Trae de Meta el estado de las plantillas creadas aquí
    public static function actualizarPlantillas(RedCuenta $c): void
    {
        $r = self::pedir('get', $c->waba_id . '/message_templates', $c->whatsapp_token['token'] ?? '', ['fields' => 'id,name,language,status,category,rejected_reason', 'limit' => 200]);
        $mias = WaPlantilla::where('cuenta_id', $c->id)->get()->keyBy(fn ($p) => $p->nombre . '|' . $p->idioma);
        foreach ($r['data'] ?? [] as $t) {
            if (!$p = $mias->get($t['name'] . '|' . $t['language'])) continue;
            $p->update(['meta_id' => (string) $t['id'], 'estado' => self::estadoPlantilla($t['status'] ?? ''), 'categoria' => $t['category'] ?? $p->categoria, 'motivo' => self::motivo($t['rejected_reason'] ?? null)]);
        }
    }

    public static function borrarPlantilla(WaPlantilla $p): void
    {
        if (!$p->meta_id) return;
        self::pedir('delete', $p->cuenta->waba_id . '/message_templates?' . http_build_query(['name' => $p->nombre]), $p->cuenta->whatsapp_token['token'] ?? '');
    }

    private static function estadoPlantilla(string $s): string
    {
        return match (strtoupper($s)) {
            'APPROVED', 'REINSTATED' => 'APPROVED',
            'REJECTED' => 'REJECTED',
            'PAUSED', 'FLAGGED' => 'PAUSED',
            'DISABLED', 'DELETED', 'PENDING_DELETION', 'LIMIT_EXCEEDED', 'ARCHIVED' => 'DISABLED',
            default => 'PENDING',
        };
    }

    private static function motivo(?string $m): ?string
    {
        return match (strtoupper((string) $m)) {
            '', 'NONE' => null,
            'ABUSIVE_CONTENT' => 'Meta la consideró contenido abusivo.',
            'INVALID_FORMAT' => 'El formato no es válido.',
            'PROMOTIONAL' => 'Es una promoción y se pidió como aviso.',
            'TAG_CONTENT_MISMATCH' => 'El texto no corresponde al tipo elegido.',
            'SCAM' => 'Meta la consideró sospechosa de estafa.',
            default => mb_substr($m, 0, 300),
        };
    }

    // Meta pide una foto de ejemplo para revisar las plantillas con imagen
    private static function subirEjemplo(RedCuenta $c, string $ruta): string
    {
        $token = $c->whatsapp_token['token'] ?? '';
        $s = self::pedir('post', config('services.meta.app_id') . '/uploads?' . http_build_query(['file_length' => filesize($ruta), 'file_type' => 'image/jpeg', 'file_name' => 'imagen.jpg']), $token);
        $r = Http::timeout(60)->withHeaders(['Authorization' => 'OAuth ' . $token, 'file_offset' => '0'])->withBody(file_get_contents($ruta), 'application/octet-stream')->post(self::api((string) ($s['id'] ?? '')));
        return (string) (self::respuesta($r)['h'] ?? throw new RuntimeException('Meta no recibió la foto.'));
    }

    private static function cargaPlantilla(WaPlantilla $p, string $tel, ?string $nombre): array
    {
        $comp = [];
        if ($p->imagen) $comp[] = ['type' => 'header', 'parameters' => [['type' => 'image', 'image' => ['link' => $p->imagen_url]]]];
        $veces = substr_count($p->cuerpo, '{nombre}');
        if ($veces) $comp[] = ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => WaPlantilla::primerNombre($nombre)]]];
        $t = ['name' => $p->nombre, 'language' => ['code' => $p->idioma]];
        if ($comp) $t['components'] = $comp;
        return ['messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $tel, 'type' => 'template', 'template' => $t];
    }

    // Un solo mensaje de prueba al número que diga el negocio
    public static function probar(WaPlantilla $p, string $tel, ?string $nombre): string
    {
        $r = self::pedir('post', $p->cuenta->page_id . '/messages', $p->cuenta->whatsapp_token['token'] ?? '', self::cargaPlantilla($p, $tel, $nombre));
        return (string) ($r['messages'][0]['id'] ?? '');
    }

    // ---------- Campañas ----------
    /**
     * Envía lo que falta de una campaña hasta la hora límite. Cada persona se aparta (procesando) ANTES de llamar a Meta:
     * si el servidor se cae a mitad de camino, a nadie le llega dos veces.
     */
    public static function enviarCampana(WaCampana $k, float $hasta): int
    {
        TiendaActual::set($k->tienda_id);
        $n = 0;
        // Quedaron a medias en una corrida anterior: no se sabe si salieron, así que no se repiten
        $k->envios()->where('estado', 'procesando')->where('updated_at', '<', now()->subMinutes(10))
            ->update(['estado' => 'fallido', 'error' => 'Sin confirmación de Meta; no se repite para no enviarle dos veces.']);
        $p = $k->plantilla;
        $c = $k->cuenta;
        if (!$c || $c->estado !== 'activa') return self::pausar($k, 'El número de WhatsApp no está conectado.');
        if (!$p || $p->estado !== 'APPROVED') return self::pausar($k, 'La plantilla ya no está aprobada por Meta.');
        $token = $c->whatsapp_token['token'] ?? '';

        while (microtime(true) < $hasta) {
            if (WaCampana::whereKey($k->id)->value('estado') !== 'enviando') return $n; // la pausaron o cancelaron
            if (!self::enHorario()) return $n;
            $ini = microtime(true);
            $lote = $k->envios()->where('estado', 'pendiente')->orderBy('id')->limit((int) config('whatsapp.por_tanda'))->get();
            if ($lote->isEmpty()) {
                if (!$k->envios()->where('estado', 'procesando')->exists()) $k->update(['estado' => 'terminada', 'terminada_en' => now(), 'error' => null]);
                return $n;
            }
            // Se revisa otra vez justo antes de enviar: bajas nuevas y máximo una campaña por persona al día
            $tels = $lote->pluck('telefono');
            $autorizados = WaAutorizacion::whereIn('telefono', $tels)->where('acepta', true)->pluck('telefono')->flip();
            $hoy = WaEnvio::whereIn('telefono', $tels)->where('campana_id', '<>', $k->id)->where('enviado_en', '>=', today())
                ->whereIn('estado', ['enviado', 'entregado', 'leido'])->pluck('telefono')->flip();
            $van = collect();
            foreach ($lote as $e) {
                if (!$autorizados->has($e->telefono)) $e->update(['estado' => 'omitido', 'error' => 'Ya no autoriza recibir mensajes.']);
                elseif ($hoy->has($e->telefono)) $e->update(['estado' => 'omitido', 'error' => 'Ya recibió otra campaña hoy.']);
                elseif (WaEnvio::whereKey($e->id)->where('estado', 'pendiente')->update(['estado' => 'procesando', 'updated_at' => now()])) {
                    $e->forceFill(['estado' => 'procesando'])->syncOriginal(); // si toca devolverla a la fila, que el cambio sí se guarde
                    $van->push($e);
                }
            }
            if ($van->isEmpty()) continue;

            $rs = Http::pool(fn (Pool $pool) => $van->map(fn ($e) => $pool->as((string) $e->id)->timeout(30)->acceptJson()->asJson()->withToken($token)
                ->post(self::api($c->page_id . '/messages'), self::cargaPlantilla($p, $e->telefono, $e->nombre)))->all());

            $frenar = null;
            $limite = false;
            foreach ($van as $e) {
                $r = $rs[(string) $e->id] ?? null;
                if (!$r instanceof Response) {
                    $e->update(['estado' => 'fallido', 'error' => 'Meta no respondió; no se repite para no enviarle dos veces.']);
                    continue;
                }
                $wamid = $r->json('messages.0.id');
                if ($r->successful() && $wamid) {
                    // El aviso de "entregado" puede llegar antes de guardar esto: quedó anotado en caché
                    $ya = Cache::pull('wa_st:' . $wamid);
                    $e->update(['estado' => $ya['estado'] ?? 'enviado', 'error' => $ya['error'] ?? null, 'wamid' => $wamid, 'enviado_en' => now()]);
                    $n++;
                    continue;
                }
                $cod = (int) $r->json('error.code');
                if (isset(self::DE_CUENTA[$cod]) && $r->failed()) {
                    $frenar = self::DE_CUENTA[$cod];
                    $e->update(['estado' => 'pendiente']);
                } elseif (in_array($cod, self::DE_LIMITE, true) || $r->status() === 429) {
                    $limite = true;
                    $e->update(['estado' => 'pendiente']);
                } else {
                    $e->update(['estado' => 'fallido', 'error' => self::errorPersona($cod, (string) $r->json('error.message'))]);
                    if ($cod === 131050) WaAutorizacion::darDeBaja($e->telefono, 'Lo pidió en WhatsApp', $e->nombre);
                }
            }
            if ($frenar) return self::pausar($k, $frenar, $n);
            if ($limite) {
                $k->update(['error' => 'Meta pidió ir más despacio o se llegó al tope del día. Sigue solo más tarde.']);
                Cache::put('wa_espera:' . $k->id, true, now()->addMinutes(10));
                return $n;
            }
            $falta = (float) config('whatsapp.segundos_tanda') - (microtime(true) - $ini);
            if ($falta > 0) usleep((int) ($falta * 1e6));
        }
        return $n;
    }

    private static function pausar(WaCampana $k, string $por, int $n = 0): int
    {
        $k->update(['estado' => 'pausada', 'error' => $por]);
        return $n;
    }

    private static function errorPersona(int $cod, string $msg): string
    {
        return self::DE_PERSONA[$cod] ?? mb_substr('Meta: ' . Meta::sinLlaves($msg ?: 'error ' . $cod), 0, 290);
    }

    // ---------- Bandeja ----------
    /** Responde un chat (texto o foto) dentro de las 24 horas. */
    public static function responder(RedConversacion $cv, ?string $texto, ?string $imagenUrl = null): string
    {
        $c = $cv->cuenta;
        $d = ['messaging_product' => 'whatsapp', 'recipient_type' => 'individual'];
        // Quien oculta su número con nombre de usuario llega con un código de Meta (CO.123…) en vez del celular
        $d[ctype_digit($cv->contacto_id) ? 'to' : 'recipient'] = $cv->contacto_id;
        $d += $imagenUrl ? ['type' => 'image', 'image' => ['link' => $imagenUrl]] : ['type' => 'text', 'text' => ['body' => $texto, 'preview_url' => true]];
        $r = self::pedir('post', $c->page_id . '/messages', $c->whatsapp_token['token'] ?? '', $d);
        return (string) ($r['messages'][0]['id'] ?? '');
    }

    private static function conversacion(RedCuenta $c, ?string $tel, ?string $userId, ?string $nombre): RedConversacion
    {
        $cv = RedConversacion::where('cuenta_id', $c->id)->where('plataforma', 'whatsapp')
            ->where(fn ($w) => $w->when($tel, fn ($x) => $x->orWhere('contacto_id', $tel))->when($userId, fn ($x) => $x->orWhere('wa_user_id', $userId)->orWhere('contacto_id', $userId)))->first();
        if (!$cv) {
            $cv = RedConversacion::firstOrCreate(['cuenta_id' => $c->id, 'plataforma' => 'whatsapp', 'contacto_id' => $tel ?: $userId],
                ['tienda_id' => $c->tienda_id, 'contacto_nombre' => $nombre, 'etiqueta' => 'nuevo']);
        }
        if ($tel && !ctype_digit($cv->contacto_id)) $cv->contacto_id = $tel;
        if ($userId) $cv->wa_user_id = $userId;
        if ($nombre && !$cv->contacto_nombre) $cv->contacto_nombre = mb_substr($nombre, 0, 120);
        if ($cv->isDirty()) $cv->save();
        return $cv;
    }

    // ---------- Webhook ----------
    public static function procesarEvento(array $ev): void
    {
        try {
            foreach ($ev['entry'] ?? [] as $en) {
                foreach ($en['changes'] ?? [] as $ch) {
                    try {
                        self::cambio((string) ($en['id'] ?? ''), (string) ($ch['field'] ?? ''), $ch['value'] ?? []);
                    } catch (\Throwable $e) {
                        report($e); // un aviso malo no daña los demás
                    }
                }
            }
        } finally {
            TiendaActual::set(null);
        }
    }

    private static function cambio(string $waba, string $campo, array $v): void
    {
        $cuentas = RedCuenta::withoutGlobalScopes()->whatsapp()->where('waba_id', $waba)->where('estado', '<>', 'desconectada')->get();
        if ($cuentas->isEmpty()) return;

        if ($campo === 'message_template_status_update' || $campo === 'template_category_update') {
            $p = WaPlantilla::withoutGlobalScopes()->whereIn('cuenta_id', $cuentas->pluck('id'))->where('meta_id', (string) ($v['message_template_id'] ?? '-'))->first();
            if (!$p) return;
            if ($campo === 'template_category_update') $p->update(['categoria' => $v['new_category'] ?? $p->categoria]);
            else $p->update(['estado' => self::estadoPlantilla((string) ($v['event'] ?? '')), 'motivo' => self::motivo($v['reason'] ?? null)]);
            return;
        }
        if ($campo === 'account_update') {
            if (in_array($v['event'] ?? '', ['PARTNER_REMOVED', 'PARTNER_APP_UNINSTALLED', 'DISABLED_UPDATE', 'ACCOUNT_DELETED'], true)) {
                foreach ($cuentas as $c) $c->update(['estado' => 'error', 'error' => 'WhatsApp quitó la conexión de este número.']);
            }
            return;
        }

        $c = $cuentas->firstWhere('page_id', (string) ($v['metadata']['phone_number_id'] ?? ''));
        if (!$c) return;
        TiendaActual::set($c->tienda_id);

        if ($campo === 'messages') {
            foreach ($v['statuses'] ?? [] as $s) self::estadoMensaje($s);
            foreach ($v['messages'] ?? [] as $i => $m) self::mensajeEntrante($c, $m, $v['contacts'][$i] ?? $v['contacts'][0] ?? []);
        } elseif ($campo === 'smb_message_echoes') {
            // Lo que el negocio contestó desde el celular también queda en el chat
            foreach ($v['message_echoes'] ?? [] as $m) {
                $tel = preg_replace('/\D/', '', (string) ($m['to'] ?? '')) ?: null;
                $uid = $m['to_user_id'] ?? null;
                if (!$tel && !$uid) continue;
                [$texto, $img] = self::contenido($c, $m);
                Meta::guardarMensaje(self::conversacion($c, $tel, $uid, null), (string) $m['id'], false, $texto, $img, $img ? 'imagen' : null, self::hora($m), null, false);
            }
        } elseif ($campo === 'user_preferences') {
            // La persona tocó "dejar de recibir promociones" (o "reanudar") en su WhatsApp
            foreach ($v['user_preferences'] ?? [] as $u) {
                $tel = preg_replace('/\D/', '', (string) ($u['wa_id'] ?? ''));
                if ($tel === '' || ($u['category'] ?? '') !== 'marketing_messages') continue;
                if (($u['value'] ?? '') === 'stop') WaAutorizacion::darDeBaja($tel, 'Lo pidió en WhatsApp');
                elseif (($u['value'] ?? '') === 'resume' && WaAutorizacion::where('telefono', $tel)->exists()) WaAutorizacion::autorizar($tel, null, 'La reactivó la persona en WhatsApp', null, null, true);
            }
        }
    }

    private static function hora(array $m): Carbon
    {
        return isset($m['timestamp']) ? Carbon::createFromTimestamp((int) $m['timestamp']) : now();
    }

    private static function estadoMensaje(array $s): void
    {
        $id = (string) ($s['id'] ?? '');
        $nuevo = ['sent' => 'enviado', 'delivered' => 'entregado', 'read' => 'leido', 'failed' => 'fallido'][$s['status'] ?? ''] ?? null;
        if ($id === '' || !$nuevo) return;
        $cod = (int) ($s['errors'][0]['code'] ?? 0);
        $error = $nuevo === 'fallido' ? (self::DE_CUENTA[$cod] ?? self::errorPersona($cod, (string) ($s['errors'][0]['title'] ?? ''))) : null;
        $e = WaEnvio::where('wamid', $id)->first();
        if (!$e) {
            $antes = Cache::get('wa_st:' . $id);
            if (!$antes || (WaEnvio::ORDEN[$nuevo] ?? 9) > (WaEnvio::ORDEN[$antes['estado']] ?? 9)) Cache::put('wa_st:' . $id, ['estado' => $nuevo, 'error' => $error], now()->addMinutes(10));
            return;
        }
        if ($nuevo === 'fallido') {
            $e->update(['estado' => 'fallido', 'error' => $error]);
            if ($cod === 131050) WaAutorizacion::darDeBaja($e->telefono, 'Lo pidió en WhatsApp', $e->nombre);
            if (isset(self::DE_CUENTA[$cod])) WaCampana::whereKey($e->campana_id)->where('estado', 'enviando')->update(['estado' => 'pausada', 'error' => $error]);
        } elseif ($e->estado !== 'fallido' && WaEnvio::ORDEN[$nuevo] > (WaEnvio::ORDEN[$e->estado] ?? 9)) {
            $e->update(['estado' => $nuevo]);
        }
    }

    private static function mensajeEntrante(RedCuenta $c, array $m, array $contacto): void
    {
        if (in_array($m['type'] ?? '', ['reaction', 'system'], true)) return;
        // Meta puede repetir el aviso: si ya está guardado no se vuelve a contestar
        if (RedMensaje::where('mid', (string) $m['id'])->whereHas('conversacion', fn ($q) => $q->where('cuenta_id', $c->id))->exists()) return;
        $tel = preg_replace('/\D/', '', (string) ($m['from'] ?? $contacto['wa_id'] ?? '')) ?: null;
        $uid = $m['from_user_id'] ?? $contacto['user_id'] ?? null;

        // ¿Contesta una campaña? Por el mensaje citado o por el último envío a ese número (7 días)
        $envio = !empty($m['context']['id']) ? WaEnvio::where('wamid', $m['context']['id'])->first() : null;
        if (!$envio && $tel) $envio = WaEnvio::where('telefono', $tel)->where('enviado_en', '>=', now()->subDays(7))->latest('enviado_en')->first();
        $tel = $tel ?: $envio?->telefono;
        if (!$tel && !$uid) return;

        $cv = self::conversacion($c, $tel, $uid, $contacto['profile']['name'] ?? null);
        if ($envio && !$envio->respondio_en) {
            $envio->update(['respondio_en' => now()]);
            // Así en el chat se ve a qué mensaje está contestando
            if ($p = $envio->campana?->plantilla) Meta::guardarMensaje($cv, (string) $envio->wamid, false, $p->textoPara($envio->nombre), $p->imagen_url, $p->imagen ? 'imagen' : null, $envio->enviado_en, null, false);
        }
        [$texto, $img] = self::contenido($c, $m);
        Meta::guardarMensaje($cv, (string) $m['id'], true, $texto, $img, $img ? 'imagen' : null, self::hora($m));

        if ($tel && self::pideBaja($texto) && WaAutorizacion::darDeBaja($tel, 'Escribió al negocio', $cv->contacto_nombre)) {
            $ok = 'Listo, no le enviaremos más promociones por WhatsApp. Si nos necesita, escríbanos cuando quiera.';
            try {
                Meta::guardarMensaje($cv, self::responder($cv, $ok), false, $ok, null, null, now(), null, false);
            } catch (\Throwable $e) {
                Log::info('WhatsApp baja: ' . Meta::sinLlaves($e->getMessage())); // la baja ya quedó guardada
            }
        }
    }

    // Solo si el mensaje completo es la palabra (para no confundir "¿el precio baja?")
    public static function pideBaja(?string $t): bool
    {
        $t = trim(preg_replace('/[^a-z ]+/', ' ', Str::ascii(mb_strtolower((string) $t))));
        $t = preg_replace('/\s+/', ' ', $t);
        return in_array($t, ['baja', 'dar de baja', 'darme de baja', 'stop', 'salir', 'no recibir mas', 'no mas', 'no mas mensajes', 'no quiero recibir mas mensajes', 'no enviar mas', 'no me escriban mas', 'cancelar suscripcion'], true);
    }

    /** [texto, dirección de la foto] de un mensaje de WhatsApp */
    private static function contenido(RedCuenta $c, array $m): array
    {
        $tipo = $m['type'] ?? '';
        if ($tipo === 'text') return [$m['text']['body'] ?? '', null];
        if ($tipo === 'button') return [$m['button']['text'] ?? '', null];
        if ($tipo === 'interactive') return [$m['interactive']['button_reply']['title'] ?? $m['interactive']['list_reply']['title'] ?? '[Respuesta]', null];
        if ($tipo === 'location') return ['📍 https://maps.google.com/?q=' . ($m['location']['latitude'] ?? '') . ',' . ($m['location']['longitude'] ?? ''), null];
        if ($tipo === 'image') {
            $url = null;
            try { $url = self::bajarImagen($c, (string) ($m['image']['id'] ?? '')); } catch (\Throwable $e) { Log::info('WhatsApp foto: ' . Meta::sinLlaves($e->getMessage())); }
            return [$m['image']['caption'] ?? ($url ? null : '[Foto: véala en el celular]'), $url];
        }
        $n = ['audio' => 'Nota de voz', 'video' => 'Video', 'document' => 'Documento', 'sticker' => 'Sticker', 'contacts' => 'Contacto', 'order' => 'Pedido del catálogo'][$tipo] ?? 'Mensaje';
        return ['[' . $n . ': véalo en el celular]' . (isset($m[$tipo]['caption']) ? ' ' . $m[$tipo]['caption'] : ''), null];
    }

    private static function bajarImagen(RedCuenta $c, string $id): ?string
    {
        $token = $c->whatsapp_token['token'] ?? '';
        $info = self::pedir('get', $id, $token, ['phone_number_id' => $c->page_id]);
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime_type'] ?? ''] ?? null;
        $host = (string) parse_url((string) ($info['url'] ?? ''), PHP_URL_HOST);
        if (!$ext || (int) ($info['file_size'] ?? 0) > 6 * 1048576 || !preg_match('/(^|\.)(facebook\.com|fbsbx\.com|fbcdn\.net|whatsapp\.net)$/', $host)) return null;
        $r = Http::timeout(15)->withToken($token)->get($info['url']);
        if (!$r->successful()) return null;
        $ruta = 'redes/' . $c->tienda_id . '/wa-' . now()->format('Ymd') . '-' . Str::random(24) . '.' . $ext;
        Storage::disk('public')->put($ruta, $r->body());
        return url(Storage::url($ruta));
    }

    // ---------- HTTP ----------
    private static function api(string $ruta): string
    {
        return 'https://graph.facebook.com/' . Meta::v() . '/' . ltrim($ruta, '/');
    }

    private static function pedir(string $metodo, string $ruta, ?string $token, array $d = []): array
    {
        $h = Http::timeout(30)->acceptJson();
        if ($token) $h = $h->withToken($token);
        try {
            $r = $metodo === 'get' ? $h->get(self::api($ruta), $d) : $h->asJson()->{$metodo}(self::api($ruta), $d);
        } catch (ConnectionException $e) {
            throw new RuntimeException('No hubo conexión con Meta. Intente de nuevo.');
        }
        return self::respuesta($r);
    }

    private static function respuesta(Response $r): array
    {
        $j = $r->json() ?: [];
        if ($r->failed() || isset($j['error'])) {
            $e = $j['error'] ?? [];
            $cod = (int) ($e['code'] ?? -1);
            $msg = self::DE_CUENTA[$cod] ?? self::DE_PERSONA[$cod] ?? $e['error_user_msg'] ?? $e['message'] ?? 'error ' . $r->status();
            throw new RuntimeException(Meta::sinLlaves($msg));
        }
        return $j;
    }
}
