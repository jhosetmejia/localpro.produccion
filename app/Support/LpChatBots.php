<?php

namespace App\Support;

use App\Models\LpchatUsuario as U;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * 2026-11-29 (Jhoset): asistentes (bots) de otros sistemas dentro de LP Chat.
 * Hoy: "moviservice" = asistente de Moviservice · Garantía Total que vive en ECO (carismatrade.com).
 *
 * - Cada bot es una cuenta de LP Chat (origen "bot:<clave>", @<clave>): se le escribe en localproo.com/chat/<clave>.
 * - Cuando alguien le escribe, LP Chat le pasa el mensaje a su sistema (POST firmado con HMAC) y publica las respuestas como el bot.
 * - El sistema del bot también puede escribir solo (respuesta de un asesor, avisos): POST /chat/api/bot/<clave>/enviar (firmado).
 * - El secreto: LPCHAT_BOT_<CLAVE>_SECRETO en el .env; si no está, se crea uno solo y se guarda en storage (no en el repo, que es público).
 *   El súper admin lo ve en /chat/bots/admin para pegarlo en el otro sistema (en ECO: Secret de GitHub CHATBOT_LPCHAT_SECRETO).
 */
class LpChatBots
{
    public static function config(string $clave): ?array
    {
        $c = config('lpchat.bots.'.$clave);

        return is_array($c) ? $c : null;
    }

    public static function secreto(string $clave): string
    {
        $env = trim((string) (self::config($clave)['secreto'] ?? ''));
        if ($env !== '') {
            return $env;
        }
        $ruta = 'lpchat-bots/'.$clave.'.key';
        $disco = Storage::disk('local');
        if (! $disco->exists($ruta)) {
            $disco->put($ruta, bin2hex(random_bytes(32)));
        }

        return trim((string) $disco->get($ruta));
    }

    /** La cuenta de LP Chat del bot (se crea la primera vez). */
    public static function cuenta(string $clave): ?U
    {
        $cfg = self::config($clave);
        if (! $cfg) {
            return null;
        }
        $u = U::where('origen', 'bot:'.$clave)->first();
        if (! $u) {
            $u = new U(['origen' => 'bot:'.$clave, 'conocer' => false, 'sin_limite' => true]);
            $u->usuario = U::usuarioDisponible($clave) ? $clave : U::usuarioLibre($clave);
        }
        $u->nombre = mb_substr((string) ($cfg['nombre'] ?? $clave), 0, 80);
        $u->bio = isset($cfg['bio']) ? mb_substr((string) $cfg['bio'], 0, 160) : $u->bio;
        $u->etiqueta = (string) ($cfg['etiqueta'] ?? 'Asistente');
        // 2026-12-12 (Jhoset): cuentas oficiales (LocalPro): @ fijo aunque sea palabra reservada, correo para unirla
        // con su cuenta de PFN/NES, foto propia y sin límite.
        if (! empty($cfg['usuario']) && $u->usuario !== $cfg['usuario'] && ! U::where('usuario', $cfg['usuario'])->when($u->id, fn ($q) => $q->whereKeyNot($u->id))->exists()) {
            $u->usuario = $cfg['usuario'];
        }
        if (! empty($cfg['foto']) && is_file($cfg['foto'])) {
            $destino = 'lpchat/bots/'.$clave.'.png';
            if ($u->foto !== $destino || ! Storage::disk('public')->exists($destino)) {
                Storage::disk('public')->put($destino, (string) file_get_contents($cfg['foto']));
                $u->foto = $destino;
            }
        }
        if (! $u->sin_limite) {
            $u->sin_limite = true;
        }
        $u->conocer = false;
        if ($u->isDirty()) {
            $u->save();
        }

        // 2026-12-12: si PFN/NES ya habían creado una cuenta aparte con el correo de esta (su cuenta allá), se une a esta.
        if (! empty($cfg['email']) && $u->id && $u->email !== $cfg['email']) {
            foreach (U::where('email', $cfg['email'])->whereKeyNot($u->id)->get() as $otra) {
                LpChat::fusionar($otra, $u);
                $otra->email = null;
                $otra->conocer = false;
                $otra->save();
            }
            $u->email = $cfg['email'];
            $u->save();
        }

        return $u;
    }

    /** Clave del bot si esa cuenta es un bot. */
    public static function claveDe(?U $u): ?string
    {
        if (! $u || ! is_string($u->origen) || ! str_starts_with($u->origen, 'bot:')) {
            return null;
        }
        $clave = substr($u->origen, 4);

        return self::config($clave) ? $clave : null;
    }

    /**
     * Lo llama LpChat::enviar con cada mensaje nuevo. Si el otro del chat directo es un bot, se le pasa el mensaje
     * después de responderle al navegador (así el que escribe no espera) y se publican sus respuestas.
     */
    public static function alEnviar(object $chat, U $de, int $mensajeId, ?string $texto, ?string $adjunto, ?string $tipo): void
    {
        if (($chat->tipo ?? null) !== 'directo' || self::claveDe($de)) {
            return;
        }
        $otro = LpChat::otro((int) $chat->id, (int) $de->id);
        $clave = self::claveDe($otro);
        if (! $clave) {
            return;
        }
        // 2026-12-12 (Jhoset): la cuenta de LocalPro la atiende la IA de LocalPro aquí mismo (ciclo de venta).
        if (! empty(self::config($clave)['interno'])) {
            LpChatVendedora::alRecibir((int) $chat->id, $de, $otro);

            return;
        }
        // Mientras ECO piensa, en el chat sale "escribiendo…".
        Cache::put('lpchat_esc_'.$chat->id.'_'.$otro->id, strtok($otro->nombre, ' '), now()->addSeconds(20));
        app()->terminating(function () use ($chat, $de, $otro, $clave, $mensajeId, $texto, $adjunto, $tipo) {
            try {
                self::pasar($chat, $de, $otro, $clave, $mensajeId, $texto, $adjunto, $tipo);
            } catch (\Throwable $e) {
                report($e);
            } finally {
                Cache::forget('lpchat_esc_'.$chat->id.'_'.$otro->id);
            }
        });
    }

    private static function pasar(object $chat, U $de, U $bot, string $clave, int $mensajeId, ?string $texto, ?string $adjunto, ?string $tipo): void
    {
        $cfg = self::config($clave);
        $url = (string) ($cfg['url'] ?? '');
        $secreto = self::secreto($clave);
        if ($url === '' || $secreto === '') {
            return;
        }
        $texto = trim((string) $texto);
        $disco = Storage::disk('local');
        $foto = ($adjunto && $tipo === 'foto' && $disco->exists($adjunto)) ? $disco->path($adjunto) : null;
        if ($texto === '' && ! $foto) {
            // Audios, videos y stickers: el asistente todavía no los entiende.
            $texto = $tipo === 'audio' ? '(mandó una nota de voz)' : ($tipo === 'video' ? '(mandó un video)' : '(mandó un sticker)');
        }
        $ts = (string) time();
        $chatId = (string) $chat->id;
        $mid = (string) $mensajeId;
        $base = $ts.'|'.$chatId.'|'.$mid.'|'.$texto.'|'.($foto ? hash_file('sha256', $foto) : '');
        $datos = [
            'chat_id' => $chatId, 'mensaje_id' => $mid, 'texto' => $texto, 'ts' => $ts,
            'firma' => hash_hmac('sha256', $base, $secreto),
            'nombre' => $de->nombre, 'celular' => $de->celular, 'correo' => $de->email,
        ];
        $peticion = Http::timeout(40)->acceptJson();
        if ($foto) {
            $peticion = $peticion->attach('foto', fopen($foto, 'r'), basename($foto));
        } else {
            $peticion = $peticion->asForm();
        }
        try {
            $res = $peticion->post($url, array_filter($datos, fn ($v) => $v !== null));
        } catch (\Throwable $e) {
            report($e);
            $res = null;
        }
        $respuestas = $res && $res->successful() ? (array) ($res->json('respuestas') ?? []) : null;
        if ($respuestas === null) {
            \Illuminate\Support\Facades\Log::warning('LP Chat bot '.$clave.': '.($res ? $res->status().' '.mb_substr($res->body(), 0, 300) : 'sin respuesta'));
            $respuestas = ['En este momento no te puedo responder. Intenta de nuevo en unos minutos 🙏'];
        }
        $chatFila = DB::table('lpchat_chats')->where('id', $chat->id)->first();
        foreach (array_slice($respuestas, 0, 8) as $r) {
            $r = trim((string) $r);
            if ($r !== '' && $chatFila) {
                LpChat::enviar($chatFila, $bot, $r);
            }
        }
    }

    /** ECO → LP Chat: el bot escribe solo en un chat donde está. Devuelve el id del mensaje o null. */
    public static function escribir(string $clave, int $chatId, string $texto): ?int
    {
        $bot = self::cuenta($clave);
        $chat = DB::table('lpchat_chats')->where('id', $chatId)->first();
        if (! $bot || ! $chat || $chat->tipo !== 'directo' || ! LpChat::miembro($chatId, $bot->id)) {
            return null;
        }

        return LpChat::enviar($chat, $bot, mb_substr($texto, 0, 4000));
    }
}
