<?php

namespace App\Console\Commands;

use App\Http\Controllers\lpchatCuentaController;
use App\Models\Ajuste;
use App\Models\Tienda;
use App\Support\LpChat;
use App\Support\LpChatVendedora;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * 2026-12-21 (Jhoset): mensajes de Mía a clientes puntuales por LP Chat, desde la cuenta oficial de LocalPro.
 * Se escriben en resources/publicaciones/localpro/mensajes-clientes.json (id, tienda = número del negocio, texto; sin nombres: el repositorio es público).
 * Cada id sale UNA vez (ajuste msj_cliente:{id}), solo de 8 a. m. a 8 p. m. Lo que respondan lo atiende Mía sin vender (LpChatVendedora::negocioDe).
 */
class LpchatMensajesClientes extends Command
{
    protected $signature = 'lpchat:mensajes-clientes';

    protected $description = 'Mensajes de Mía a clientes puntuales por LP Chat';

    public function handle(): int
    {
        $h = (int) now('America/Bogota')->format('G');
        if ($h < 8 || $h >= 20) {
            return self::SUCCESS;
        }
        $f = resource_path('publicaciones/localpro/mensajes-clientes.json');
        $lista = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
        foreach ((array) $lista as $m) {
            if (empty($m['id']) || empty($m['texto']) || Ajuste::valor('msj_cliente:'.$m['id']) !== null) {
                continue;
            }
            $t = Tienda::find((int) ($m['tienda'] ?? 0));
            $w = $t ? DB::table('users')->where('tienda_id', $t->id)->where('es_superadmin', false)->orderBy('id')->value('id') : null;
            $w = $w ? \App\Models\User::find($w) : null;
            $bot = LpChatVendedora::bot();
            if (! $w || ! $bot) {
                Ajuste::guardar('msj_cliente:'.$m['id'], 'sin cuenta');
                $this->error('No se encontró el dueño para '.$m['id']);

                continue;
            }
            $u = lpchatCuentaController::cuentaDeUsuarioWeb($w);
            if (LpChat::bloqueado($bot->id, $u->id)) {
                Ajuste::guardar('msj_cliente:'.$m['id'], 'bloqueado');

                continue;
            }
            Ajuste::guardar('msj_cliente:'.$m['id'], now('America/Bogota')->toDateTimeString()); // antes de enviar: nunca se repite
            $cid = LpChat::abrirDirecto($bot, $u, 'contacto');
            LpChat::enviar(DB::table('lpchat_chats')->where('id', $cid)->first(), $bot, $m['texto']);
            $this->info('Enviado '.$m['id']);
        }

        return self::SUCCESS;
    }
}
