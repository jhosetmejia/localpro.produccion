<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\CentroControl;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/**
 * 2026-12-16 (Jhoset): los errores de PFN, NES y ECO también llegan por correo (antes solo se veían al abrir el Centro de control).
 * Cada 10 minutos: correo con los errores nuevos de los otros sistemas, y si alguno deja de responder.
 * --resumen (cada mañana): un solo correo con el estado de todos los sistemas, fallas abiertas y copias de seguridad.
 * Los de LocalPro al momento los manda localpro:vigilar-errores.
 */
class VigilarCentro extends Command
{
    protected $signature = 'localpro:vigilar-centro {--resumen}';
    protected $description = 'Manda por correo los errores nuevos de PFN, NES y ECO, y el resumen diario de todos los sistemas';

    public function handle(): int
    {
        // El sitio de pruebas corre en el mismo servidor: solo avisa producción.
        if (!preg_match('#^https?://(www\.)?localproo\.com/?$#', (string) config('app.url'))) return self::SUCCESS;
        $sistemas = CentroControl::todo(true)['sistemas'];

        return $this->option('resumen') ? $this->resumen($sistemas) : $this->nuevos($sistemas);
    }

    private function nuevos(array $sistemas): int
    {
        $bloques = [];
        $guardar = [];
        foreach ($sistemas as $k => $s) {
            if ($k === 'localpro') continue;
            $nombre = $s['nombre'] ?? $k;
            $claveCaido = 'vigilar_centro_caido_' . $k;
            if (empty($s['ok']) && empty($s['errores'])) {
                // Se avisa a la segunda vez seguida (una sola puede ser un corte de segundos) y luego una vez cada 6 horas
                $veces = (int) Cache::get($claveCaido, 0) + 1;
                Cache::put($claveCaido, $veces, now()->addHour());
                if ($veces >= 2 && !Cache::has($claveCaido . '_aviso')) {
                    $bloques[] = $this->caja($nombre . ' no responde', (string) ($s['error'] ?? 'sin detalle'));
                    $guardar[$claveCaido . '_aviso'] = now()->addHours(6);
                }
                continue;
            }
            Cache::forget($claveCaido);
            foreach ($s['errores']['grupos'] ?? [] as $g) {
                $clave = 'vigilar_centro_' . ($g['id'] ?? md5($g['mensaje'] ?? ''));
                if (Cache::has($clave)) continue;
                $bloques[] = $this->caja($nombre . ': ' . ($g['mensaje'] ?? ''), ($g['id'] ?? '') . ' · ' . ($g['veces'] ?? 1) . ' vez/veces · último: ' . ($g['ultima'] ?? '') . (!empty($g['archivo']) ? ' · ' . $g['archivo'] : ''));
                $guardar[$clave] = now()->addHours(24); // el mismo error, un correo al día
            }
        }
        $this->info(count($bloques) . ' aviso(s) nuevos.');
        if (!$bloques) return self::SUCCESS;
        $n = count($bloques);
        $html = '<h2 style="margin:0 0 8px">⚠️ ' . $n . ' aviso(s) nuevo(s)</h2><p style="color:#5b665e">Mándele este correo a Claude para que lo revise y lo arregle. Lo que diga PROTECCIÓN es un posible bot que ya quedó frenado.</p>' . implode('', array_slice($bloques, 0, 25));
        if ($this->enviar('⚠️ Errores nuevos en sus sistemas (' . $n . ')', $html)) {
            foreach ($guardar as $c => $hasta) Cache::put($c, 1, $hasta); // solo si el correo salió: si no, se intenta en la próxima vuelta
        }

        return self::SUCCESS;
    }

    private function resumen(array $sistemas): int
    {
        $html = '';
        $total = 0;
        foreach ($sistemas as $k => $s) {
            $nombre = $s['nombre'] ?? ($k === 'localpro' ? 'LocalPro' : $k);
            if (empty($s['ok']) && empty($s['errores']) && $k !== 'localpro') {
                $total++;
                $html .= $this->caja('🔴 ' . $nombre . ': no responde', (string) ($s['error'] ?? ''));
                continue;
            }
            $grupos = $s['errores']['grupos'] ?? [];
            $abiertas = (int) ($s['fallas']['abiertas'] ?? 0);
            $total += count($grupos) + $abiertas;
            $lista = '';
            foreach (array_slice($grupos, 0, 6) as $g) $lista .= '<br>• <b>' . e($g['id'] ?? '') . '</b> ' . e(mb_strimwidth((string) ($g['mensaje'] ?? ''), 0, 160, '…')) . ' (' . ($g['veces'] ?? 1) . ')';
            foreach (array_slice($s['fallas']['lista'] ?? [], 0, 4) as $f) $lista .= '<br>• <b>' . e($f['id']) . '</b> ' . e($f['mensaje']) . ' (' . $f['veces'] . ')';
            $html .= $this->caja((count($grupos) + $abiertas ? '🟠 ' : '🟢 ') . $nombre, count($grupos) . ' error(es) del servidor en 24 h · ' . $abiertas . ' falla(s) abiertas en celulares', $lista);
        }
        $copias = '';
        foreach (['respaldo-externo' => 'LocalPro', 'respaldo-sistemas-completo' => 'PFN y NES (con fotos)', 'prueba-sistemas' => 'Prueba de restaurar PFN y NES', 'prueba-respaldo' => 'Prueba de restaurar LocalPro'] as $a => $n) {
            $t = is_file('/var/lib/localpro/' . $a) ? trim((string) @file_get_contents('/var/lib/localpro/' . $a)) : 'sin datos todavía';
            if (str_contains($t, 'FALLÓ')) $total++;
            $copias .= '<br>• <b>' . $n . ':</b> ' . e(mb_strimwidth($t, 0, 200, '…'));
        }
        $html .= $this->caja('💾 Copias de seguridad', '', $copias);
        $html .= rescue(fn () => $this->meta(), '');
        $titulo = $total ? '🟠 Resumen de hoy: ' . $total . ' cosa(s) por revisar' : '🟢 Resumen de hoy: todo en orden';
        $this->info($titulo);
        $this->enviar($titulo, '<h2 style="margin:0 0 8px">' . $titulo . '</h2>' . $html
            . '<p><a href="' . e(url('/admin/centro')) . '">Abrir el Centro de control</a> · ahí el botón "Copiar fallas" las deja listas para mandárselas a Claude.</p>');

        return self::SUCCESS;
    }

    /** 2026-12-21 (Jhoset): meta de 100 ventas y canales en el resumen de la mañana (lo lee también la tarea programada de Claude). Solo números. */
    private function meta(): string
    {
        if (!\App\Support\Meta100::vigente()) return '';
        $m = \App\Support\Meta100::resumen();
        $canales = \App\Support\Canales::tabla(\App\Support\Meta100::DESDE, \App\Support\Meta100::HASTA);
        $etapas = \App\Support\Meta100::porEscribir(500)->countBy('etapa');
        $ayer = [today()->subDay(), today()->subSecond()];
        $li = '<br>• Ayer: ' . \App\Models\Tienda::whereBetween('created_at', $ayer)->count() . ' registros de negocios y ' . \App\Models\Asesor::whereBetween('created_at', $ayer)->count() . ' asesores nuevos'
            . '<br>• Asesores: ' . \App\Models\Asesor::where('activo', true)->count() . ' activos, ' . \App\Models\Asesor::where('activo', false)->where('estado', 'capacitacion')->count() . ' en capacitación, '
            . \App\Models\Tienda::where('created_at', '>=', \App\Support\Meta100::DESDE)->whereNotNull('asesor_id')->distinct()->count('asesor_id') . ' ya registraron negocios desde el 1 de diciembre';
        $porCiudad = \App\Models\Asesor::where('created_at', '>=', \App\Support\Meta100::DESDE)->whereNotNull('origen')
            ->selectRaw('origen, count(*) n, sum(case when activo = 1 then 1 else 0 end) a')->groupBy('origen')->orderByDesc('n')->limit(25)->get();
        foreach ($porCiudad as $x) $li .= '<br>• Vacante ' . e($x->origen) . ': ' . $x->n . ' inscritos, ' . (int) $x->a . ' activos';
        foreach ($etapas as $e => $n) $li .= '<br>• Por escribirle · ' . e($e) . ': ' . $n;
        foreach ($canales as $c) $li .= '<br>• Canal ' . e($c['canal']) . ': ' . $c['personas'] . ' visitas, ' . $c['registros'] . ' registros, ' . $c['usan'] . ' lo usan, ' . $c['pagan'] . ' pagaron';
        $li .= '<br><b>' . e(\App\Support\Canales::consejo($canales)) . '</b>';

        return $this->caja('🎯 Meta: ' . $m['ventas'] . ' de ' . $m['meta'] . ' ventas', $m['registros'] . ' registros desde el 1 de diciembre · faltan ' . $m['faltan'] . ' ventas en ' . $m['dias'] . ' días de trabajo (' . $m['porDia'] . ' por día)', $li);
    }

    private function caja(string $titulo, string $detalle, string $extraHtml = ''): string
    {
        return '<div style="border:1px solid #e3efe5;border-radius:12px;padding:10px 12px;margin:8px 0"><b>' . e(mb_strimwidth($titulo, 0, 320, '…')) . '</b><br><small style="color:#5b665e">' . e($detalle) . '</small>' . $extraHtml . '</div>';
    }

    private function enviar(string $asunto, string $html): bool
    {
        $para = User::where('es_superadmin', true)->whereNotNull('email')->pluck('email')->all();
        if (!$para) return false;
        try {
            Mail::html('<div style="font-family:Arial,sans-serif;color:#151a17">' . $html . '</div>', fn ($m) => $m->to($para)->subject($asunto));

            return true;
        } catch (\Throwable $e) {
            $this->warn('No se pudo enviar el correo: ' . $e->getMessage());

            return false;
        }
    }
}
