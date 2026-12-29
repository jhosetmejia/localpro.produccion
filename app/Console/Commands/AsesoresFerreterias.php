<?php

namespace App\Console\Commands;

use App\Models\Ajuste;
use App\Models\Asesor;
use App\Models\User;
use App\Support\AvisosPlan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * 2026-12-29 (Jhoset): correo ÚNICO a los asesores activos con lo nuevo para vender a ferreterías.
 * Una sola tanda (ajuste asesor_ferreterias_tanda), nunca más de uno por persona y solo desde producción.
 */
class AsesoresFerreterias extends Command
{
    public const HASTA = '2027-01-05';       // si no salió para esta fecha, ya no sale
    public const MAXIMO = 200;
    public const ASUNTO = 'Nuevo: videos, imágenes y mensajes para vender a ferreterías';

    protected $signature = 'asesores:ferreterias {--ver : muestra a cuántos les llegaría, sin enviar}';

    protected $description = 'Avisa una sola vez a los asesores activos que ya está el material para vender a ferreterías';

    public function handle(): int
    {
        $ver = (bool) $this->option('ver');
        if (!$ver && (Ajuste::valor('asesor_ferreterias_tanda') !== null || now('America/Bogota')->toDateString() > self::HASTA)) {
            return self::SUCCESS;
        }
        // El sitio de pruebas tiene copia de la gente real
        if (!$ver && !in_array(parse_url((string) config('app.url'), PHP_URL_HOST), ['localproo.com', 'www.localproo.com'], true)) {
            return self::SUCCESS;
        }
        $lista = Asesor::with('user')->where('activo', true)->whereNotNull('curso_aprobado_at')->orderBy('id')->limit(self::MAXIMO)->get()
            ->filter(fn ($a) => $a->user && !$a->user->es_superadmin && Ajuste::valor('asesor_ferreterias:' . $a->id) === null);
        if ($ver) {
            $this->info($lista->count() . ' asesor(es) por avisar.');
            return self::SUCCESS;
        }
        if (!AvisosPlan::correoConfigurado()) {
            $this->warn('El correo del servidor no está configurado: no se envió nada.');
            return self::SUCCESS;
        }
        Ajuste::guardar('asesor_ferreterias_tanda', now('America/Bogota')->toDateTimeString()); // antes de enviar: nunca se repite

        $enviados = $fallas = $sinCorreo = 0;
        foreach ($lista as $a) {
            $correo = strtolower(trim((string) $a->user->email));
            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                $sinCorreo++;
                continue;
            }
            Ajuste::guardar('asesor_ferreterias:' . $a->id, now('America/Bogota')->toDateTimeString());
            try {
                Mail::html(self::html((string) $a->user->name), fn ($m) => $m->to($correo)->subject(self::ASUNTO));
                $enviados++;
            } catch (\Throwable $e) {
                $fallas++;
                report($e);
            }
        }
        $resultado = "Enviados: $enviados · fallaron: $fallas · sin correo: $sinCorreo.";
        $this->info($resultado);
        $admin = User::where('es_superadmin', true)->pluck('email')->filter(fn ($c) => filter_var($c, FILTER_VALIDATE_EMAIL))->all();
        if ($admin) {
            try {
                Mail::html('<p>Correo a los asesores activos: material para vender a ferreterías.</p><p><b>' . e($resultado) . '</b></p>',
                    fn ($m) => $m->to($admin)->subject('Correo de ferreterías a los asesores: resultado'));
            } catch (\Throwable $e) {
                report($e);
            }
        }
        return self::SUCCESS;
    }

    public static function html(string $nombre): string
    {
        $nom = trim((string) strtok(trim($nombre), ' '));
        $p = '<p style="margin:0 0 14px">';
        return '<div style="font-family:Arial,sans-serif;color:#151a17;font-size:16px;line-height:1.5;max-width:520px">'
            . $p . 'Hola' . ($nom !== '' ? ', ' . e($nom) : '') . ': ya tienes todo listo para ofrecerle LocalPro a las ferreterías de tu ciudad. Hay 2 videos, 5 imágenes y mensajes para WhatsApp, todos con tu enlace para que la ferretería quede a tu nombre.</p>'
            . $p . '<a href="https://localproo.com/asesor/ferreterias" style="display:inline-block;background:#0b0d0c;color:#a6f34a;font-weight:bold;text-decoration:none;border-radius:999px;padding:12px 22px">Descargar el material</a></p>'
            . $p . 'Entra con tu correo y tu clave. Esto es lo nuevo que puedes contarles:</p>'
            . '<ul style="margin:0 0 14px;padding-left:20px"><li><b>Fiados:</b> saben quién les debe, reciben abonos y recuerdan el pago por WhatsApp.</li>'
            . '<li><b>Cotizaciones:</b> cuando el cliente acepta, pasan a la caja con el precio cotizado.</li></ul>'
            . $p . 'Para empezar, escríbele hoy a una ferretería que conozcas y ofrécele el mes gratis. Si quiere leer más, mándale <a href="https://localproo.com/blog/programa-para-ferreterias" style="color:#0f7a33;font-weight:bold">esta guía</a>.</p>'
            . $p . 'Equipo de LocalPro</p></div>';
    }
}
