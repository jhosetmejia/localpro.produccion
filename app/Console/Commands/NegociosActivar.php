<?php

namespace App\Console\Commands;

use App\Models\Ajuste;
use App\Models\User;
use App\Support\AvisosPlan;
use App\Support\Meta100;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * 2026-12-24 (textos aprobados por Jhoset): correo ÚNICO a los negocios que se registraron y se quedaron a mitad de camino:
 * los que no han subido productos y los que no han hecho su primera venta. Una sola tanda (ajuste activar_tanda)
 * y nunca más de uno por negocio (ajuste activar:{id}).
 */
class NegociosActivar extends Command
{
    public const HASTA = '2026-12-26';
    public const MAXIMO = 40;

    /** etapa de Meta100 => [asunto, párrafo] */
    public const TEXTOS = [
        'Sin productos' => ['Su cuenta de LocalPro ya está lista', 'Su cuenta ya está creada, solo falta subir sus productos. Empiece con 3: son unos 10 minutos desde el celular y queda listo para vender.'],
        'Sin su primera venta' => ['Haga su primera venta en LocalPro', 'Sus productos ya están en el sistema. Haga hoy su primera venta desde el celular y vea cuánto ganó.'],
    ];

    protected $signature = 'negocios:activar {--ver : muestra a cuántos les llegaría, sin enviar}';

    protected $description = 'Envía una sola vez el correo a los negocios sin productos o sin su primera venta';

    public function handle(): int
    {
        $ver = (bool) $this->option('ver');
        if (!$ver && (Ajuste::valor('activar_tanda') !== null || now('America/Bogota')->toDateString() > self::HASTA)) {
            return self::SUCCESS;
        }
        $lista = Meta100::porEscribir(500)->filter(fn ($x) => isset(self::TEXTOS[$x->etapa]) && Ajuste::valor('activar:' . $x->tienda->id) === null)->take(self::MAXIMO);
        if ($ver) {
            $this->info($lista->countBy('etapa')->map(fn ($n, $e) => "$e: $n")->implode(' · '));
            return self::SUCCESS;
        }
        if (!AvisosPlan::correoConfigurado()) {
            $this->warn('El correo del servidor no está configurado: no se envió nada.');
            return self::SUCCESS;
        }
        Ajuste::guardar('activar_tanda', now('America/Bogota')->toDateTimeString()); // antes de enviar: nunca se repite

        $enviados = $usados = [];
        $fallas = $sinCorreo = 0;
        foreach ($lista as $x) {
            $correo = AvisosPlan::destinatarios($x->tienda)[0] ?? null;
            if (!$correo || isset($usados[$correo])) { // un dueño con dos negocios recibe uno solo
                $sinCorreo++;
                continue;
            }
            $usados[$correo] = true;
            Ajuste::guardar('activar:' . $x->tienda->id, now('America/Bogota')->toDateTimeString());
            [$asunto, $texto] = self::TEXTOS[$x->etapa];
            try {
                Mail::html(self::html($texto), fn ($m) => $m->to($correo)->subject($asunto));
                $enviados[$x->etapa] = ($enviados[$x->etapa] ?? 0) + 1;
            } catch (\Throwable $e) {
                $fallas++;
                report($e);
            }
        }
        $resultado = 'Enviados: ' . array_sum($enviados) . ' (sin productos: ' . ($enviados['Sin productos'] ?? 0) . ', sin primera venta: '
            . ($enviados['Sin su primera venta'] ?? 0) . ") · fallaron: $fallas · sin correo o repetido: $sinCorreo.";
        Ajuste::guardar('activar_resultado', $resultado);
        $this->info($resultado);
        $admin = User::where('es_superadmin', true)->pluck('email')->filter(fn ($c) => filter_var($c, FILTER_VALIDATE_EMAIL))->all();
        if ($admin) {
            try {
                Mail::html('<p>Correo a los negocios que se quedaron a mitad de camino.</p><p><b>' . e($resultado) . '</b></p>',
                    fn ($m) => $m->to($admin)->subject('Correo a negocios sin activar: resultado'));
            } catch (\Throwable $e) {
                report($e);
            }
        }
        return self::SUCCESS;
    }

    public static function html(string $texto): string
    {
        $p = '<p style="margin:0 0 14px">';
        $a = 'style="color:#0f7a33;font-weight:bold"';
        return '<div style="font-family:Arial,sans-serif;color:#151a17;font-size:16px;line-height:1.5;max-width:520px">'
            . $p . 'Hola, le escribimos de LocalPro. ' . e($texto) . '</p>'
            . $p . 'Entre a <a href="https://localproo.com" ' . $a . '>localproo.com</a>. Si necesita ayuda, escríbale a Mía en <a href="https://localproo.com/mia" ' . $a . '>localproo.com/mia</a>.</p>'
            . $p . 'Equipo de LocalPro</p></div>';
    }
}
