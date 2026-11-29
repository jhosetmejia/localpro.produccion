<?php

namespace App\Support;

use App\Models\LpchatUsuario as U;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * 2026-11-29 (Jhoset): asistentes de otros sistemas dentro de LP Chat (el primero: Moviservice · Garantía Total, de ECO).
 * Cada bot es una cuenta de LP Chat (vínculo origen "bot"). Lo que alguien le escribe se le manda firmado al sistema dueño
 * (config lpchat.bots.{clave}.url) y lo que conteste se publica como esa cuenta. El sistema dueño también puede escribirle
 * a la persona por su cuenta (asesor, avisos) con POST /chat/api/bot/{clave}/enviar firmado.
 * Sin secreto en el .env el bot queda quieto (la cuenta existe pero no contesta).
 */
class LpChatBots
{
    /** Cuenta de LP Chat del bot (la crea si no existe). */
    public static function cuenta(string $clave): ?U
    {
        $cfg = config('lpchat.bots.'.$clave);
        if (! $cfg) {
            return null;
        }
        $uid = DB::table('lpchat_vinculos')->where('origen', 'bot')->where('origen_id', $clave)->value('usuario_id');
        if ($uid && ($u = U::find($uid))) {
            return $u;
        }
        $u = U::create(['nombre' => $cfg['nombre'], 'usuario' => U::usuarioDisponible($cfg['usuario']) ? $cfg['usuario'] : null,
            'etiqueta' => $cfg['etiqueta'] ?? 'Asistente', 'bio' => $cfg['bio'] ?? null, 'conocer' => false, 'origen' => 'bot']);
        DB::table('lpchat_vinculos')->updateOrInsert(['origen' => 'bot', 'origen_id' => $clave], ['usuario_id' => $u->id, 'created_at' => now(), 'updated_at' => now()]);
        Cache::forget('lpchat_bots_ids');

        return $u;
    }

    /** [usuario_id => clave] de las cuentas que son bots. */
    public static function ids(): array
    {
        return Cache::remember('lpchat_bots_ids', now()->addMinutes(10), fn () => DB::table('lpchat_vinculos')->where('origen', 'bot')
            ->pluck('origen_id', 'usuario_id')->map(fn ($v) => (string) $v)->all());
    }

    /** Si el mensaje va para un bot (chat directo), se lo entrega cuando ya se respondió a la persona y publica lo que conteste. */
    public static function entregar(object $chat, U $de, int $mid, string $texto, ?string $adjunto, ?string $tipo): void
    {
        if ($chat->tipo !== 'directo' || ! ($bots = self::ids()) || isset($bots[$de->id])) {
            return;
        }
        $otro = LpChat::otro($chat->id, $de->id);
        $clave = $otro ? ($bots[$otro->id] ?? null) : null;
        $cfg = $clave ? config('lpchat.bots.'.$clave) : null;
        if (! $cfg || empty($cfg['url']) || empty($cfg['secreto'])) {
            return;
        }
        if ($adjunto && $tipo !== 'foto') {
            $texto = trim('('.(['audio' => 'envió una nota de voz', 'video' => 'envió un video', 'sticker' => 'envió un sticker'][$tipo] ?? 'envió un archivo').') '.$texto);
            $adjunto = null;
        }
        $botId = $otro->id;
        app()->terminating(function () use ($chat, $de, $mid, $texto, $adjunto, $cfg, $botId) {
            try {
                $ruta = $adjunto && Storage::disk('local')->exists($adjunto) ? Storage::disk('local')->path($adjunto) : null;
                $ts = (string) time();
                $firma = hash_hmac('sha256', $ts.'|'.$chat->id.'|'.$mid.'|'.$texto.'|'.($ruta ? hash_file('sha256', $ruta) : ''), $cfg['secreto']);
                $pedido = Http::timeout(40)->acceptJson();
                if ($ruta) {
                    $pedido = $pedido->attach('foto', file_get_contents($ruta), basename($ruta));
                }
                $res = $pedido->post($cfg['url'], ['chat_id' => (string) $chat->id, 'mensaje_id' => (string) $mid, 'texto' => $texto, 'ts' => $ts, 'firma' => $firma,
                    'nombre' => $de->nombre, 'celular' => $de->celular, 'correo' => $de->email]);
                if (! $res->successful()) {
                    report(new \RuntimeException('LP Chat bot '.$cfg['url'].' respondió '.$res->status().': '.mb_substr($res->body(), 0, 200)));

                    return;
                }
                $bot = U::find($botId);
                foreach (array_slice((array) $res->json('respuestas', []), 0, 8) as $r) {
                    if (is_string($r) && trim($r) !== '' && $bot) {
                        LpChat::enviar($chat, $bot, $r);
                    }
                }
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }

    /** POST /chat/api/bot/{clave}/enviar — el sistema dueño del bot le escribe a una persona (asesor, avisos de estado). */
    public static function recibirDelSistema(Request $request, string $clave): JsonResponse
    {
        $cfg = config('lpchat.bots.'.$clave);
        abort_unless($cfg && ! empty($cfg['secreto']), 404);
        $chatId = (string) $request->input('chat_id', '');
        $texto = trim((string) $request->input('texto', ''));
        $ts = (int) $request->input('ts', 0);
        $ok = hash_equals(hash_hmac('sha256', $ts.'|'.$chatId.'|'.$texto, $cfg['secreto']), (string) $request->input('firma', ''));
        abort_unless($ok && abs(time() - $ts) <= 300 && ctype_digit($chatId) && $texto !== '', 401);

        $bot = self::cuenta($clave);
        $chat = DB::table('lpchat_chats')->where('id', (int) $chatId)->where('tipo', 'directo')->first();
        abort_unless($bot && $chat && LpChat::miembro($chat->id, $bot->id), 404);
        $id = LpChat::enviar($chat, $bot, mb_substr($texto, 0, 4000));

        return response()->json(['ok' => true, 'id' => $id]);
    }
}
