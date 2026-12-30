<?php

namespace App\Support;

use App\Models\Ajuste;
use App\Models\CorreoPago;
use App\Models\PagoAnunciado;
use App\Models\Tienda;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * 2026-12-30 (Jhoset): "Pago recibido" en voz alta. El banco manda un correo por cada pago que entra; se lee de los
 * correos que el negocio conecta aquí (uno por banco si quiere), se comprueba la firma del banco (Dkim) y la caja lo dice.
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

    public const MAX_CORREOS = 10;
    public const DIAS = 90;          // después se borran los pagos avisados (traen nombres de clientes)

    /**
     * Proveedores permitidos: [nombre, servidor]. Lista cerrada a propósito: si se pudiera escribir cualquier servidor,
     * alguien podría poner a LocalPro a conectarse a donde quisiera. Outlook/Hotmail ya no acepta esta forma de conexión.
     */
    public const PROVEEDORES = [
        'gmail' => ['Gmail o Google Workspace', 'imap.gmail.com'],
        'yahoo' => ['Yahoo', 'imap.mail.yahoo.com'],
        'icloud' => ['iCloud', 'imap.mail.me.com'],
        'hostinger' => ['Correo de su dominio en Hostinger', 'imap.hostinger.com'],
        'zoho' => ['Zoho Mail', 'imap.zoho.com'],
    ];

    /** Para pruebas: [servidor, puerto] de mentira. */
    public static ?array $servidor = null;

    private static function clave(int $tienda): string
    {
        return 't' . $tienda . '_pagos_voz';
    }

    /** ['activo' => bool, 'nombre' => bool] */
    public static function config(?int $tienda): array
    {
        $c = $tienda ? json_decode((string) Ajuste::valor(self::clave($tienda)), true) : null;
        return (is_array($c) ? $c : []) + ['activo' => false, 'nombre' => true];
    }

    public static function guardar(int $tienda, array $c): void
    {
        // Al encender empieza a contar desde ya: lo que llegó mientras estaba apagado no se anuncia
        if ($c['activo'] && !self::config($tienda)['activo']) self::correos($tienda)->update(['leido' => null]);
        Ajuste::guardar(self::clave($tienda), json_encode(['activo' => (bool) $c['activo'], 'nombre' => (bool) $c['nombre']]));
    }

    public static function activo(?Tienda $t): bool
    {
        return $t && (!$t->pais || $t->pais === 'CO') && self::config($t->id)['activo'] && Pro::tiene($t);
    }

    private static function correos(int $tienda)
    {
        return CorreoPago::withoutGlobalScopes()->where('tienda_id', $tienda);
    }

    /** Para el aviso de la caja: qué correo está fallando (sin detalles). */
    public static function error(int $tienda): ?string
    {
        $mal = self::correos($tienda)->whereNotNull('error')->pluck('email');
        return $mal->isEmpty() ? null : 'No se puede leer ' . $mal->implode(', ');
    }

    private static function abrir(string $proveedor, string $email, string $clave): ImapCliente
    {
        [$host, $puerto] = self::$servidor ?? [self::PROVEEDORES[$proveedor][1], 993];
        $imap = new ImapCliente($host, $puerto);
        $imap->login($email, $clave);
        return $imap;
    }

    /** Prueba la conexión y guarda el correo. Lanza RuntimeException si no se puede entrar. */
    public static function conectar(int $tienda, string $proveedor, string $email, string $clave, ?string $nombre = null): void
    {
        $imap = self::abrir($proveedor, $email, $clave);
        try {
            $leido = self::ultimo($imap);
        } finally {
            $imap->cerrar();
        }
        self::correos($tienda)->updateOrCreate(['tienda_id' => $tienda, 'email' => $email], ['nombre' => $nombre, 'proveedor' => $proveedor, 'clave' => $clave, 'leido' => $leido, 'error' => null]);
    }

    /** Dónde va la bandeja ahora mismo: de ahí en adelante se leen los avisos. */
    private static function ultimo(ImapCliente $imap): string
    {
        $validez = $imap->seleccionar('INBOX');
        $u = $imap->buscar('UID *');
        return $validez . ':' . ($u ? max($u) : 0);
    }

    /** Revisa los correos si ya toca (máximo una vez cada CADA segundos por negocio). Si uno falla, los otros siguen. */
    public static function revisarSiToca(int $tienda): void
    {
        $k = self::clave($tienda);
        if (!Cache::add($k . '_turno', 1, self::CADA)) return;
        $candado = Cache::lock($k . '_leyendo', 120);
        if (!$candado->get()) return;
        try {
            if (!self::config($tienda)['activo']) return;
            foreach (self::correos($tienda)->orderBy('id')->get() as $c) {
                $kc = 'correo_pago_' . $c->id;
                if (Cache::has($kc . '_pausa')) continue;
                try {
                    self::revisar($c);
                    Cache::forget($kc . '_fallos');
                    if ($c->error) $c->update(['error' => null]);
                } catch (\Throwable $e) {
                    // Un tropiezo de red se reintenta; con tres seguidos descansa 5 minutos para que el proveedor no bloquee la cuenta
                    $n = (int) Cache::get($kc . '_fallos', 0) + 1;
                    Cache::put($kc . '_fallos', $n, 900);
                    if ($n < 3) continue;
                    Cache::put($kc . '_pausa', 1, 300);
                    $c->update(['error' => mb_substr(Correo::limpiar($e->getMessage()), 0, 250)]);
                    Log::warning('Pagos en voz, tienda ' . $tienda . ', correo ' . $c->id . ': ' . Correo::limpiar($e->getMessage()));
                }
            }
        } finally {
            $candado->release();
        }
    }

    private static function revisar(CorreoPago $c): void
    {
        $imap = self::abrir($c->proveedor, $c->email, $c->clave);
        try {
            [$v, $uid] = array_pad(explode(':', (string) $c->leido), 2, '');
            if ($uid === '' || $imap->seleccionar('INBOX') !== $v) {
                $c->update(['leido' => self::ultimo($imap)]);
                return;
            }
            // Solo se bajan los correos de los bancos conocidos; los demás no se abren
            $de = array_map(fn ($d) => 'FROM "' . $d . '"', array_keys(AvisosBanco::BANCOS));
            $filtro = array_pop($de);
            foreach ($de as $x) $filtro = 'OR ' . $x . ' ' . $filtro;
            $uids = array_filter($imap->buscar('UID ' . ((int) $uid + 1) . ':* ' . $filtro), fn ($u) => $u > (int) $uid);
            sort($uids);
            foreach (array_slice($uids, 0, 15) as $u) {
                if (!self::procesar($c->tienda_id, $c->email, $imap->traer($u, self::LEER_BYTES), $c->nombre)) break; // falla pasajera: se reintenta
                $c->update(['leido' => $v . ':' . $u]);
            }
        } finally {
            $imap->cerrar();
        }
    }

    /** Guarda el pago de un correo crudo. Devuelve false solo si hay que volver a intentarlo. */
    public static function procesar(int $tienda, string $miCorreo, string $crudo, ?string $cuenta = null): bool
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
                'banco' => $banco[1], 'cuenta' => $cuenta, 'monto' => $pago['monto'], 'pagador' => $pago['pagador'], 'nota' => $nota, 'anunciar' => $nota === null,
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
