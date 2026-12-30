<?php

namespace App\Support;

use App\Models\PagoSuscripcion;
use App\Models\Plan;
use App\Models\Tienda;
use App\Models\VisitaSitio;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 2026-12-21 (Jhoset): qué canal trae más negocios, para saber dónde meter más trabajo y plata.
 * Une lo que ya se guardaba: visitas (visitas_sitio), de dónde vino cada tienda (tiendas.origen, asesor, quien lo invitó),
 * si ya vendió en el sistema y si pagó. El canal de una tienda es: quién la trajo (asesor u otro negocio) → el enlace con
 * ?desde= → la primera visita de ese navegador que dijo de dónde venía → "No se sabe".
 */
class Canales
{
    public const NO_SE = 'No se sabe (directo)';

    /** "¿Cómo nos conoció?" del registro (opcional): para lo que ningún enlace puede medir. */
    public const PREGUNTA = [
        'facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'whatsapp' => 'WhatsApp', 'google' => 'Google',
        'amigo' => 'Me lo recomendaron', 'pfn' => 'Pasto Fight Night', 'nes' => 'Nariño Exposhow', 'visita' => 'Un asesor me visitó', 'otro' => 'Otro',
    ];

    /** Nombre claro del canal a partir de un origen, app o dominio. null = no dice nada. */
    public static function nombre(?string $dato): ?string
    {
        $d = preg_replace('/[^a-z0-9]/', '', mb_strtolower((string) $dato));
        if ($d === '' || $d === 'dijootro') return null;
        $d = preg_replace('/^dijo/', '', $d);
        return match (true) {
            (bool) preg_match('/^(pfn|pastofightnight)/', $d) => 'Pasto Fight Night' . (str_contains($d, 'correo') ? ' (correo)' : ''),
            (bool) preg_match('/^(nes|narinoexposhow)/', $d) => 'Nariño Exposhow' . (str_contains($d, 'correo') ? ' (correo)' : ''),
            (bool) preg_match('/^correop\d+$/', $d) => 'Correo a contadores',
            str_starts_with($d, 'estado') || $d === 'visita' => 'Asesores',
            $d === 'amigo' => 'Recomendado',
            str_starts_with($d, 'lpchat') => 'LP Chat',
            str_starts_with($d, 'cut') => 'LocalProCut',
            str_starts_with($d, 'blog') => 'Blog',
            // Vacante en grupos: cada grupo lleva su enlace (fb-trabajos-cali, fb-eje-cafetero, fb-anuncios-pasto…). Lo de la página
            // empieza por fb-imagen / fb-texto / fb-reel. Va antes de "anuncio" para que fb-anuncios-pasto no cuente como pauta.
            str_contains($d, 'grupo') || $d === 'fbanunciospasto'
                || (bool) preg_match('/^fb(?!clid|imagen|texto|reel|video|historia|estado|perfil|pagina|messenger|pauta|anuncio)[a-z]{4,}/', $d) => 'Grupos de Facebook',
            str_contains($d, 'pauta') || str_contains($d, 'anuncio') => 'Anuncios pagados',
            str_contains($d, 'instagram') || $d === 'ig' => 'Instagram',
            str_contains($d, 'facebook') || str_starts_with($d, 'fb') || str_contains($d, 'messenger') => 'Facebook',
            str_contains($d, 'tiktok') => 'TikTok',
            str_contains($d, 'youtube') => 'YouTube',
            str_contains($d, 'whatsapp') || $d === 'wa' || $d === 'wame' => 'WhatsApp',
            (bool) preg_match('/^(www)?(google|bing|duckduckgo)|googlequicksearch/', $d) => 'Google y buscadores',
            default => 'Otros',
        };
    }

    /** Canal de una visita: el enlace manda, luego la app desde la que abrió y por último la página anterior. */
    public static function deVisita(object $v): ?string
    {
        return self::nombre($v->origen) ?? self::nombre($v->app_origen) ?? self::nombre($v->referencia);
    }

    /** @return array<int, array{canal:string, personas:int, registros:int, usan:int, pagan:int}> */
    public static function tabla(string $desde, string $hasta): array
    {
        $ini = Carbon::parse($desde)->startOfDay();
        $fin = Carbon::parse($hasta)->endOfDay();
        $t = [];
        $sumar = function (string $canal, string $k, int $n = 1) use (&$t) {
            $t[$canal] ??= ['canal' => $canal, 'personas' => 0, 'registros' => 0, 'usan' => 0, 'pagan' => 0];
            $t[$canal][$k] += $n;
        };

        VisitaSitio::whereBetween('created_at', [$ini, $fin])->where('nuevo', true)
            ->selectRaw('origen, app_origen, referencia, count(*) n')->groupBy('origen', 'app_origen', 'referencia')->get()
            ->each(fn ($v) => $sumar(self::deVisita($v) ?? self::NO_SE, 'personas', (int) $v->n));

        $tiendas = Tienda::whereBetween('created_at', [$ini, $fin])
            ->whereDoesntHave('usuarios', fn ($u) => $u->where('es_superadmin', true))
            ->get(['id', 'origen', 'asesor_id', 'referida_por_tienda_id']);
        $ids = $tiendas->pluck('id');
        $primera = self::primeraVisita($ids->all());
        $usan = DB::table('pos_ventas')->whereIn('tienda_id', $ids)->where('estado', 'pagada')->distinct()->pluck('tienda_id')->flip();
        $pagan = PagoSuscripcion::dePlan()->whereIn('tienda_id', $ids)->where('estado', 'aprobado')->where('monto', '>', 0)
            ->where('referencia', 'not like', PagoSuscripcion::PREFIJO_PRUEBA . '%')
            ->whereNotIn('plan_id', Plan::whereIn('nombre', Plan::CREADOR_PLANES)->pluck('id'))->distinct()->pluck('tienda_id')->flip();
        foreach ($tiendas as $x) {
            $canal = $x->referida_por_tienda_id ? 'Recomendado' : ($x->asesor_id ? 'Asesores' : (self::nombre($x->origen) ?? $primera[$x->id] ?? self::NO_SE));
            $sumar($canal, 'registros');
            if (isset($usan[$x->id])) $sumar($canal, 'usan');
            if (isset($pagan[$x->id])) $sumar($canal, 'pagan');
        }
        usort($t, fn ($a, $b) => [$b['pagan'], $b['usan'], $b['registros'], $b['personas']] <=> [$a['pagan'], $a['usan'], $a['registros'], $a['personas']]);
        return array_values($t);
    }

    /** tienda_id => canal de la primera visita (de ese mismo navegador) que dice de dónde venía. */
    private static function primeraVisita(array $ids): array
    {
        if (!$ids) return [];
        $navegadores = VisitaSitio::whereIn('tienda_id', $ids)->orderBy('id')->get(['visitante', 'tienda_id'])->unique('visitante')->pluck('tienda_id', 'visitante');
        $r = [];
        foreach ($navegadores->keys()->chunk(500) as $grupo) {
            foreach (VisitaSitio::whereIn('visitante', $grupo)->orderBy('id')->get(['visitante', 'origen', 'app_origen', 'referencia']) as $v) {
                $id = $navegadores[$v->visitante];
                if (!isset($r[$id]) && ($c = self::deVisita($v))) $r[$id] = $c;
            }
        }
        return $r;
    }

    /** Qué hacer con estos números. Con pocos registros no se saca ninguna conclusión. */
    public static function consejo(array $tabla): string
    {
        $medibles = array_values(array_filter($tabla, fn ($f) => $f['canal'] !== self::NO_SE));
        $total = array_sum(array_column($medibles, 'registros'));
        if ($total < 20) {
            return "Todavía hay pocos datos ($total registros con canal conocido). Desde 20 se puede empezar a comparar.";
        }
        $por = array_sum(array_column($medibles, 'pagan')) >= 5 ? 'pagan' : 'usan';
        usort($medibles, fn ($a, $b) => $b[$por] <=> $a[$por]);
        if (!$medibles[0][$por]) {
            return 'Llegan registros, pero todavía no usan el sistema: lo que falta es acompañarlos, no más publicidad.';
        }
        if (isset($medibles[1]) && $medibles[1][$por] === $medibles[0][$por]) {
            return "Van empatados {$medibles[0]['canal']} y {$medibles[1]['canal']}. Siga con los dos una semana más.";
        }
        return "El que mejor va es {$medibles[0]['canal']}: {$medibles[0][$por]} " . ($por === 'pagan' ? 'negocios que pagaron.' : 'negocios que ya lo usan.') . ' Métale más trabajo a ese.';
    }
}
