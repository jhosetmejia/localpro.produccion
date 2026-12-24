<?php

namespace App\Console\Commands;

use App\Models\WaCampana;
use App\Support\TiendaActual;
use App\Support\WhatsApp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

// Envía las campañas de WhatsApp (corre cada minuto; reparte el tiempo entre los negocios que estén enviando)
class WhatsappEnviar extends Command
{
    protected $signature = 'whatsapp:enviar {--segundos=50}';
    protected $description = 'Envía por la API oficial de WhatsApp las campañas masivas en curso o programadas';

    public function handle(): int
    {
        if (!WhatsApp::enHorario()) {
            $this->line('Fuera del horario permitido (Ley 2300 de 2023).');
            return self::SUCCESS;
        }
        $fin = microtime(true) + (int) $this->option('segundos');
        $lista = WaCampana::withoutGlobalScopes()->where('estado', 'enviando')
            ->where(fn ($q) => $q->whereNull('programada_para')->orWhere('programada_para', '<=', now()))
            ->orderBy('updated_at')->get()->reject(fn ($k) => Cache::has('wa_espera:' . $k->id))->values();
        $n = 0;
        foreach ($lista as $i => $k) {
            $queda = $fin - microtime(true);
            if ($queda <= 1) break;
            try {
                $n += WhatsApp::enviarCampana($k, microtime(true) + $queda / ($lista->count() - $i));
                $k->touch();
            } catch (\Throwable $e) {
                report($e);
            }
        }
        TiendaActual::set(null);
        $this->line("Mensajes enviados: $n");
        return self::SUCCESS;
    }
}
