<?php

namespace App\Console\Commands;

use App\Models\Ajuste;
use App\Models\Asesor;
use App\Models\User;
use App\Support\AvisosPlan;
use App\Support\CursoAsesor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * 2026-12-29 (texto aprobado por Jhoset): correo ÚNICO a los aspirantes que ya vieron todas las lecciones y solo les falta
 * la prueba, con el beneficio del negocio gratis por un año. Una sola tanda (ajuste solo_prueba_tanda), nunca se repite.
 */
class AsesoresSoloPrueba extends Command
{
    public const HASTA = '2026-12-31'; // si no salió para esta fecha, ya no sale
    public const MAXIMO = 20;
    public const ASUNTO = 'Le falta un paso para ser asesor de LocalPro';

    protected $signature = 'asesores:solo-prueba {--ver : muestra a cuántos les llegaría, sin enviar}';

    protected $description = 'Avisa una sola vez a los aspirantes que solo les falta la prueba para ser asesores';

    public function handle(): int
    {
        $ver = (bool) $this->option('ver');
        if (!$ver && (Ajuste::valor('solo_prueba_tanda') !== null || now('America/Bogota')->toDateString() > self::HASTA)) {
            return self::SUCCESS;
        }
        // Solo en producción: el sitio de pruebas tiene copia de la gente real
        if (!$ver && !in_array(parse_url((string) config('app.url'), PHP_URL_HOST), ['localproo.com', 'www.localproo.com'], true)) {
            return self::SUCCESS;
        }
        $limpio = fn ($v) => preg_replace('/\D/', '', (string) $v);
        // Quien ya es asesor activo con otra cuenta (mismo celular) no lo recibe
        $activos = Asesor::with('user')->where('activo', true)->get()->map(fn ($a) => $limpio($a->user?->telefono))->filter()->flip();
        $lista = Asesor::with('user')->where('estado', 'capacitacion')->whereNull('curso_aprobado_at')->orderBy('id')->get()
            ->filter(fn ($a) => $a->user && !$a->user->es_superadmin && CursoAsesor::faltan($a)[0] === 0
                && !isset($activos[$limpio($a->user->telefono)]))
            ->unique(fn ($a) => $limpio($a->user->telefono) ?: 'a' . $a->id)->take(self::MAXIMO);
        if ($ver) {
            $this->info($lista->count() . ' aspirante(s) por avisar.');
            return self::SUCCESS;
        }
        if (!AvisosPlan::correoConfigurado()) {
            $this->warn('El correo del servidor no está configurado: no se envió nada.');
            return self::SUCCESS;
        }
        Ajuste::guardar('solo_prueba_tanda', now('America/Bogota')->toDateTimeString()); // antes de enviar: nunca se repite

        $enviados = $fallas = $sinCorreo = 0;
        foreach ($lista as $a) {
            $correo = strtolower(trim((string) $a->user->email));
            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                $sinCorreo++;
                continue;
            }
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
                Mail::html('<p>Correo a los aspirantes que solo les falta la prueba para ser asesores.</p><p><b>' . e($resultado) . '</b></p>',
                    fn ($m) => $m->to($admin)->subject('Correo a aspirantes (solo falta la prueba): resultado'));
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
        $a = fn ($u, $t) => '<a href="' . $u . '" style="color:#0f7a33;font-weight:bold">' . $t . '</a>';
        return '<div style="font-family:Arial,sans-serif;color:#151a17;font-size:16px;line-height:1.5;max-width:520px">'
            . $p . 'Hola' . ($nom !== '' ? ', ' . e($nom) : '') . '. Ya terminó las lecciones del curso, que era lo más largo. Solo le falta aprobar la prueba para recibir su certificado y entrar a su panel, con su enlace para inscribir negocios y ganar comisión.</p>'
            . $p . '<b>Nuevo beneficio:</b> al quedar activo como asesor, puede tener un negocio propio en LocalPro gratis por un año.</p>'
            . $p . 'Termínela aquí: ' . $a('https://localproo.com/curso', 'localproo.com/curso') . '. Es trabajo independiente por comisión, sin sueldo fijo.</p>'
            . $p . 'Si algo no le funcionó, escríbale a Mía en ' . $a('https://localproo.com/mia', 'localproo.com/mia') . ' y le ayudamos.</p>'
            . $p . 'Equipo LocalPro</p></div>';
    }
}
