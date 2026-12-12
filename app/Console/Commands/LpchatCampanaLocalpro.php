<?php

namespace App\Console\Commands;

use App\Support\LpChatVendedora;
use Illuminate\Console\Command;

/**
 * 2026-12-12 (Jhoset): LocalPro (patrocinador) le escribe UNA vez a toda la gente de PFN y NES en LP Chat, en tandas
 * (de 8 a. m. a 8 p. m.). Quien responde lo atiende la IA de LocalPro (App\Support\LpChatVendedora).
 */
class LpchatCampanaLocalpro extends Command
{
    protected $signature = 'lpchat:campana-localpro {--tanda=150}';

    protected $description = 'LP Chat: mensaje de LocalPro (patrocinador) a la gente de PFN y NES, en tandas';

    public function handle(): int
    {
        $h = (int) now('America/Bogota')->format('G');
        if ($h < 8 || $h >= 20) {
            $this->info('Fuera de horario (8 a. m. a 8 p. m.).');

            return self::SUCCESS;
        }
        [$n, $faltan] = LpChatVendedora::campana(max(1, min(500, (int) $this->option('tanda'))));
        $this->info($faltan < 0 ? 'Esperando a que LocalPro quede unida a su cuenta de PFN/NES.' : "Enviados {$n}, faltan {$faltan}.");

        return self::SUCCESS;
    }
}
