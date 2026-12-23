<?php

namespace App\Support;

use App\Models\LpchatUsuario as U;
use App\Models\Prospecto;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * 2026-12-12 (Jhoset): cuenta oficial de LocalPro en LP Chat (@localpro, bot "localpro" con 'interno' => true).
 * - Campaña: a toda la gente de PFN y NES en LP Chat le llega UNA vez el mensaje "somos patrocinadores / aliados…"
 *   (lpchat:campana-localpro, en tandas). En PFN y NES se ve en su chat porque LocalPro tiene cuenta allá
 *   (chat@localproo.com, unida a esta cuenta de LP Chat por el correo).
 * - Quien le responde (aquí, en PFN o en NES) lo atiende la IA de LocalPro (la misma base de Mía de LocalPro) y hace
 *   todo el ciclo de venta: entiende el negocio, muestra lo que le sirve, lleva a crear la cuenta gratis y resuelve dudas.
 *   Cada persona que responde queda como Prospecto (Admin → Prospectos, fuente "LP Chat") y los datos que da se guardan.
 */
class LpChatVendedora
{
    public const CLAVE = 'localpro';

    public static function bot(): ?U
    {
        return LpChatBots::cuenta(self::CLAVE);
    }

    /** Lo llaman LpChatBots::alEnviar (escribió en LP Chat) y LpChat::importar (escribió desde PFN/NES). */
    public static function alRecibir(int $chatId, U $persona, U $bot): void
    {
        if (($adm = LpChat::cuentaAdmin()) && $adm->id === $persona->id) {
            return; // el administrador (reportes de la campaña) no es un cliente
        }
        if (self::esAsistente($persona)) {
            return; // 2026-12-12: nunca conversar con otra IA (Mía de PFN/NES): quedaban en bucle
        }
        // Freno de seguridad: máximo 20 respuestas por chat al día.
        $k = 'lpv_cuenta_'.$chatId.'_'.now('America/Bogota')->toDateString();
        if ((int) Cache::get($k, 0) >= 20) {
            return;
        }
        Cache::put($k, (int) Cache::get($k, 0) + 1, now()->addDays(2));
        Cache::put('lpchat_esc_'.$chatId.'_'.$bot->id, 'LocalPro', now()->addSeconds(25));
        app()->terminating(function () use ($chatId, $persona, $bot) {
            try {
                self::responder($chatId, $persona, $bot);
            } catch (\Throwable $e) {
                report($e);
            } finally {
                Cache::forget('lpchat_esc_'.$chatId.'_'.$bot->id);
            }
        });
    }

    /** 2026-12-21 (Jhoset): negocio de LocalPro al que pertenece esta persona. Si ya es cliente, se le atiende (no se le vende). */
    public static function negocioDe(U $p): ?\App\Models\Tienda
    {
        $tid = $p->tienda_id ?: ($p->user_id ? DB::table('users')->where('id', $p->user_id)->value('tienda_id') : null);

        return $tid ? \App\Models\Tienda::find($tid) : null;
    }

    /** 2026-12-22: asesor (o aspirante a asesor) de la red de LocalPro: Mía lo acompaña, no le vende. */
    public static function asesorDe(U $p): ?\App\Models\Asesor
    {
        return $p->user_id ? \App\Models\Asesor::where('user_id', $p->user_id)->where('estado', '<>', 'rechazado')->first() : null;
    }

    /** Cuentas de asistentes (Mía de PFN/NES, bots, equipo): con ellas no se conversa ni se les manda la campaña. */
    public static function esAsistente(U $u): bool
    {
        if (is_string($u->origen) && str_starts_with($u->origen, 'bot:')) {
            return true;
        }
        if (preg_match('/asistente/iu', (string) $u->etiqueta) || preg_match('/^m[ií]a\s*[·\-|]/iu', trim((string) $u->nombre))) {
            return true;
        }

        return DB::table('lpchat_vinculos')->where('usuario_id', $u->id)->whereIn('origen_id', ['mia', 'equipo'])->exists();
    }

    public static function responder(int $chatId, U $persona, U $bot): void
    {
        $lock = Cache::lock('lpv_resp_'.$chatId, 60);
        if (! $lock->get()) {
            return; // ya está respondiendo esta conversación
        }
        try {
            $filas = DB::table('lpchat_mensajes')->where('chat_id', $chatId)->whereNull('tipo')->orderByDesc('id')->limit(16)->get(['id', 'usuario_id', 'texto', 'adjunto_tipo'])->reverse()->values();
            $ultima = $filas->last();
            if (! $ultima || (int) $ultima->usuario_id === (int) $bot->id) {
                return; // lo último ya lo respondió
            }
            $cliente = self::negocioDe($persona);
            if (! $cliente && ! self::asesorDe($persona)) {
                self::prospecto($persona, null);
            }
            $hist = [];
            foreach ($filas as $f) {
                $t = trim((string) LpChat::leer($f->texto));
                if ($t === '' && $f->adjunto_tipo) {
                    $t = '('.$f->adjunto_tipo.')';
                }
                if ($t === '') {
                    continue;
                }
                $hist[] = ['role' => (int) $f->usuario_id === (int) $bot->id ? 'assistant' : 'user', 'content' => mb_substr($t, 0, 1500)];
            }
            $txt = self::ia($hist, $persona);
            if ($txt === null) {
                $txt = '¡Gracias por escribirnos! 🙌 En un momento alguien del equipo de LocalPro te responde por aquí. Mientras tanto puedes crear tu cuenta gratis (1 mes de prueba): '.route('registro', ['desde' => 'lpchat']);
            }
            // [PROSPECTO: ...] -> se guarda y se quita del mensaje.
            if (preg_match('/\[PROSPECTO:([^\]]*)\]/u', $txt, $m)) {
                self::prospecto($persona, $m[1]);
                $txt = trim(str_replace($m[0], '', $txt));
            }
            // Cliente con una falla, idea o algo que Mía no sabe: le llega al administrador para que lo resuelva.
            if ($cliente && preg_match('/\[(REPORTE:(?:falla|idea)\]\s*[^\n]*|SIN_DATO\])/u', $txt, $r)) {
                self::avisarCliente($persona, $cliente, (string) LpChat::leer($ultima->texto), $r[1]);
                $txt = str_starts_with($r[1], 'REPORTE') ? trim(str_replace($r[0], '', $txt)) : $txt;
            }
            $txt = trim(preg_replace('/\[\s*(SIN_DATO|REPORTE\s*:\s*[a-z]+)\s*\]/iu', '', $txt));
            $chat = DB::table('lpchat_chats')->where('id', $chatId)->first();
            if ($chat && $txt !== '') {
                usleep(random_int(800, 1800) * 1000); // que se vea "escribiendo…" un momento
                LpChat::enviar($chat, $bot, mb_substr($txt, 0, 3500));
            }
        } finally {
            $lock->release();
        }
    }

    private static function ia(array $hist, U $p): ?string
    {
        $key = (string) config('services.groq.key');
        $hoy = 'asistente_ia:'.now('America/Bogota')->toDateString();
        if ($key === '' || (int) Cache::get($hoy, 0) >= (int) config('services.groq.max_dia')) {
            return null;
        }
        Cache::put($hoy, (int) Cache::get($hoy, 0) + 1, now()->addDays(2));
        $de = DB::table('lpchat_vinculos')->where('usuario_id', $p->id)->pluck('origen')->unique()->all();
        $evento = in_array('pfn', $de, true) ? 'Pasto Fight Night (PFN)' : (in_array('nes', $de, true) ? 'Nariño ExpoShow (NES)' : 'LP Chat');
        $sistema = \App\Http\Controllers\AsistenteController::baseConocimiento()."\n\n".implode("\n", [
            'ESTE CHAT: respondes en LP Chat como la cuenta oficial de LocalPro (@localpro). Le escribimos a esta persona porque LocalPro es patrocinador/aliado de '.$evento.' y ella respondió.',
            'PERSONA: se llama '.(trim(strtok((string) $p->nombre, ' ')) ?: 'sin nombre').($p->ciudad ? ', de '.$p->ciudad : '').'. Viene de '.$evento.'. No sabemos si tiene negocio: averígualo.',
            'TU TRABAJO ES TODO EL CICLO DE VENTA, paso a paso y con calidez (no todo de una vez):',
            '1) Entiende qué negocio tiene (o quiere montar), cómo lo maneja hoy y qué le duele (inventario, caja, facturación DIAN, clientes, vender por internet…).',
            '2) Muéstrale lo que LocalPro hace para ESE negocio, con el link exacto, y resuelve sus dudas e inquietudes (precios solo los de los PLANES de arriba).',
            '3) Llévalo a crear su cuenta gratis (1 mes de prueba): '.route('registro', ['desde' => 'lpchat']).' y ofrécele que el equipo le ayuda a dejarlo listo.',
            '4) Pídele con naturalidad los datos que falten: nombre del negocio, tipo de negocio, ciudad, celular y correo.',
            'Cada vez que la persona te dé datos nuevos de su negocio o de contacto, pon AL FINAL, en una línea aparte, exactamente: [PROSPECTO: negocio | tipo de negocio | ciudad | celular | correo | qué necesita] (deja vacío lo que no sepas). Solo con lo que la persona dijo, nunca inventes.',
            'Si no le interesa, agradécele con amabilidad por apoyar el evento y no insistas. Si es un peleador, modelo o asistente preguntando cosas del evento, dile con amabilidad que eso lo atiende el chat del evento y vuelve a lo tuyo.',
            'Respuestas cortas (máximo 4 frases), sin markdown ni asteriscos, con uno o dos emojis y UNA pregunta al final.',
        ]);
        if ($t = self::negocioDe($p)) {
            $dijo = collect($hist)->where('role', 'user')->take(-2)->pluck('content')->implode(' ');
            $sistema = \App\Http\Controllers\AsistenteController::baseConocimiento()."\n\n".\App\Support\MiaGuia::para($dijo)."\n\n".implode("\n", [
                'ESTE CHAT: eres Mía, la asistente virtual de LocalPro, y hablas por LP Chat con un CLIENTE que YA USA LocalPro. Negocio: '.$t->nombre.'. Persona: '.(trim(strtok((string) $p->nombre, ' ')) ?: 'sin nombre').'.',
                'TU TRABAJO ES ATENDERLO, NO VENDERLE: pregúntale cómo le va con el sistema, resuélvele las dudas paso a paso y averigua qué necesita. NO ofrezcas planes, precios, pagos ni renovaciones, ni le mandes el link de registro, a menos que él lo pregunte.',
                'Si algo le falla o pide una mejora, muéstrale que te importa, pregunta lo que falte para entenderlo y usa la marca [REPORTE:falla] o [REPORTE:idea] como dice la guía: así le llega al equipo.',
                'Respuestas cortas (máximo 4 frases), sin markdown ni asteriscos, con uno o dos emojis.',
            ]);
        }
        elseif ($a = self::asesorDe($p)) {
            $sistema = \App\Http\Controllers\AsistenteController::baseConocimiento()."\n\n".implode("\n", [
                'ESTE CHAT: eres Mía, la asistente virtual de LocalPro, y hablas por LP Chat con '.(trim(strtok((string) $p->nombre, ' ')) ?: 'una persona').', que hace parte de la red de asesores. NO es un cliente: no le vendas.',
                $a->curso_aprobado_at ? \App\Http\Controllers\AsistenteController::asesorContexto($a) : \App\Http\Controllers\AsistenteController::aspiranteContexto($a),
                'Respuestas cortas (máximo 4 frases), cálidas, sin markdown ni asteriscos, con uno o dos emojis y UNA pregunta al final.',
            ]);
        }
        $msgs = array_merge([['role' => 'system', 'content' => $sistema]], $hist);
        foreach ([config('services.groq.model'), config('services.groq.model_respaldo')] as $modelo) {
            try {
                $pedir = fn (array $mensajes, float $temp, ?string $otro = null) => Http::timeout(25)->withToken($key)->acceptJson()->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model' => $otro ?: $modelo, 'messages' => $mensajes, 'temperature' => $temp, 'max_tokens' => 900, 'reasoning_effort' => 'low',
                ]);
                $r = $pedir($msgs, $t ? 0.3 : 0.5);
                $txt = trim((string) $r->json('choices.0.message.content'));
                if ($r->successful() && $txt !== '') {
                    if ($t) { // cliente que ya usa LocalPro: que no lo mande a botones que no existen
                        $txt = \App\Http\Controllers\AsistenteController::sinInventos($txt, $dijo, $msgs, $pedir, $modelo);
                    }

                    return trim(str_replace('**', '', $txt));
                }
                Log::warning('LP Chat vendedora ('.$modelo.'): http '.$r->status());
            } catch (\Throwable $e) {
                Log::warning('LP Chat vendedora ('.$modelo.'): '.$e->getMessage());
            }
        }

        return null;
    }

    /** Deja (o completa) a la persona como Prospecto. $datos = "negocio | tipo | ciudad | celular | correo | necesidad". */
    public static function prospecto(U $p, ?string $datos): void
    {
        try {
            $marca = '[lp:'.$p->id.']';
            $pr = Prospecto::where('notas', 'like', '%'.$marca.'%')->first();
            $nuevo = ! $pr;
            $d = array_map('trim', explode('|', (string) $datos)) + array_fill(0, 6, '');
            $correo = filter_var($d[4] ?: $p->email, FILTER_VALIDATE_EMAIL) ? mb_strtolower($d[4] ?: $p->email) : null;
            if (! $pr && $correo) {
                $pr = Prospecto::where('correo', $correo)->first();
            }
            $pr = $pr ?: new Prospecto(['estado' => 'respondio', 'segmento' => 'lpchat', 'fuente' => 'LP Chat · '.route('lpchat.index')]);
            $pr->empresa = mb_substr($d[0] !== '' ? $d[0] : ($pr->empresa ?: (string) $p->nombre ?: 'Persona de LP Chat'), 0, 150);
            $pr->nombre = $pr->nombre ?: mb_substr((string) $p->nombre, 0, 120);
            $pr->ciudad = mb_substr($d[2] !== '' ? $d[2] : ($pr->ciudad ?: (string) $p->ciudad), 0, 80) ?: null;
            $tel = $d[3] !== '' ? $d[3] : ($pr->telefono ?: (string) $p->celular);
            $pr->telefono = $tel !== '' ? mb_substr($tel, 0, 40) : null;
            if ($correo && (! $pr->correo || $pr->correo === $correo) && ! Prospecto::where('correo', $correo)->where('id', '!=', (int) $pr->id)->exists()) {
                $pr->correo = $correo;
            }
            if (! in_array($pr->estado, ['registrado'], true)) {
                $pr->estado = 'respondio'; // nunca le cae la secuencia de correos
            }
            $info = trim(($d[1] !== '' ? 'Tipo: '.$d[1].'. ' : '').($d[5] !== '' ? 'Necesita: '.$d[5].'.' : ''));
            $notas = trim(str_replace($marca, '', (string) $pr->notas));
            $pr->notas = mb_substr($marca.' '.($info !== '' ? $info : $notas), 0, 500);
            $pr->save();
            if ($datos !== null && trim(str_replace('|', '', $datos)) !== '') {
                self::avisarAdmin($p, $pr);
            } elseif ($nuevo) {
                Log::info('LP Chat vendedora: nuevo prospecto '.$pr->id.' ('.$p->nombre.')');
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private static function avisarCliente(U $p, \App\Models\Tienda $t, string $dijo, string $marca): void
    {
        $w = \App\Models\User::where('es_superadmin', true)->orderBy('id')->first();
        if (! $w?->email || ! Cache::add('lpv_cliente_'.$p->id.'_'.md5($marca.$dijo), 1, now()->addDay())) {
            return;
        }
        try {
            Mail::raw("Un cliente le escribió a Mía por LP Chat y necesita al equipo:\n\nNegocio: ".$t->nombre."\nPersona: ".$p->nombre."\nEscribió: ".mb_substr($dijo, 0, 600)."\nMía anotó: ".mb_substr(trim(str_replace([']', 'SIN_DATO', 'REPORTE:'], [': ', 'no supo responder', ''], $marca)), 0, 400)."\n\nNegocio en el panel: ".url('/admin/tiendas/'.$t->id),
                fn ($m) => $m->to($w->email)->subject('🟡 '.preg_replace('/\s+/u', ' ', (string) $t->nombre).' necesita ayuda'));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private static function avisarAdmin(U $p, Prospecto $pr): void
    {
        $w = \App\Models\User::where('es_superadmin', true)->orderBy('id')->first();
        if (! $w || ! $w->email || ! Cache::add('lpv_aviso_'.$pr->id.'_'.md5((string) $pr->notas.$pr->telefono.$pr->correo), 1, now()->addDays(3))) {
            return;
        }
        $chat = ($b = self::bot()) ? LpChat::directo($b->id, $p->id) : null;
        $txt = "Nuevo interesado en LocalPro desde LP Chat (campaña PFN/NES):\n\n"
            .'Persona: '.$p->nombre."\nNegocio: ".$pr->empresa."\nCiudad: ".($pr->ciudad ?: '—')."\nCelular: ".($pr->telefono ?: '—')."\nCorreo: ".($pr->correo ?: '—')
            ."\nNotas: ".str_replace('[lp:'.$p->id.']', '', (string) $pr->notas)
            ."\n\nConversación: ".route('lpchat.index', $chat ? ['chat' => $chat->id] : [])."\nProspectos: ".url('/admin/prospectos');
        try {
            Mail::raw($txt, fn ($m) => $m->to($w->email)->subject('🟢 Interesado en LocalPro: '.$pr->empresa));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Texto de la campaña según de dónde viene la persona. */
    public static function textoCampana(U $p, string $origen): string
    {
        $nom = trim((string) strtok((string) $p->nombre, ' '));
        $ev = $origen === 'pfn' ? 'Pasto Fight Night 🥊' : 'Nariño ExpoShow ✨';

        return '¡Hola'.($nom !== '' ? ' '.$nom : '').'! 👋 Somos LocalPro, patrocinadores de '.$ev."\n\n"
            .'Con LocalPro se hizo la plataforma con la que hoy manejamos el evento: inscripciones, entradas con QR y mucho más, sin gastar papel. 🙌'."\n\n"
            .'¿Tienes un negocio o emprendimiento? Tenemos sistemas administrativos para todo tipo de negocio: caja, inventario, facturación electrónica DIAN, tienda en línea y más, desde tu celular. 📲'."\n\n"
            .'Si necesitas software para tu negocio, escríbenos por aquí: estamos para ayudarte. 💚 Conoce más: '.url('/?desde=lpchat');
    }

    /** Envía la campaña a una tanda. Devuelve [enviados, faltan]. */
    public static function campana(int $tanda = 150): array
    {
        $bot = self::bot();
        if (! $bot) {
            return [0, 0];
        }
        // En PFN/NES se ve solo si LocalPro ya tiene cuenta allá (vínculo); mientras tanto se espera.
        $origenesBot = DB::table('lpchat_vinculos')->where('usuario_id', $bot->id)->pluck('origen')->all();
        $origenes = array_values(array_intersect(['pfn', 'nes'], $origenesBot));
        if (! $origenes) {
            self::reporte($bot, '⏳ Campaña LocalPro: esperando a que la cuenta de LocalPro quede unida a PFN/NES para empezar a enviar.', 'espera');

            return [0, -1];
        }
        $admin = LpChat::cuentaAdmin();
        $excluir = array_filter([$bot->id, $admin?->id]);
        $q = DB::table('lpchat_vinculos as v')->join('lpchat_usuarios as u', 'u.id', '=', 'v.usuario_id')
            ->whereIn('v.origen', $origenes)->whereNotIn('v.usuario_id', $excluir)
            ->where(fn ($w) => $w->whereNull('u.origen')->orWhere('u.origen', 'not like', 'bot:%'))
            ->whereNotExists(fn ($w) => $w->from('lpchat_vinculos as x')->whereColumn('x.usuario_id', 'v.usuario_id')->whereIn('x.origen_id', ['mia', 'equipo']))
            ->where(fn ($w) => $w->whereNull('u.etiqueta')->orWhere('u.etiqueta', 'not like', '%Asistente%'))
            ->whereNotExists(fn ($w) => $w->from('lpchat_campana as k')->whereColumn('k.usuario_id', 'v.usuario_id')->where('k.campana', self::CLAVE))
            ->select('v.usuario_id', DB::raw("MAX(CASE WHEN v.origen = 'pfn' THEN 'pfn' ELSE 'nes' END) as origen"))
            ->groupBy('v.usuario_id')->orderBy('v.usuario_id');
        $faltan = (clone $q)->get()->count();
        $n = 0;
        foreach ($q->limit($tanda)->get() as $f) {
            DB::table('lpchat_campana')->insertOrIgnore(['campana' => self::CLAVE, 'usuario_id' => $f->usuario_id, 'created_at' => now()]);
            $u = U::find($f->usuario_id);
            if (! $u || LpChat::bloqueado($bot->id, $u->id) || self::esAsistente($u)) {
                continue;
            }
            // Si ya hablaban, no se repite.
            $c = LpChat::directo($bot->id, $u->id);
            if ($c && DB::table('lpchat_mensajes')->where('chat_id', $c->id)->where('usuario_id', $bot->id)->exists()) {
                continue;
            }
            $cid = $c ? (int) $c->id : LpChat::abrirDirecto($bot, $u, 'contacto');
            $id = DB::table('lpchat_mensajes')->insertGetId(['chat_id' => $cid, 'usuario_id' => $bot->id, 'texto' => LpChat::cifrar(self::textoCampana($u, $f->origen)),
                'created_at' => now(), 'updated_at' => now()]);
            DB::table('lpchat_chats')->where('id', $cid)->update(['ultimo_id' => $id, 'updated_at' => now()]);
            // Al bot no se le llena la lista con los que no responden (como a los envíos masivos del equipo).
            DB::table('lpchat_miembros')->where('chat_id', $cid)->where('usuario_id', $bot->id)->update(['leido_id' => $id, 'estado' => 'oculto']);
            DB::table('lpchat_miembros')->where('chat_id', $cid)->where('usuario_id', $u->id)->whereIn('estado', ['salio', 'oculto', 'solicitud'])->update(['estado' => 'activo']);
            $n++;
        }
        // Que PFN y NES lo traigan ya (una sola vez por tanda).
        if ($n) {
            foreach ($origenes as $o) {
                $base = rtrim((string) config('lpchat.origenes.'.$o.'.volver'), '/');
                $s = (string) config('lpchat.origenes.'.$o.'.secreto');
                if ($base !== '' && $s !== '') {
                    $ts = (string) time();
                    try {
                        Http::timeout(4)->get($base.'/lpchat/ping', ['ts' => $ts, 'f' => hash_hmac('sha256', 'ping:'.$ts, $s)]);
                    } catch (\Throwable $e) {
                    }
                }
            }
        }

        $total = DB::table('lpchat_campana')->where('campana', self::CLAVE)->count();
        $resto = max(0, $faltan - $n);
        if ($n || $resto === 0) {
            self::reporte($bot, ($resto === 0 ? '✅' : '📊').' Campaña LocalPro (PFN '.(in_array('pfn', $origenes, true) ? '✓' : '…').' · NES '.(in_array('nes', $origenes, true) ? '✓' : '…').'): '
                .number_format($total, 0, ',', '.').' mensajes enviados'.($resto ? ', faltan '.number_format($resto, 0, ',', '.').' (van de a '.$tanda.' cada 5 min, 8 a. m. a 8 p. m.).' : '. ¡Listo!')
                ."\nLos que respondan los atiende la IA y quedan en Prospectos: ".url('/admin/prospectos'), $resto === 0 ? 'fin:'.$total : 'avance');
        }

        return [$n, $resto];
    }

    /** 2026-12-12 (Jhoset): avance de la campaña al LP Chat del administrador (desde @localpro), máximo uno por hora. */
    private static function reporte(U $bot, string $texto, string $tipo): void
    {
        try {
            $admin = LpChat::cuentaAdmin();
            if (! $admin || ! Cache::add('lpv_reporte_'.$tipo, 1, str_starts_with($tipo, 'fin') ? now()->addDays(30) : now()->addHour())) {
                return;
            }
            $cid = ($c = LpChat::directo($bot->id, $admin->id)) ? (int) $c->id : LpChat::abrirDirecto($bot, $admin, 'contacto');
            $id = DB::table('lpchat_mensajes')->insertGetId(['chat_id' => $cid, 'usuario_id' => $bot->id, 'texto' => LpChat::cifrar($texto),
                'tipo' => null, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('lpchat_chats')->where('id', $cid)->update(['ultimo_id' => $id, 'updated_at' => now()]);
            DB::table('lpchat_miembros')->where('chat_id', $cid)->where('usuario_id', $bot->id)->update(['leido_id' => $id]);
            DB::table('lpchat_miembros')->where('chat_id', $cid)->where('usuario_id', $admin->id)->update(['estado' => 'activo', 'seccion' => 'mis']);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
