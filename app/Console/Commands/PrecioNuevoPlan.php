<?php

namespace App\Console\Commands;

use App\Models\Ajuste;
use App\Models\Plan;
use App\Support\Pro;
use Illuminate\Console\Command;

/** 2026-12-30 (Jhoset): cuota 2027 del plan anual. Se aplica una sola vez, el día anunciado; después manda Admin → Planes. No cambia comisiones. */
class PrecioNuevoPlan extends Command
{
    protected $signature = 'planes:precio-nuevo';

    protected $description = 'Pone el precio nuevo del plan anual en la fecha anunciada';

    public function handle(): int
    {
        if (today()->toDateString() < Pro::PRECIO_DESDE || Ajuste::valor('plan_precio_2027')) return self::SUCCESS;
        Plan::where('nombre', 'Anual')->update(['precio' => Pro::PRECIO_NUEVO]);
        Ajuste::guardar('red_valor_plan', Pro::PRECIO_NUEVO);
        Ajuste::guardar('plan_precio_2027', now()->toDateTimeString());
        $this->info('Plan anual: ' . Pro::PRECIO_NUEVO);
        return self::SUCCESS;
    }
}
