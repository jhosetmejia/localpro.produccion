<?php

namespace App\Support;

use App\Models\Ajuste;
use App\Models\PagoSuscripcion;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 2026-12-19 (Jhoset): Bre-B con OnePay para los pagos grandes (planes de LocalPro de $220.000–$250.000).
 * OnePay cobra fijo por Bre-B ($2.200 + IVA) y Wompi 2,65 % + $700: desde ~$57.000 sale más barato OnePay.
 * Lo pequeño sigue por Wompi. Confirmación automática: webhook firmado de OnePay (charge.paid) + revisión cada 5 min.
 *
 * Llaves en Admin → Planes y cobros (se guardan cifradas). La llave sk_test_… = modo de prueba (no mueve plata).
 * API: https://api.onepay.la/v1, Authorization: Bearer <llave>. Cobro Bre-B: POST /charges/bre-b (monto en pesos).
 * Webhook: header x-webhook-token (token del panel) + header Signature = HMAC-SHA256 del body crudo con el secreto whsec_….
 */
class OnePay
{
    public const API = 'https://api.onepay.la/v1';

    public const UMBRAL_DEFECTO = 57000;

    private static function secreto(string $clave): string
    {
        try {
            $v = (string) Ajuste::valor($clave, '');

            return $v === '' ? '' : Crypt::decryptString($v);
        } catch (\Throwable $e) {
            return '';
        }
    }

    public static function llave(): string
    {
        return self::secreto('onepay_llave');
    }

    public static function activo(): bool
    {
        return self::llave() !== '';
    }

    public static function esPruebas(): bool
    {
        return str_starts_with(self::llave(), 'sk_test');
    }

    /** Desde este valor (en pesos) el plan se ofrece por Bre-B con OnePay. */
    public static function umbral(): int
    {
        try {
            return max(1000, (int) (Ajuste::valor('onepay_umbral', self::UMBRAL_DEFECTO) ?: self::UMBRAL_DEFECTO));
        } catch (\Throwable $e) {
            return self::UMBRAL_DEFECTO;
        }
    }

    /** ¿Este pago va por Bre-B? Solo pesos colombianos y desde el umbral. */
    public static function aplica(float $pesos, string $moneda = 'COP'): bool
    {
        // Con llave de PRUEBA solo lo ve el súper admin (para probar en producción sin que los clientes vean un QR de prueba)
        if (self::esPruebas() && ! (auth()->check() && auth()->user()->es_superadmin)) {
            return false;
        }

        return self::activo() && $moneda === Moneda::COP && $pesos >= self::umbral();
    }

    private static function http()
    {
        return Http::timeout(20)->acceptJson()->withToken(self::llave());
    }

    /** Crea el cobro Bre-B (QR + llave de un solo uso) y lo deja guardado en el pago. Lanza \RuntimeException con mensaje para la persona. */
    public static function crearCobro(PagoSuscripcion $pago, string $titulo): array
    {
        // Con llave de prueba el pago queda marcado como prueba: no genera comisiones, referidos ni cuenta como ingreso
        if (self::esPruebas() && ! $pago->es_prueba) {
            $pago->forceFill(['referencia' => PagoSuscripcion::PREFIJO_PRUEBA.$pago->referencia])->save();
        }
        $pesos = (int) round(Wompi::pesos($pago));
        try {
            $r = self::http()->withHeaders(['x-idempotency' => $pago->referencia])->post(self::API.'/charges/bre-b', [
                'amount' => $pesos,
                'title' => mb_substr($titulo, 0, 60),
                'description' => 'LocalPro · '.$pago->referencia,
                'external_id' => $pago->referencia,
                'expires_in' => 60,
            ]);
        } catch (\Throwable $e) {
            report($e);
            throw new \RuntimeException('No pudimos generar el código de pago. Intente de nuevo en un momento o pague con tarjeta o PSE.');
        }
        $d = (array) $r->json();
        if (! $r->successful() || empty($d['id'])) {
            Log::warning('OnePay: no creó el cobro', ['ref' => $pago->referencia, 'status' => $r->status(), 'resp' => mb_substr($r->body(), 0, 500)]);
            FallaPago::registrar('OnePay no pudo crear un cobro Bre-B (HTTP '.$r->status().'). Si dice 401, revisar la llave de OnePay en Planes y cobros.', $pago, ['respuesta' => mb_substr($r->body(), 0, 200)]);
            throw new \RuntimeException('No pudimos generar el código de pago. Intente de nuevo en un momento o pague con tarjeta o PSE.');
        }
        $pago->forceFill([
            'onepay_id' => (string) $d['id'], 'metodo' => 'breb',
            'respuesta' => ['onepay' => array_intersect_key($d, array_flip(['id', 'status', 'amount', 'expires_at', 'is_test', 'key', 'qr']))],
        ])->save();

        return $d;
    }

    /** Consulta el cobro en OnePay. */
    public static function cobro(string $id): ?array
    {
        if (! self::activo() || $id === '') {
            return null;
        }
        try {
            $r = self::http()->get(self::API.'/charges/'.rawurlencode($id));

            return $r->successful() ? (array) ($r->json('data') ?: $r->json()) : null;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /** ¿El valor cobrado corresponde al pago? OnePay crea en pesos y en algunos avisos manda centavos: se aceptan ambos. */
    private static function montoOk(PagoSuscripcion $pago, $monto): bool
    {
        $pesos = (int) round(Wompi::pesos($pago));
        $m = (int) round((float) $monto);

        return $m === $pesos || $m === $pesos * 100;
    }

    /** Aplica el estado del cobro de OnePay al pago (idempotente). */
    public static function aplicar(PagoSuscripcion $pago, array $c): PagoSuscripcion
    {
        // OnePay documenta paid/failed para Bre-B y succeeded/declined para los demás cargos: se aceptan los dos nombres
        $estado = ['succeeded' => 'paid', 'declined' => 'failed'][$c['status'] ?? ''] ?? (string) ($c['status'] ?? '');
        if (! in_array($estado, ['paid', 'failed'], true)) {
            return $pago;
        }

        return DB::transaction(function () use ($pago, $c, $estado) {
            $pago = PagoSuscripcion::whereKey($pago->id)->lockForUpdate()->first();
            // Un pago que entró tarde (ya se había dado por vencido) también vale: la plata sí llegó
            $tarde = $estado === 'paid' && $pago->estado === 'rechazado' && $pago->onepay_id;
            if ($pago->estado !== 'pendiente' && ! $tarde) {
                return $pago;
            }
            // Con la llave real, un cobro de prueba nunca activa un plan
            if ($estado === 'paid' && ! empty($c['is_test']) && ! self::esPruebas()) {
                Log::warning('OnePay: cobro de prueba ignorado', ['ref' => $pago->referencia]);

                return $pago;
            }
            if ($estado === 'failed') {
                $pago->update(['estado' => 'rechazado', 'nota' => mb_substr(trim(($pago->nota ? $pago->nota.' · ' : '').'Bre-B: el código venció sin pago'), 0, 250)]);

                return $pago->fresh();
            }
            if (! self::montoOk($pago, $c['amount'] ?? 0)) {
                Log::warning('OnePay: monto no coincide', ['ref' => $pago->referencia, 'amount' => $c['amount'] ?? null]);
                FallaPago::registrar('Pago Bre-B (OnePay) recibido pero el valor no coincide con el del plan: NO se activó. Revisar y activarlo a mano.', $pago, ['cobrado' => (string) ($c['amount_label'] ?? $c['amount'] ?? '')]);

                return $pago;
            }
            $pago->update(['nota' => mb_substr(trim(($pago->nota ? $pago->nota.' · ' : '').'Bre-B OnePay '.($c['id'] ?? '').(! empty($c['is_test']) ? ' (PRUEBA)' : '')), 0, 250)]);
            $pago->aprobar();

            return $pago->fresh();
        });
    }

    /** Pregunta a OnePay por un pago pendiente y lo aplica. */
    public static function revisar(PagoSuscripcion $pago): PagoSuscripcion
    {
        if ($pago->estado === 'pendiente' && $pago->onepay_id && ($c = self::cobro($pago->onepay_id))) {
            return self::aplicar($pago, $c);
        }

        return $pago;
    }

    /** Para el cron: pendientes Bre-B de los últimos 2 días. */
    public static function conciliar(int $max = 50): int
    {
        if (! self::activo() || ! \Illuminate\Support\Facades\Schema::hasColumn('pagos_suscripcion', 'onepay_id')) {
            return 0;
        }
        $n = 0;
        PagoSuscripcion::where('estado', 'pendiente')->whereNotNull('onepay_id')->where('created_at', '>=', now()->subDays(2))
            ->latest('id')->limit($max)->get()->each(function ($p) use (&$n) {
                if (self::revisar($p)->estado === 'aprobado') {
                    $n++;
                }
            });

        return $n;
    }

    /** Verifica el aviso (webhook) de OnePay: token + firma HMAC-SHA256 del cuerpo crudo. */
    public static function avisoValido(string $cuerpo, ?string $token, ?string $firma): bool
    {
        $tk = self::secreto('onepay_webhook_token');
        $sec = self::secreto('onepay_webhook_secreto');
        if ($tk === '' || $sec === '' || ! $token || ! $firma) {
            return false;
        }

        return hash_equals($tk, $token) && hash_equals(hash_hmac('sha256', $cuerpo, $sec), strtolower(trim($firma)));
    }

    public static function guardarSecreto(string $clave, string $valor): void
    {
        Ajuste::guardar($clave, $valor === '' ? '' : Crypt::encryptString($valor));
    }

    public static function tiene(string $clave): bool
    {
        return self::secreto($clave) !== '';
    }
}
