<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * 2026-12-16 (Jhoset): avisa si una copia de seguridad (LocalPro, PFN o NES) falla o deja de hacerse. Antes solo quedaba
 * escrito en el reporte del servidor. Se registra como error: sale en el Centro de control y localpro:vigilar-errores manda el correo.
 * Lee los estados que dejan los scripts de deploy/ en /var/lib/localpro (los escribe root, aquí solo se leen).
 */
class VigilarRespaldos extends Command
{
    protected $signature = 'localpro:vigilar-respaldos {--carpeta=/var/lib/localpro}';
    protected $description = 'Avisa si falla o se atrasa una copia de seguridad de LocalPro, PFN o NES';

    /** archivo de estado => [nombre, horas máximas sin hacerse, ¿avisar si no existe?] */
    private const COPIAS = [
        'respaldo-externo' => ['Copia de LocalPro fuera del servidor', 30, true],
        'respaldo-sistemas' => ['Copia de las bases de PFN y NES', 14, true],
        'respaldo-sistemas-completo' => ['Copia completa de PFN y NES (fotos, videos y archivos)', 30, false],
        'prueba-respaldo' => ['Simulacro de restauración de LocalPro', 24 * 9, false],
        'prueba-sistemas' => ['Simulacro de restauración de PFN y NES', 24 * 9, false],
    ];

    public function handle(): int
    {
        $carpeta = rtrim((string) $this->option('carpeta'), '/');
        // El sitio de pruebas corre en el mismo servidor: solo avisa producción.
        if (!preg_match('#^https?://(www\.)?localproo\.com/?$#', (string) config('app.url')) || !is_dir($carpeta)) return self::SUCCESS;

        $mal = 0;
        clearstatcache();
        foreach (self::COPIAS as $archivo => [$nombre, $horas, $obligatoria]) {
            $ruta = $carpeta . '/' . $archivo;
            $problema = null;
            if (!is_file($ruta)) {
                $problema = $obligatoria ? 'todavía no se ha hecho ninguna vez' : null;
            } elseif (($txt = @file_get_contents($ruta)) === false) {
                $problema = 'no se puede leer su estado';
            } elseif (str_contains($txt, 'FALLÓ')) {
                $problema = 'falló: ' . trim(mb_substr(preg_replace('/\s+/u', ' ', $txt), 0, 200));
            } elseif (time() - filemtime($ruta) > $horas * 3600) {
                $problema = 'está atrasada, la última fue el ' . date('Y-m-d', filemtime($ruta));
            }
            if (!$problema) continue;
            $mal++;
            $this->warn($nombre . ': ' . $problema);
            // Un aviso al día por cada copia con problemas
            if (Cache::add('vigilar_respaldos_' . $archivo, 1, now()->addHours(23))) {
                Log::error('RESPALDOS · ' . $nombre . ' ' . $problema);
            }
        }
        if (!$mal) $this->info('Todas las copias están bien.');

        return self::SUCCESS;
    }
}
