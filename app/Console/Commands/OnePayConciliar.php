<?php

namespace App\Console\Commands;

use App\Support\OnePay;
use Illuminate\Console\Command;

// 2026-12-19 (Jhoset): revisa en OnePay los pagos Bre-B pendientes (por si el aviso no llegó)
class OnePayConciliar extends Command
{
    protected $signature = 'onepay:conciliar';

    protected $description = 'Confirma con OnePay los pagos Bre-B de planes que siguen pendientes';

    public function handle(): int
    {
        $this->info('Pagos Bre-B aprobados ahora: '.OnePay::conciliar());

        return self::SUCCESS;
    }
}
