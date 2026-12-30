<?php

namespace App\Support;

use App\Models\Ajuste;
use App\Models\PagoAnunciado;
use App\Models\RedCuenta;
use App\Models\Tienda;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * 2026-12-30 (Jhoset): "Pago recibido" en voz alta. El banco manda un correo por cada pago que entra; se lee del correo
 * que el negocio ya conectó en Mis redes, se comprueba la firma del banco (Dkim) y la caja lo dice.
 *
 * Solo se revisa mientras haya una caja con el sonido encendido, y solo se bajan los correos de los bancos conocidos.
 * Seguridad: el correo debe venir firmado por el banco y dirigido al correo del negocio. Así no sirve un correo falso
 * ni reenviar el aviso de un pago que le hicieron a otra persona.
 */
class PagosVoz
{
    public const CADA = 12;          // segundos entre revisiones del correo, por negocio
    private const VIEJO = 20;        // minutos: un aviso más viejo se guarda pero no se dice
    private const LEER_BYTES = 1500000; // completo: la firma cubre todo el correo

    private static function clave(int $tienda): string
    {
        return 't' . $tienda . '_pagos_voz';
    }

    /** ['activo' => bool, 'cuenta' => int|null, 'nombre' => bool] */
    public static function config(?int $tienda): array
    {
        $c = $tienda ? json_decode((string) Ajuste::valor(self::clave($tienda)), true) : null;
        return (is_array($c) ? $c : []) + ['activo' => false, 'cuenta' => null, 'nombre' => true];
    }

    public static function guardar(int $tienda, array $c): void
    {
        Ajuste::guardar(self::clave($tienda), json_encode($c));
        // Empieza a contar desde ya: los avisos anteriores no se anuncian
        Ajuste::guardar(self::clave($tienda) . '_uid', '');
        Cache::forget(self::clave($tienda) . '_pausa');
        Cache::forget(self::clave($tienda) . '_error');
    }

    public static function activo(?Tienda $t): bool
    {
        return $t && (!$t->pais || $t->pais === 'CO') && self::config($t->id)['activo'];
    }

    public static function error(int $tienda): ?string
    {
        return Cache::get(self::clave($tienda) . '_error');
    }

    /** Revisa el correo si ya toca (máximo una vez cada CADA segundos por negocio). */
    public static function revisarSiToca(int $tienda): void
    {
        $k = self::clave($tienda);
        if (Cache::has($k . '_pausa') || !Cache::add($k . '_turno', 1, self::CADA)) return;
        $candado = Cache::lock($k . '_leyendo', 60);
        if (!$candado->get()) return;
        try {
            self::revisar($tienda);
            Cache::forget($k . '_error');
            Cache::forget($k . '_fallos');
        } catch (\Throwable $e) {
            // Un tropiezo de red se reintenta; con tres seguidos descansa 5 minutos para que el correo no bloquee la cuenta
            $n = (int) Cache::get($k . '_fallos', 0) + 1;
            Cache::put($k . '_fallos', $n, 900);
            if ($n >= 3) {
                Cache::put($k . '_pausa', 1, 300);
                Cache::put($k . '_error', Correo::limpiar($e->getMessage()), 3600);
                Log::warning('Pagos en voz, tienda ' . $tienda . ': ' . Correo::limpiar($e->getMessage()));
            }
        } finally {
            $candado->release();
        }
    }

    private static function revisar(int $tienda): void
    {
        $c = self::config($tienda);
        $cuenta = $c['activo'] ? RedCuenta::withoutGlobalScopes()->correo()->where('tienda_id', $tienda)->where('estado', '<>', 'desconectada')->find($c['cuenta']) : null;
        if (!$cuenta || !($cfg = $cuenta->correo_config)) return;

        $imap = Correo::abrir($cfg);
        try {
            $validez = $imap->seleccionar('INBOX');
            [$v, $uid] = array_pad(explode(':', (string) Ajuste::valor(self::clave($tienda) . '_uid')), 2, '');
            if ($v !== $validez || $uid === '') {
                $ult = $imap->buscar('UID *');
                Ajuste::guardar(self::clave($tienda) . '_uid', $validez . ':' . ($ult ? max($ult) : 0));
                return;
            }
            $de = array_map(fn ($d) => 'FROM "' . $d . '"', array_keys(AvisosBanco::BANCOS));
            $filtro = array_pop($de);
            foreach ($de as $x) $filtro = 'OR ' . $x . ' ' . $filtro;
            $uids = array_filter($imap->buscar('UID ' . ((int) $uid + 1) . ':* ' . $filtro), fn ($u) => $u > (int) $uid);
            sort($uids);
            foreach (array_slice($uids, 0, 15) as $u) {
                if (!self::procesar($tienda, $cfg['email'], $imap->traer($u, self::LEER_BYTES))) break; // falla pasajera: se reintenta
                Ajuste::guardar(self::clave($tienda) . '_uid', $validez . ':' . $u);
            }
        } finally {
            $imap->cerrar();
        }
    }

    /** Guarda el pago de un correo crudo. Devuelve false solo si hay que volver a intentarlo. */
    public static function procesar(int $tienda, string $miCorreo, string $crudo): bool
    {
        $m = Mime::parsear($crudo);
        [$de] = Mime::direccion($m['headers']['from'] ?? '');
        if (!$banco = AvisosBanco::banco($de)) return true;
        $asunto = Mime::encabezado($m['headers']['subject'] ?? '');
        if (!$pago = AvisosBanco::leer($asunto, $m['texto'])) return true;

        try {
            $fecha = Carbon::parse(preg_replace('/\s*\(.*\)$/', '', $m['headers']['date'] ?? ''))->setTimezone(config('app.timezone'));
        } catch (\Throwable $e) {
            $fecha = now();
        }
        $reciente = $fecha->gt(now()->subMinutes(self::VIEJO));

        $firma = Dkim::verificar($crudo, $banco[0]);
        if (!$firma['ok'] && $firma['temporal'] && $reciente) return false;
        [$para] = Mime::direccion($m['headers']['to'] ?? '');
        $nota = match (true) {
            !$firma['ok'] => 'No se comprobó que lo envió el banco: ' . $firma['motivo'],
            strcasecmp((string) $para, $miCorreo) !== 0 => 'El aviso va dirigido a otro correo (' . mb_substr((string) $para, 0, 80) . ')',
            $pago['monto'] === null => 'El aviso del banco viene escrito de otra forma y no se entendió el valor',
            !$reciente => 'Llegó tarde: no se anunció',
            default => null,
        };

        PagoAnunciado::withoutGlobalScopes()->firstOrCreate(
            ['tienda_id' => $tienda, 'huella' => $firma['huella'] ?? hash('sha256', $crudo)],
            [
                'banco' => $banco[1], 'monto' => $pago['monto'], 'pagador' => $pago['pagador'], 'nota' => $nota, 'anunciar' => $nota === null,
                'avisado_en' => $fecha, 'texto' => $pago['monto'] === null ? mb_substr($asunto . "\n" . $m['texto'], 0, 1500) : null,
            ]
        );
        return true;
    }

    /** "Pago recibido: 50000 pesos, de Ana Pérez". Sin puntos, para que la voz lea bien el número. */
    public static function frase(PagoAnunciado $p, bool $conNombre): string
    {
        $n = (int) round((float) $p->monto);
        $de = $n >= 1000000 && $n % 1000000 === 0 ? ' de' : '';
        return 'Pago recibido: ' . $n . $de . ($n === 1 ? ' peso' : ' pesos') . ($conNombre && $p->pagador ? ', de ' . $p->pagador : '');
    }
}
