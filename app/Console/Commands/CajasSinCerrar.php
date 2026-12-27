<?php

namespace App\Console\Commands;

use App\Models\Caja;
use App\Models\CajaEvento;
use App\Support\CajaSegura;
use App\Support\TiendaActual;
use Illuminate\Console\Command;

/** Avisa al dueño UNA vez por cada caja que lleva más de un día abierta (las de hace más de 3 días solo salen en la campanita). */
class CajasSinCerrar extends Command
{
    protected $signature = 'cajas:sin-cerrar';

    protected $description = 'Avisa al dueño las cajas que quedaron abiertas';

    public function handle(): int
    {
        $n = 0;
        $cajas = Caja::withoutGlobalScope('tienda')->where('estado', 'abierta')->whereNotNull('tienda_id')
            ->whereBetween('abierta_en', [now()->subDays(3), now()->subDay()])->orderBy('id')->get();
        foreach ($cajas as $c) {
            TiendaActual::como((int) $c->tienda_id, function () use ($c, &$n) {
                if (CajaEvento::where('caja_id', $c->id)->where('tipo', 'sin_cerrar')->exists()) return;
                // Si la caja es del mismo dueño, no se le avisa a él de su propia caja
                if ($c->user && CajaSegura::encargado($c->user)) return;
                CajaSegura::evento('sin_cerrar', $c, null, 'Está abierta desde el ' . $c->abierta_en->format('d/m/Y h:i a') . '.');
                $n++;
            });
        }
        $this->info("Avisos: $n");

        return self::SUCCESS;
    }
}
