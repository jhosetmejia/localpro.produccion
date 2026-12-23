<?php

namespace App\Console\Commands;

use App\Models\Ajuste;
use App\Models\Plan;
use App\Models\User;
use App\Support\AvisosPlan;
use App\Support\Meta100;
use App\Support\Prospectos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * 2026-12-23 (texto aprobado por Jhoset): correo ÚNICO a los negocios que ya usaron el sistema para ofrecerles el plan anual.
 * Solo a quien tiene ventas registradas (el texto dice que ya lo usó) y paga en pesos. Se envía una sola tanda
 * (ajuste listos_plan_tanda) y nunca se repite por negocio (ajuste listos_plan:{id}).
 */
class NegociosListosPlan extends Command
{
    public const ETAPAS = ['Listo para ofrecerle el plan', 'Vencido, sí lo usó'];
    public const MAXIMO = 15;
    public const HASTA = '2026-12-24';
    public const PRECIO = 220000;

    protected $signature = 'negocios:listos-plan {--ver : muestra a cuántos les llegaría, sin enviar}';

    protected $description = 'Envía una sola vez el correo del plan anual a los negocios que ya usaron el sistema';

    public function handle(): int
    {
        $ver = (bool) $this->option('ver');
        if (!$ver && (Ajuste::valor('listos_plan_tanda') !== null || now('America/Bogota')->toDateString() > self::HASTA)) {
            return self::SUCCESS;
        }
        // El correo dice "responda este correo" y el precio: sin buzón que reciba respuestas o con otro precio, no sale
        $responder = Prospectos::buzonListo() ? (string) Prospectos::ajuste('smtp_usuario') : '';
        $precio = Plan::where('activo', true)->where('precio', self::PRECIO)->where('dias', '>=', 360)->exists();
        $problema = !AvisosPlan::correoConfigurado() ? 'el correo del servidor no está configurado'
            : (!filter_var($responder, FILTER_VALIDATE_EMAIL) ? 'no hay un buzón configurado para recibir las respuestas'
            : (!$precio ? 'el plan anual activo no cuesta $220.000' : ''));

        $lista = Meta100::porEscribir(500)->filter(fn ($x) => in_array($x->etapa, self::ETAPAS, true) && $x->ventas > 0
            && $x->tienda->moneda_cobro === 'COP' && Ajuste::valor('listos_plan:' . $x->tienda->id) === null)->take(self::MAXIMO);
        if ($ver) {
            $this->info($lista->count() . ' negocio(s) por avisar.' . ($problema ? ' No saldría: ' . $problema . '.' : ''));
            return self::SUCCESS;
        }
        Ajuste::guardar('listos_plan_tanda', now('America/Bogota')->toDateTimeString()); // antes de enviar: nunca se repite

        $n = $fallas = $sinCorreo = 0;
        foreach ($problema ? [] : $lista as $x) {
            $correo = AvisosPlan::destinatarios($x->tienda)[0] ?? null;
            if (!$correo) {
                $sinCorreo++;
                continue;
            }
            Ajuste::guardar('listos_plan:' . $x->tienda->id, now('America/Bogota')->toDateTimeString());
            try {
                Mail::html(self::html(), fn ($m) => $m->to($correo)->replyTo($responder, 'LocalPro')->subject('Su negocio en LocalPro'));
                $n++;
            } catch (\Throwable $e) {
                $fallas++;
                report($e);
            }
        }
        $resultado = $problema ? 'No se envió: ' . $problema . '.' : "Enviados: $n · fallaron: $fallas · sin correo: $sinCorreo.";
        Ajuste::guardar('listos_plan_resultado', $resultado);
        $this->info($resultado);
        $admin = User::where('es_superadmin', true)->pluck('email')->filter(fn ($c) => filter_var($c, FILTER_VALIDATE_EMAIL))->all();
        if ($admin && AvisosPlan::correoConfigurado()) {
            try {
                Mail::html('<p>Correo del plan anual a los negocios que ya usaron LocalPro.</p><p><b>' . e($resultado) . '</b></p>',
                    fn ($m) => $m->to($admin)->subject('Correo del plan a negocios: resultado'));
            } catch (\Throwable $e) {
                report($e);
            }
        }
        return self::SUCCESS;
    }

    public static function html(): string
    {
        $p = '<p style="margin:0 0 14px">';
        return '<div style="font-family:Arial,sans-serif;color:#151a17;font-size:16px;line-height:1.5;max-width:520px">'
            . $p . 'Hola, le escribimos de LocalPro. Vimos que ya usó el sistema en su negocio y queremos ayudarle a seguir.</p>'
            . $p . 'El plan anual cuesta $220.000 e incluye ventas, caja, inventario y su tienda en línea, todo desde el celular y con app. Puede activarlo entrando a <a href="https://localproo.com" style="color:#0f7a33;font-weight:bold">localproo.com</a>.</p>'
            . $p . 'Si algo no le funcionó o tiene dudas, responda este correo y le ayudamos.</p>'
            . $p . 'Equipo de LocalPro</p></div>';
    }
}
