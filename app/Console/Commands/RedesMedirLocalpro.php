<?php

namespace App\Console\Commands;

use App\Models\Ajuste;
use App\Models\RedPublicacion;
use App\Support\Meta;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Qué formato funciona más en la página de LocalPro (texto, imagen o reel): por cada publicación que ya salió junta
 * reacciones, comentarios y compartidos (Facebook e Instagram) con las visitas y los negocios registrados por su enlace.
 * Queda en el ajuste redes_lp_medidas y se ve en Admin → Redes. Un dato que Meta no entrega queda en null, nunca en 0.
 */
class RedesMedirLocalpro extends Command
{
    protected $signature = 'redes:medir-localpro';
    protected $description = 'Compara qué publicaciones de LocalPro traen más gente: texto, imagen o reel';

    public function handle(): int
    {
        $cal = json_decode((string) @file_get_contents(resource_path('publicaciones/localpro/calendario.json')), true);
        $antes = collect(json_decode((string) Ajuste::valor('redes_lp_medidas'), true)['filas'] ?? [])->keyBy('id');
        $filas = [];
        foreach ($cal['publicaciones'] ?? [] as $p) {
            $id = (int) Ajuste::valor('redes_lp:' . $p['id']);
            $r = $id ? RedPublicacion::withoutGlobalScopes()->with(['cuenta' => fn ($q) => $q->withoutGlobalScopes()])->find($id) : null;
            if (!$r || !$r->publicada_en) continue;
            $desde = (string) ($p['desde'] ?? '');
            $f = [
                'id' => $p['id'], 'formato' => $r->es_video ? 'reel' : ($r->imagen ? 'imagen' : 'texto'), 'tema' => $p['tema'] ?? '',
                'salio' => $r->publicada_en->format('Y-m-d H:i'), 'url' => $r->fb_url ?: $r->ig_url,
                'visitas' => $desde ? DB::table('visitas_sitio')->where('origen', $desde)->distinct()->count('visitante') : null,
                'registros' => $desde ? DB::table('tiendas')->where('origen', $desde)->count() : null,
            ];
            // Después de 30 días ya casi no cambia: se deja lo último que dijo Meta
            $viejo = $antes[$p['id']] ?? [];
            $meta = $r->publicada_en->lt(now()->subDays(30)) ? [] : Meta::medidas($r);
            foreach (['reacciones', 'comentarios', 'compartidos', 'vistas'] as $k) $f[$k] = $meta[$k] ?? $viejo[$k] ?? null;
            $filas[] = $f;
        }
        Ajuste::guardar('redes_lp_medidas', json_encode(['al' => now()->format('Y-m-d H:i'), 'filas' => $filas], JSON_UNESCAPED_UNICODE));
        $this->info('Medidas: ' . count($filas));
        return self::SUCCESS;
    }
}
