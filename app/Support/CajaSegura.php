<?php

namespace App\Support;

use App\Http\Controllers\correccionVentaController;
use App\Http\Controllers\lpchatCuentaController;
use App\Models\Ajuste;
use App\Models\Caja;
use App\Models\CajaEvento;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Controles de la caja contra pérdidas (2026-12-26):
 * - Cierre a ciegas: el cajero cuenta sin ver cuánto debe haber (se puede apagar por negocio).
 * - Tope de descuento del cajero, con clave del dueño para pasarse.
 * - Foto del recibo obligatoria en gastos de la caja desde cierto valor.
 * - Registro de lo que el dueño debe revisar: sale en la campanita y lo importante le llega por LP Chat.
 * - Un solo cajón (2026-12-30): todos usan el mismo; quien abre debe recibir lo que dejó el último que cerró.
 * Ajustes por negocio: t{id}_caja_un_cajon, t{id}_caja_ciega, t{id}_caja_tope_desc, t{id}_caja_clave, t{id}_caja_foto_desde.
 */
class CajaSegura
{
    public const DIAS = 7;            // cuánto dura un aviso en la campanita
    public const DESCUENTO_ALTO = 30; // % desde el que queda registrado el descuento de un cajero, aunque no haya tope

    // tipo => [ícono, color, prioridad, título]
    public const TIPOS = [
        'faltante' => ['fa-scale-unbalanced', 'rojo', 1, 'Faltó plata en la caja'],
        'sobrante' => ['fa-scale-unbalanced', 'naranja', 2, 'Sobró plata en la caja'],
        'base_distinta' => ['fa-piggy-bank', 'naranja', 2, 'Abrió con una base distinta'],
        'sin_cerrar' => ['fa-lock-open', 'amarillo', 2, 'Caja sin cerrar'],
        'retiro' => ['fa-hand-holding-dollar', 'azul', 3, 'Retiro de efectivo'],
        'retiro_anulado' => ['fa-rotate-left', 'azul', 4, 'Retiro anulado'],
        'egreso_borrado' => ['fa-trash', 'naranja', 2, 'Borró un gasto de la caja'],
        'egreso_editado' => ['fa-pen', 'amarillo', 3, 'Cambió un gasto de la caja'],
        'descuento_alto' => ['fa-tag', 'amarillo', 3, 'Descuento alto'],
        'descuento_autorizado' => ['fa-key', 'azul', 4, 'Descuento autorizado con clave'],
        'conteo_corregido' => ['fa-pen', 'azul', 4, 'Conteo corregido'],
        'caja_anulada' => ['fa-ban', 'azul', 4, 'Caja anulada'],
        'cerrada_por_otro' => ['fa-lock', 'azul', 4, 'Caja cerrada por el encargado'],
    ];

    // Estos además le llegan por LP Chat (con aviso al celular)
    private const AL_CELULAR = ['faltante', 'sobrante', 'base_distinta', 'sin_cerrar', 'retiro'];

    /** Dueño o administrador del negocio (incluye el rol propio "Administrador"): ve todo, cierra cajas ajenas y configura. */
    public static function encargado(?User $u = null): bool
    {
        $u ??= Auth::user();
        if (!$u) return false;
        return $u->es_superadmin || $u->hasAnyRole(['dueno', 'administrador'])
            || ($u->can('ver-cajas-todas') && $u->can('anular-venta-pos'));
    }

    /** ¿Esta persona cuenta a ciegas? Quien puede ver todas las cajas no. */
    public static function aCiegas(?User $u = null): bool
    {
        $u ??= Auth::user();
        return $u && !self::encargado($u) && !$u->can('ver-cajas-todas') && self::config()['ciega'];
    }

    public static function config(): array
    {
        $id = (int) TiendaActual::id();
        $v = Ajuste::whereIn('clave', array_map(fn ($k) => "t{$id}_caja_$k", ['ciega', 'tope_desc', 'clave', 'foto_desde', 'un_cajon']))->pluck('valor', 'clave');
        $de = fn ($k) => $v["t{$id}_caja_$k"] ?? null;
        $num = fn ($k) => is_numeric($de($k)) ? (float) $de($k) : null;
        return [
            'ciega' => $de('ciega') === null || (string) $de('ciega') === '1',
            'un_cajon' => (string) $de('un_cajon') === '1',
            'tope_desc' => $num('tope_desc'),
            'clave' => $de('clave') ?: null, // cifrada (hash)
            'foto_desde' => $num('foto_desde'),
        ];
    }

    public static function guardar(string $clave, $valor): void
    {
        Ajuste::guardar('t' . (int) TiendaActual::id() . '_caja_' . $clave, (string) $valor);
    }

    public static function claveCorrecta(string $clave): bool
    {
        $h = self::config()['clave'];
        return $h && $clave !== '' && Hash::check($clave, $h);
    }

    // Desde cuánto una diferencia cuenta como diferencia
    public static function minimo(): float
    {
        return moneda()['decimales'] ? 0.01 : 1.0;
    }

    /** Deja el registro y, si es importante y no lo hizo el mismo dueño, le escribe por LP Chat. Nunca daña la operación de la caja. */
    public static function evento(string $tipo, ?Caja $caja, ?float $valor, string $detalle = ''): void
    {
        if (!Schema::hasTable('caja_eventos')) return;
        CajaEvento::create(['caja_id' => $caja?->id, 'user_id' => Auth::id(), 'tipo' => $tipo, 'valor' => $valor, 'detalle' => mb_substr($detalle, 0, 500)]);
        if (!in_array($tipo, self::AL_CELULAR, true) || self::encargado()) return;
        // Una moneda de menos queda en la campanita, pero no hace sonar el celular
        if (in_array($tipo, ['faltante', 'sobrante'], true) && abs((float) $valor) < (moneda()['decimales'] ? 1 : 2000)) return;
        $quien = $caja?->user->name ?? Auth::user()?->name ?? 'Un cajero';
        $texto = '💵 ' . self::TIPOS[$tipo][3] . ': ' . $quien . ($valor !== null ? ' · ' . dinero(abs($valor)) : '') . ($detalle !== '' ? "\n" . $detalle : '')
            . ($caja ? "\nVer la caja: " . route('cajas.show', $caja) : '');
        $tienda = (int) TiendaActual::id();
        DB::afterCommit(function () use ($tienda, $texto) {
            try {
                self::avisarDueno($tienda, $texto);
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }

    // Solo en producción: el sitio de pruebas tiene copia de los datos y no debe escribirle a clientes reales
    private static function avisarDueno(int $tienda, string $texto): void
    {
        if (!$tienda || !app()->environment('production') || !Schema::hasTable('lpchat_usuarios')) return;
        $bot = LpChatVendedora::bot();
        if (!$bot) return;
        $duenos = User::where('tienda_id', $tienda)->where('es_superadmin', false)->role('dueno')->orderBy('id')->limit(3)->get();
        foreach ($duenos as $d) {
            if ((int) $d->id === (int) Auth::id()) continue;
            $u = lpchatCuentaController::cuentaDeUsuarioWeb($d);
            if (LpChat::bloqueado($bot->id, $u->id)) continue;
            $cid = LpChat::abrirDirecto($bot, $u, 'contacto');
            LpChat::enviar(DB::table('lpchat_chats')->where('id', $cid)->first(), $bot, $texto);
        }
    }

    // Fuente de la campanita (App\Support\Notificaciones)
    public static function notificaciones(User $u): array
    {
        if (!TiendaActual::id() || !self::encargado($u) || !Schema::hasTable('caja_eventos')) return [];
        $lista = [];
        $filas = CajaEvento::with(['user:id,name', 'caja:id,user_id', 'caja.user:id,name'])
            ->where('created_at', '>=', now()->subDays(self::DIAS))->where('tipo', '<>', 'sin_cerrar')
            ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', '<>', $u->id))
            ->latest('id')->limit(30)->get();
        foreach ($filas as $e) {
            [$icono, $color, $prioridad, $titulo] = self::TIPOS[$e->tipo] ?? ['fa-vault', 'azul', 4, $e->tipo];
            $lista[] = [
                'clave' => 'caja-ev-' . $e->id, 'icono' => $icono, 'color' => $color, 'prioridad' => $prioridad,
                'texto' => '<b>' . e($titulo) . '</b>: ' . e($e->caja?->user->name ?? $e->user->name ?? 'Un cajero')
                    . ($e->valor !== null ? ' · <b>' . e(dinero(abs($e->valor))) . '</b>' : '')
                    . ($e->detalle ? '. <span class="lp-noti-tienda">' . e($e->detalle) . '</span>' : ''),
                'cuando' => ucfirst($e->created_at->locale('es')->diffForHumans()),
                'fecha' => $e->created_at->format('Y-m-d H:i'),
                'url' => $e->caja_id ? route('cajas.show', $e->caja_id) : route('egresos.index'),
            ];
        }
        foreach (Caja::with('user:id,name')->where('estado', 'abierta')->where('abierta_en', '<', now()->subDay())->latest('abierta_en')->limit(10)->get() as $c) {
            $lista[] = [
                'clave' => 'caja-abierta-' . $c->id, 'icono' => 'fa-lock-open', 'color' => 'amarillo', 'prioridad' => 2,
                'texto' => 'La caja de <b>' . e($c->user->name ?? 'un vendedor') . '</b> lleva abierta desde el ' . $c->abierta_en->format('d/m/Y h:i a') . '. Ciérrela para hacer el cuadre.',
                'cuando' => ucfirst($c->abierta_en->locale('es')->diffForHumans()),
                'fecha' => $c->abierta_en->format('Y-m-d H:i'),
                'url' => route('cajas.show', $c->id),
            ];
        }
        return $lista;
    }
}
