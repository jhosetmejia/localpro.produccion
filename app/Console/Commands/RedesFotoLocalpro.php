<?php

namespace App\Console\Commands;

use App\Models\Ajuste;
use App\Models\RedCuenta;
use App\Models\User;
use App\Support\Meta;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Pone el logo actual como foto de perfil de la página de Facebook de LocalPro (pedido por Jhoset el 2026-12-24).
 * Se intenta una sola vez por imagen (ajuste redes_foto_lp = huella del archivo) y avisa el resultado al súper administrador.
 */
class RedesFotoLocalpro extends Command
{
    protected $signature = 'redes:foto-localpro';
    protected $description = 'Actualiza la foto de perfil de la página de LocalPro en Facebook';

    private const PAGINA = '318716124660602';
    private const IMAGEN = 'icons/localpro-perfil.png';

    public function handle(): int
    {
        // Solo en producción: el sitio de pruebas no debe tocar la página real
        if (parse_url((string) config('app.url'), PHP_URL_HOST) !== 'localproo.com' || !is_file(public_path(self::IMAGEN))) return self::SUCCESS;
        $huella = md5_file(public_path(self::IMAGEN));
        if (Ajuste::valor('redes_foto_lp') === $huella) return self::SUCCESS;
        $cuenta = RedCuenta::withoutGlobalScopes()->meta()->where('page_id', self::PAGINA)->where('estado', 'activa')->orderBy('id')->first();
        if (!$cuenta) return self::SUCCESS;

        Ajuste::guardar('redes_foto_lp', $huella);
        try {
            Meta::fotoPerfil($cuenta, 'https://localproo.com/' . self::IMAGEN . '?v=' . substr($huella, 0, 8));
            $resultado = 'La foto de perfil quedó con el logo actual.';
        } catch (\Throwable $e) {
            $resultado = 'Facebook no dejó cambiar la foto: ' . $e->getMessage();
        }
        $this->info($resultado);
        $admin = User::where('es_superadmin', true)->pluck('email')->filter(fn ($c) => filter_var($c, FILTER_VALIDATE_EMAIL))->all();
        if ($admin) {
            try {
                Mail::html('<p>' . e($resultado) . '</p>', fn ($m) => $m->to($admin)->subject('Logo de la página de Facebook: resultado'));
            } catch (\Throwable $e) {
                report($e);
            }
        }
        return self::SUCCESS;
    }
}
