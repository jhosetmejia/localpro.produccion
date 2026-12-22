<?php

namespace App\Console\Commands;

use App\Http\Controllers\lpchatCuentaController;
use App\Models\Ajuste;
use App\Models\Asesor;
use App\Support\CursoAsesor;
use App\Support\LpChat;
use App\Support\LpChatVendedora;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * 2026-12-22 (Jhoset): quien se inscribió como asesor y no terminó el curso recibe UN solo mensaje de Mía (LP Chat + correo),
 * a los 2 días de inscribirse, preguntándole qué dudas le quedaron. Nunca se repite (ajuste asesor_retoma:{id}).
 */
class AsesoresRetomarCurso extends Command
{
    protected $signature = 'asesores:retomar-curso';

    protected $description = 'Mía les escribe una vez a los aspirantes que no terminaron el curso de asesor';

    public function handle(): int
    {
        $n = 0;
        $lista = Asesor::with('user')->where('estado', 'capacitacion')->whereNull('curso_aprobado_at')
            ->where('created_at', '<', now()->subDays(2))->orderByDesc('id')->limit(60)->get();
        foreach ($lista as $a) {
            $u = $a->user;
            $clave = 'asesor_retoma:'.$a->id;
            if (! $u || $u->es_superadmin || Ajuste::valor($clave) !== null) {
                continue;
            }
            Ajuste::guardar($clave, now('America/Bogota')->toDateTimeString()); // antes de enviar: nunca se repite
            $nom = trim((string) strtok((string) $u->name, ' '));
            [$faltan] = CursoAsesor::faltan($a);
            $falta = $faltan === 0
                ? 'Ya viste las lecciones: solo te falta la prueba, que toma unos 10 minutos.'
                : 'Te '.($faltan === 1 ? 'falta 1 lección corta' : 'faltan '.$faltan.' lecciones cortas').' y la prueba, todo desde el celular.';
            $txt = '¡Hola'.($nom !== '' ? ', '.$nom : '').'! 👋 Soy Mía, la asistente virtual de LocalPro. Te inscribiste para ser asesor y '.($faltan <= 3 ? 'quedaste muy cerca de terminar' : 'el curso te quedó pendiente').'. '.$falta
                ."\n\nTrabajas desde casa, sin jefes y con tu horario, y ganas comisión por cada negocio que pague su plan anual (es independiente, sin sueldo fijo).\n\n¿Te quedó alguna duda o algo no te funcionó?";
            try {
                $bot = LpChatVendedora::bot();
                $lp = lpchatCuentaController::cuentaDeUsuarioWeb($u);
                if ($bot && ! LpChat::bloqueado($bot->id, $lp->id)) {
                    $cid = LpChat::abrirDirecto($bot, $lp, 'contacto');
                    LpChat::enviar(DB::table('lpchat_chats')->where('id', $cid)->first(), $bot, $txt.' Escríbeme por aquí y te ayudo. Para seguir: '.route('login'));
                }
            } catch (\Throwable $e) {
                report($e);
            }
            try {
                if (filter_var($u->email, FILTER_VALIDATE_EMAIL)) {
                    $html = '<div style="font-family:Arial,sans-serif;color:#151a17;font-size:16px;line-height:1.5;max-width:520px">'.nl2br(e($txt))
                        .'<p style="margin:22px 0"><a href="'.e(route('login')).'" style="background:#16b34a;color:#fff;padding:13px 22px;border-radius:30px;text-decoration:none;font-weight:bold">Terminar el curso</a></p>'
                        .'<p>¿Dudas? <a href="'.e(route('trabajo', ['desde' => 'correo-curso'])).'" style="color:#0f7a33;font-weight:bold">Pregúntame en el chat</a>, te respondo de una.</p>'
                        .'<p style="color:#6b7570;font-size:13px">Te escribimos porque te inscribiste como asesor en localproo.com. Es el único correo de recordatorio que te enviamos.</p></div>';
                    Mail::html($html, fn ($m) => $m->to($u->email)->subject($faltan === 0 ? 'Solo te falta la prueba para ser asesor de LocalPro' : ($faltan <= 3 ? 'Te falta poco para ser asesor de LocalPro' : 'Tu curso de asesor de LocalPro quedó pendiente')));
                }
            } catch (\Throwable $e) {
                report($e);
            }
            $n++;
        }
        $this->info($n.' aspirante(s) avisados.');

        return self::SUCCESS;
    }
}
