<?php

namespace App\Console\Commands;

use App\Http\Controllers\lpchatCuentaController;
use App\Models\Ajuste;
use App\Models\Asesor;
use App\Models\User;
use App\Support\LpChat;
use App\Support\LpChatVendedora;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * 2026-12-26 (Jhoset): mensaje ÚNICO de Mía por LP Chat a los asesores activos que no tienen negocios inscritos,
 * con una meta sencilla: inscribir uno esta semana. Una sola tanda (ajuste asesor_semana_tanda) y nunca más de uno
 * por persona (asesor_semana:{id}). Lo que respondan lo atiende Mía (LpChatVendedora::asesorDe).
 */
class AsesoresNegocioSemana extends Command
{
    public const HASTA = '2026-12-28'; // si no salió para esta fecha, ya no sale
    public const MAXIMO = 60;

    protected $signature = 'asesores:negocio-semana {--ver : muestra a cuántos les llegaría, sin enviar}';

    protected $description = 'Mía les escribe una sola vez a los asesores activos sin negocios para que inscriban uno esta semana';

    public function handle(): int
    {
        $ver = (bool) $this->option('ver');
        if (! $ver && (Ajuste::valor('asesor_semana_tanda') !== null || now('America/Bogota')->toDateString() > self::HASTA)) {
            return self::SUCCESS;
        }
        // Solo en producción: el sitio de pruebas tiene copia de la gente real y sus celulares también sonarían
        if (! $ver && ! in_array(parse_url((string) config('app.url'), PHP_URL_HOST), ['localproo.com', 'www.localproo.com'], true)) {
            return self::SUCCESS;
        }
        $lista = Asesor::with('user')->withCount('tiendas')->where('activo', true)->orderBy('id')->get()
            ->filter(fn ($a) => $a->user && ! $a->user->es_superadmin && $a->codigo && ! $a->tiendas_count
                && Ajuste::valor('asesor_semana:'.$a->id) === null)
            ->take(self::MAXIMO);
        if ($ver) {
            $this->info($lista->count().' asesor(es) por avisar.');

            return self::SUCCESS;
        }
        $bot = LpChatVendedora::bot();
        if (! $bot) {
            $this->warn('No está la cuenta de LocalPro en LP Chat: no se envió nada.');

            return self::SUCCESS;
        }
        Ajuste::guardar('asesor_semana_tanda', now('America/Bogota')->toDateTimeString()); // antes de enviar: nunca se repite

        $enviados = $omitidos = $fallas = 0;
        foreach ($lista as $a) {
            Ajuste::guardar('asesor_semana:'.$a->id, now('America/Bogota')->toDateTimeString());
            try {
                $lp = lpchatCuentaController::cuentaDeUsuarioWeb($a->user);
                if (! $lp || LpChat::bloqueado($bot->id, $lp->id) || LpChatVendedora::esAsistente($lp)) {
                    $omitidos++;

                    continue;
                }
                $cid = LpChat::abrirDirecto($bot, $lp, 'contacto');
                LpChat::enviar(DB::table('lpchat_chats')->where('id', $cid)->first(), $bot, self::texto((string) $a->user->name, (string) $a->enlace));
                $enviados++;
            } catch (\Throwable $e) {
                $fallas++;
                report($e);
            }
        }
        $resultado = "Enviados: $enviados · omitidos: $omitidos · fallaron: $fallas.";
        $this->info($resultado);
        $admin = User::where('es_superadmin', true)->pluck('email')->filter(fn ($c) => filter_var($c, FILTER_VALIDATE_EMAIL))->all();
        if ($admin) {
            try {
                Mail::html('<p>Mensaje de Mía a los asesores activos sin negocios (LP Chat): inscribir uno esta semana.</p><p><b>'.e($resultado).'</b></p>',
                    fn ($m) => $m->to($admin)->subject('Mensaje a los asesores: resultado'));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return self::SUCCESS;
    }

    public static function texto(string $nombre, string $enlace): string
    {
        $nom = trim((string) strtok(trim($nombre), ' '));

        return '¡Hola'.($nom !== '' ? ', '.$nom : '').'! 👋 Soy Mía, la asistente virtual de LocalPro. Le propongo una meta sencilla: inscribir un negocio esta semana.'
            ."\n\n1. Piense en 5 negocios que conozca: la tienda del barrio, la peluquería, el restaurante."
            ."\n2. Mándeles su enlace y cuénteles que el primer mes es gratis: ".$enlace
            ."\n3. Al que le interese, ayúdele a crear la cuenta y a subir sus primeros 3 productos."
            ."\n\nEl negocio debe registrarse con su enlace para que quede a su nombre. Usted gana su comisión cuando ese negocio paga su plan anual."
            ."\n\n¿Ya tiene alguno en mente? Cuénteme qué tipo de negocio es y le ayudo con lo que le puede escribir.";
    }
}
