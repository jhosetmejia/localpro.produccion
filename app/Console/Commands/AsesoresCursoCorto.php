<?php

namespace App\Console\Commands;

use App\Models\Ajuste;
use App\Models\Asesor;
use App\Models\User;
use App\Support\AvisosPlan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * 2026-12-25 (texto aprobado por Jhoset): correo ÚNICO a quienes se inscribieron como asesores y no han terminado el curso,
 * para contarles que ahora es más corto. Una sola tanda (ajuste curso_corto_tanda) y nunca más de uno por persona (curso_corto:{id}).
 */
class AsesoresCursoCorto extends Command
{
    public const HASTA = '2026-12-27';       // si no salió para esta fecha, ya no sale
    public const INSCRITOS_ANTES = '2026-12-26'; // los nuevos ya entran al curso corto
    public const MAXIMO = 40;
    public const ASUNTO = 'El curso de asesor ahora es más corto';

    protected $signature = 'asesores:curso-corto {--ver : muestra a cuántos les llegaría, sin enviar}';

    protected $description = 'Avisa una sola vez a los aspirantes a asesor que el curso ahora es más corto';

    public function handle(): int
    {
        $ver = (bool) $this->option('ver');
        if (!$ver && (Ajuste::valor('curso_corto_tanda') !== null || now('America/Bogota')->toDateString() > self::HASTA)) {
            return self::SUCCESS;
        }
        $lista = Asesor::with('user')->where('estado', 'capacitacion')->whereNull('curso_aprobado_at')
            ->where('created_at', '<', self::INSCRITOS_ANTES)->orderBy('id')->limit(self::MAXIMO)->get()
            ->filter(fn ($a) => $a->user && !$a->user->es_superadmin && Ajuste::valor('curso_corto:' . $a->id) === null);
        if ($ver) {
            $this->info($lista->count() . ' aspirante(s) por avisar.');
            return self::SUCCESS;
        }
        if (!AvisosPlan::correoConfigurado()) {
            $this->warn('El correo del servidor no está configurado: no se envió nada.');
            return self::SUCCESS;
        }
        Ajuste::guardar('curso_corto_tanda', now('America/Bogota')->toDateTimeString()); // antes de enviar: nunca se repite

        $enviados = $fallas = $sinCorreo = 0;
        foreach ($lista as $a) {
            $correo = strtolower(trim((string) $a->user->email));
            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                $sinCorreo++;
                continue;
            }
            Ajuste::guardar('curso_corto:' . $a->id, now('America/Bogota')->toDateTimeString());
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
                Mail::html('<p>Correo a los aspirantes a asesor: el curso ahora es más corto.</p><p><b>' . e($resultado) . '</b></p>',
                    fn ($m) => $m->to($admin)->subject('Correo del curso corto a aspirantes: resultado'));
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
            . $p . 'Hola' . ($nom !== '' ? ', ' . e($nom) : '') . ': acortamos el curso de LocalPro. Ahora son 4 lecciones cortas (unos 10 minutos) y una prueba fácil, que puedes repetir si no pasas. Lo que ya viste te cuenta.</p>'
            . $p . 'Al aprobar quedas activo, con tu enlace para inscribir negocios. Es trabajo independiente por comisión, sin sueldo fijo.</p>'
            . $p . 'Entra con tu correo y tu clave: <a href="https://localproo.com/login" style="color:#0f7a33;font-weight:bold">localproo.com/login</a></p>'
            . $p . 'Equipo de LocalPro</p></div>';
    }
}
