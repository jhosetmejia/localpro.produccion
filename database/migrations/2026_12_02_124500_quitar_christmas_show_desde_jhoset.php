<?php

use App\Support\LpChat;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// 2026-12-02 (Jhoset): el aviso del PASTO CHRISTMAS SHOW que salió de NES desde su cuenta (12:25–12:39) se quita:
// debe salir desde Andrés Guerrero (coordinador) para que le respondan a él. Se borran solo esos mensajes y el chat
// vuelve a quedar como estaba (si quedó vacío, deja de salir en la lista).
return new class extends Migration
{
    public function up(): void
    {
        $filas = DB::table('lpchat_mensajes')->where('origen', 'like', 'nes:m%')
            ->whereBetween('created_at', ['2026-12-02 12:25:00', '2026-12-02 12:39:30'])
            ->get(['id', 'chat_id', 'texto']);
        $chats = [];
        foreach ($filas as $m) {
            $t = (string) LpChat::leer($m->texto);
            if (str_contains($t, 'MODELOS NARIÑO EXPOSHOW, TENEMOS UNA GRAN NOTICIA') && str_contains($t, 'PASTO CHRISTMAS SHOW')) {
                DB::table('lpchat_mensajes')->where('id', $m->id)->delete();
                $chats[(int) $m->chat_id] = true;
            }
        }
        foreach (array_keys($chats) as $cid) {
            $ultimo = (int) DB::table('lpchat_mensajes')->where('chat_id', $cid)->max('id');
            DB::table('lpchat_chats')->where('id', $cid)->update(['ultimo_id' => $ultimo]);
        }
        \Illuminate\Support\Facades\Log::info('Christmas Show desde Jhoset quitado de LP Chat: '.count($chats).' chats.');
    }

    public function down(): void
    {
    }
};
