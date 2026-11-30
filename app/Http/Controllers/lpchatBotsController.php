<?php

namespace App\Http\Controllers;

use App\Support\LpChatBots;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** 2026-11-29 (Jhoset): asistentes de otros sistemas en LP Chat (hoy: Moviservice · Garantía Total de ECO). */
class lpchatBotsController extends Controller
{
    /** ECO → LP Chat: el bot escribe solo (respuesta de un asesor, aviso de estado). Firma: hmac(ts|chat_id|texto). */
    public function enviar(Request $request, string $bot): JsonResponse
    {
        abort_unless(LpChatBots::config($bot), 404);
        $chatId = (string) $request->input('chat_id', '');
        $texto = trim((string) $request->input('texto', ''));
        $ts = (int) $request->input('ts', 0);
        $firma = hash_hmac('sha256', $ts.'|'.$chatId.'|'.$texto, LpChatBots::secreto($bot));
        abort_unless(hash_equals($firma, (string) $request->input('firma', '')) && abs(time() - $ts) <= 300 && ctype_digit($chatId), 401, 'Firma no válida.');
        abort_if($texto === '', 422, 'Falta el texto.');

        $id = LpChatBots::escribir($bot, (int) $chatId, $texto);
        abort_unless($id, 404, 'Ese chat no es del asistente.');

        return response()->json(['ok' => true, 'id' => $id]);
    }

    /** ECO prueba la clave desde su pantalla Conexiones. Firma: hmac("probar|ts"). No escribe nada. */
    public function probar(Request $request, string $bot): JsonResponse
    {
        abort_unless(LpChatBots::config($bot), 404);
        $ts = (int) $request->input('ts', 0);
        $firma = hash_hmac('sha256', 'probar|'.$ts, LpChatBots::secreto($bot));
        if (! hash_equals($firma, (string) $request->input('firma', '')) || abs(time() - $ts) > 300) {
            return response()->json(['ok' => false, 'mensaje' => 'La clave no coincide con la de LP Chat.'], 401);
        }
        $u = LpChatBots::cuenta($bot);

        return response()->json(['ok' => true, 'bot' => $u?->nombre, 'enlace' => url('/chat/'.($u?->usuario ?? $bot))]);
    }

    /** Súper admin: estado de cada asistente, su enlace y el secreto para pegarlo en el otro sistema. */
    public function admin()
    {
        $w = Auth::guard('web')->user();
        abort_unless($w && ($w->es_superadmin ?? false), 403);
        $bots = [];
        foreach (array_keys((array) config('lpchat.bots')) as $clave) {
            $u = LpChatBots::cuenta($clave);
            $bots[] = [
                'clave' => $clave,
                'nombre' => $u?->nombre ?? $clave,
                'enlace' => url('/chat/'.($u?->usuario ?? $clave)),
                'url' => (string) config('lpchat.bots.'.$clave.'.url'),
                'secreto' => LpChatBots::secreto($clave),
                'desde_env' => trim((string) config('lpchat.bots.'.$clave.'.secreto')) !== '',
                'chats' => $u ? DB::table('lpchat_miembros')->where('usuario_id', $u->id)->count() : 0,
            ];
        }

        return view('lpchat.bots-admin', ['bots' => $bots]);
    }
}
