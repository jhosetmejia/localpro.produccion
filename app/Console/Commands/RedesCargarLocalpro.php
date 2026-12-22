<?php

namespace App\Console\Commands;

use App\Models\Ajuste;
use App\Models\RedCuenta;
use App\Models\RedPublicacion;
use App\Support\TiendaActual;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Publicaciones de la página de LocalPro: se escriben en resources/publicaciones/localpro/calendario.json (imagen, texto y fecha)
 * y este comando las deja programadas en "Mis redes"; las publica redes:publicar-programadas.
 * Cada "id" se carga una sola vez (ajuste redes_lp:{id}): si se borra en el panel, no vuelve a aparecer.
 * Mientras la página no esté conectada no hace nada.
 */
class RedesCargarLocalpro extends Command
{
    protected $signature = 'redes:cargar-localpro';
    protected $description = 'Programa en Facebook e Instagram las publicaciones de la página de LocalPro';

    public function handle(): int
    {
        $dir = resource_path('publicaciones/localpro');
        $cal = is_file("$dir/calendario.json") ? json_decode((string) file_get_contents("$dir/calendario.json"), true) : null;
        if (!is_array($cal) || empty($cal['page_id'])) {
            $this->error('calendario.json no existe o no es válido');
            return self::FAILURE;
        }
        $cuenta = RedCuenta::withoutGlobalScopes()->meta()->where('page_id', $cal['page_id'])->where('estado', 'activa')->orderBy('id')->first();
        if (!$cuenta) {
            $this->info('La página de LocalPro no está conectada.');
            return self::SUCCESS;
        }

        // Primero las que aún están a tiempo; las atrasadas toman después el siguiente día libre
        $faltan = collect($cal['publicaciones'] ?? [])
            ->filter(fn ($p) => !empty($p['id']) && Ajuste::valor('redes_lp:' . $p['id']) === null)
            ->sortBy(fn ($p) => [Carbon::parse($p['fecha'])->isPast() ? 1 : 0, $p['fecha']]);

        $n = 0;
        foreach ($faltan as $p) {
            $clave = 'redes_lp:' . $p['id'];
            $origen = "$dir/" . basename((string) $p['imagen']);
            if (!is_file($origen)) {
                $this->error('Falta la imagen ' . $p['imagen']);
                continue;
            }
            $fecha = Carbon::parse($p['fecha']);
            if ($fecha->isPast()) $fecha = $this->diaLibre($cuenta, $fecha);
            if (!empty($p['vence']) && $fecha->gte(Carbon::parse($p['vence']))) {
                Ajuste::guardar($clave, 'omitida');
                continue;
            }
            TiendaActual::como($cuenta->tienda_id, function () use ($cuenta, $p, $origen, $fecha, $clave) {
                $ruta = 'redes/' . $cuenta->tienda_id . '/lp-' . basename($origen);
                Storage::disk('public')->put($ruta, file_get_contents($origen));
                $r = RedPublicacion::create([
                    'cuenta_id' => $cuenta->id, 'texto' => $p['texto'], 'imagen' => $ruta,
                    'en_facebook' => true, 'en_instagram' => filled($cuenta->ig_id),
                    'estado' => 'programada', 'programada_para' => $fecha,
                ]);
                Ajuste::guardar($clave, (string) $r->id);
            });
            $n++;
        }
        $this->info("Programadas: $n");
        return self::SUCCESS;
    }

    // Siguiente día sin publicación programada de esa página, a la misma hora
    private function diaLibre(RedCuenta $cuenta, Carbon $hora): Carbon
    {
        $dia = now()->setTime($hora->hour, $hora->minute);
        if ($dia->isPast()) $dia->addDay();
        while (RedPublicacion::withoutGlobalScopes()->where('cuenta_id', $cuenta->id)->where('estado', 'programada')->whereDate('programada_para', $dia->toDateString())->exists()) {
            $dia->addDay();
        }
        return $dia;
    }
}
