<?php

namespace App\Console\Commands;

use App\Models\Ajuste;
use App\Models\Asesor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * 2026-12-22 (Jhoset): correo ÚNICO a los asesores activos con un plan corto para inscribir un negocio en 7 días.
 * Nunca se repite (ajuste asesor_plan7:{id}). Deja de enviarse al terminar la meta (31 de enero de 2027).
 */
class AsesoresPrimerNegocio extends Command
{
    protected $signature = 'asesores:primer-negocio {--ver : muestra a cuántos les llegaría, sin enviar}';

    protected $description = 'Envía una sola vez a cada asesor activo el plan para inscribir un negocio en 7 días';

    public function handle(): int
    {
        if (now('America/Bogota')->toDateString() > '2027-01-31') {
            return self::SUCCESS;
        }
        $n = $fallas = 0;
        foreach (Asesor::with('user')->withCount('tiendas')->where('activo', true)->orderBy('id')->get() as $a) {
            $u = $a->user;
            $clave = 'asesor_plan7:'.$a->id;
            if (! $u || $u->es_superadmin || ! $a->codigo || ! filter_var($u->email, FILTER_VALIDATE_EMAIL) || Ajuste::valor($clave) !== null) {
                continue;
            }
            if ($this->option('ver')) {
                $n++;

                continue;
            }
            Ajuste::guardar($clave, now('America/Bogota')->toDateTimeString()); // antes de enviar: nunca se repite
            try {
                $asunto = $a->tiendas_count ? 'Su próximo negocio en 7 días' : 'Su primer negocio en 7 días';
                Mail::html(self::html($a), fn ($m) => $m->to($u->email)->subject($asunto));
                $n++;
            } catch (\Throwable $e) {
                $fallas++;
                report($e);
            }
        }
        $this->info($n.' asesor(es)'.($this->option('ver') ? ' por avisar.' : ' avisados.').($fallas ? ' Fallas: '.$fallas : ''));

        return self::SUCCESS;
    }

    public static function html(Asesor $a): string
    {
        $nom = trim((string) strtok((string) ($a->user->name ?? ''), ' '));
        $cual = $a->tiendas_count ? 'su próximo negocio' : 'su primer negocio';
        $guion = 'Hola, ¿cómo va el negocio? Le quiero mostrar LocalPro: ventas, caja e inventario desde el celular, y su propia tienda en línea. Es 1 mes gratis. Puede crear su cuenta aquí: '.$a->enlace.' ¿Le ayudo a dejarla lista?';
        $p = '<p style="margin:0 0 14px">';

        return '<div style="font-family:Arial,sans-serif;color:#151a17;font-size:16px;line-height:1.5;max-width:520px">'
            .$p.'Hola'.($nom !== '' ? ', '.e($nom) : '').':</p>'
            .$p.'Gracias por hacer parte del equipo de LocalPro. Queremos ayudarle a inscribir '.$cual.' esta semana, así que le dejamos un plan corto para hacer desde el celular.</p>'
            .$p.'<b>Días 1 y 2.</b> Haga una lista de 10 negocios que conozca: la tienda del barrio, la peluquería, el restaurante donde almuerza.</p>'
            .$p.'<b>Días 3 y 4.</b> Escríbales o visítelos. Puede copiar este mensaje:</p>'
            .'<p style="margin:0 0 14px;padding:12px 14px;background:#eefaf1;border-left:4px solid #16b34a">'.e($guion).'</p>'
            .$p.'<b>Días 5 y 6.</b> A quien le interese, ayúdele a crear la cuenta con su enlace y a subir sus primeros 3 productos.</p>'
            .$p.'<b>Día 7.</b> Pregúntele cómo le fue y resuélvale las dudas.</p>'
            .$p.'Su comisión sale cuando el negocio paga su plan anual; la prueba gratis no genera comisión. Para que quede a su nombre, el negocio debe registrarse con su enlace.</p>'
            .'<p style="margin:22px 0"><a href="'.e(route('asesor.vender')).'" style="background:#16b34a;color:#fff;padding:13px 22px;border-radius:30px;text-decoration:none;font-weight:bold">Ver cómo vender</a></p>'
            .$p.'¿Nos ayuda con algo más? <a href="https://www.facebook.com/profile.php?id=61559969770345" style="color:#0f7a33;font-weight:bold">Síganos en Facebook</a>: allá publicamos imágenes que puede compartir con sus clientes.</p>'
            .$p.'Equipo de LocalPro</p>'
            .'<p style="color:#6b7570;font-size:13px">Le escribimos porque es asesor activo en localproo.com. Este plan se envía una sola vez.</p></div>';
    }
}
