<?php

namespace App\Support;

use App\Models\PagoExterno;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * 2026-11-30 (Jhoset): centro de pagos con Wompi para los otros sistemas (por ahora NES).
 * La cuenta Wompi es una sola (compartida con LocalPro y PFN), por eso las llaves viven aquí y NES no necesita tenerlas.
 *
 * Flujo:
 *  1. NES pide el pago servidor a servidor (POST /api/pagos-externos/nes, cuerpo JSON firmado con LPCHAT_SECRETO_NES
 *     en el encabezado X-LPChat-Firma) y recibe la URL del checkout de Wompi.
 *  2. La persona paga. Se confirma por el que llegue primero: al volver (/pagos-externos/retorno), el aviso de Wompi
 *     (llega a PFN, que reenvía NES-… a /webhooks/wompi) o wompi:conciliar cada 10 minutos.
 *  3. Al aprobarse, LocalPro le avisa a NES (POST {volver del origen}/api/lp/pago, firmado). Si NES no contesta,
 *     se reintenta en cada conciliación; NES también puede preguntar el estado (POST /api/pagos-externos/nes/estado).
 * Lo que falle queda en Admin → Fallas, módulo pagos.
 */
class PagosExternos
{
    public const MINIMO = 1500; // Wompi no recibe menos de $1.500

    /** Prefijo de referencia por sistema. */
    public const PREFIJOS = ['nes' => 'NES-'];

    public static function secreto(string $origen): ?string
    {
        return config('lpchat.origenes.'.$origen.'.secreto') ?: null;
    }

    public static function firmaValida(string $origen, string $cuerpo, ?string $firma): bool
    {
        $s = self::secreto($origen);

        return $s && $firma && hash_equals(hash_hmac('sha256', $cuerpo, $s), $firma);
    }

    public static function esExterna(string $referencia): bool
    {
        foreach (self::PREFIJOS as $p) {
            if (str_starts_with($referencia, $p)) {
                return true;
            }
        }

        return false;
    }

    public static function crear(string $origen, array $d): PagoExterno
    {
        $tipo = Str::slug($d['tipo'], '_');

        return PagoExterno::create([
            'origen' => $origen,
            'referencia' => self::PREFIJOS[$origen].Str::upper(Str::limit($tipo, 12, '')).'-'.now()->format('ymdHis').'-'.Str::upper(Str::random(5)),
            'tipo' => $tipo,
            'concepto' => Str::limit($d['concepto'], 155, ''),
            'ref_origen' => $d['ref_origen'] ?? null,
            'usuario_origen' => $d['usuario'] ?? null,
            'monto' => (int) $d['monto'],
            'email' => $d['email'] ?? null,
            'nombre' => $d['nombre'] ?? null,
            'telefono' => $d['telefono'] ?? null,
            'volver' => $d['volver'] ?? null,
            'datos' => $d['datos'] ?? null,
        ]);
    }

    public static function urlCheckout(PagoExterno $p): string
    {
        $c = $p->centavos;
        $q = [
            'public-key' => config('services.wompi.public_key'),
            'currency' => 'COP',
            'amount-in-cents' => $c,
            'reference' => $p->referencia,
            'signature:integrity' => Wompi::firma($p->referencia, $c),
            'redirect-url' => route('pagosExternos.retorno', ['ref' => $p->referencia]),
        ];
        if ($p->email && filter_var($p->email, FILTER_VALIDATE_EMAIL)) {
            $q['customer-data:email'] = $p->email;
        }
        if ($p->nombre) {
            $q['customer-data:full-name'] = mb_substr($p->nombre, 0, 60);
        }
        $tel = preg_replace('/\D/', '', (string) $p->telefono);
        if (strlen($tel) === 12 && str_starts_with($tel, '57')) {
            $tel = substr($tel, 2);
        }
        if (strlen($tel) === 10) {
            $q['customer-data:phone-number'] = $tel;
            $q['customer-data:phone-number-prefix'] = '+57';
        }

        return 'https://checkout.wompi.co/p/?'.http_build_query($q);
    }

    /**
     * 2026-12-19 (Jhoset): a dónde se manda a la persona. Con llave Bre-B puesta va a la página de pago de LocalPro
     * (Bre-B sin comisión o Wompi); sin llave, directo a Wompi como siempre.
     */
    public static function urlPago(PagoExterno $p): string
    {
        if (BreB::activo()) {
            return url(\Illuminate\Support\Facades\URL::signedRoute('pagoDirecto.show', ['ref' => $p->referencia], now()->addDays(3), false));
        }

        return self::urlCheckout($p);
    }

    /** Bre-B: el súper admin vio la plata en la cuenta y aprueba. Se entrega igual que un pago de Wompi. */
    public static function aprobarManual(PagoExterno $p, int $porId): PagoExterno
    {
        $p = DB::transaction(function () use ($p, $porId) {
            $p = PagoExterno::whereKey($p->id)->lockForUpdate()->first();
            if ($p->estado !== 'aprobado') {
                $p->forceFill(['estado' => 'aprobado', 'aprobado_at' => now(), 'medio' => 'BREB', 'revisado_por' => $porId, 'nota' => 'Bre-B aprobado a mano'])->save();
            }

            return $p;
        });
        if (! $p->notificado_at) {
            self::avisar($p);
        }

        return $p;
    }

    public static function rechazarManual(PagoExterno $p, int $porId, string $motivo): PagoExterno
    {
        if ($p->estado === 'pendiente') {
            $p->forceFill(['estado' => 'rechazado', 'revisado_por' => $porId, 'nota' => mb_substr('Bre-B: '.$motivo, 0, 250)])->save();
            self::avisar($p);
        }

        return $p;
    }

    /** Aplica una transacción de Wompi a su pago externo. Devuelve el pago (o null si no es nuestro). */
    public static function procesar(array $tx): ?PagoExterno
    {
        $ref = (string) ($tx['reference'] ?? '');
        if ($ref === '' || ! self::esExterna($ref) || ! PagoExterno::where('referencia', $ref)->exists()) {
            return null;
        }
        $pago = DB::transaction(function () use ($tx, $ref) {
            $p = PagoExterno::where('referencia', $ref)->lockForUpdate()->first();
            if ($p->estado === 'aprobado') {
                return $p;
            }
            $estado = (string) ($tx['status'] ?? '');
            $montoOk = (int) ($tx['amount_in_cents'] ?? 0) === $p->centavos && ($tx['currency'] ?? 'COP') === 'COP';
            $p->forceFill(['respuesta' => $tx, 'wompi_id' => $tx['id'] ?? $p->wompi_id, 'medio' => $tx['payment_method_type'] ?? $p->medio]);
            if ($estado === 'APPROVED' && ! $montoOk) {
                $p->forceFill(['estado' => 'rechazado', 'nota' => 'Monto no coincide'])->save();
                FallaPago::registrar('Pago de '.strtoupper($p->origen).' aprobado en Wompi pero el valor no coincide: no se entregó. Revisar a mano.', null, [
                    'referencia' => $p->referencia, 'valor' => Moneda::formato($p->monto, 'COP'),
                    'cobrado' => Moneda::formato(((int) ($tx['amount_in_cents'] ?? 0)) / 100, 'COP'), 'negocio' => $p->nombre.' · '.$p->concepto,
                ]);
            } elseif ($estado === 'APPROVED') {
                $p->forceFill(['estado' => 'aprobado', 'aprobado_at' => now()])->save();
            } elseif (in_array($estado, ['DECLINED', 'VOIDED', 'ERROR'], true)) {
                $p->forceFill(['estado' => 'rechazado', 'nota' => 'Wompi: '.$estado])->save();
            } else {
                $p->save();
            }

            return $p;
        });
        if (in_array($pago->estado, ['aprobado', 'rechazado'], true) && ! $pago->notificado_at) {
            self::avisar($pago);
        }

        return $pago;
    }

    /** Le avisa al otro sistema el resultado (aprobado o rechazado). */
    public static function avisar(PagoExterno $p): bool
    {
        $base = rtrim((string) config('lpchat.origenes.'.$p->origen.'.volver'), '/');
        $s = self::secreto($p->origen);
        if ($base === '' || ! $s) {
            return false;
        }
        $cuerpo = json_encode(self::datosAviso($p), JSON_UNESCAPED_UNICODE);
        try {
            $r = Http::timeout(15)->withHeaders(['X-LPChat-Firma' => hash_hmac('sha256', $cuerpo, $s), 'Accept' => 'application/json'])
                ->withBody($cuerpo, 'application/json')->post($base.'/api/lp/pago');
            $ok = $r->successful() && $r->json('ok');
        } catch (\Throwable $e) {
            report($e);
            $ok = false;
        }
        $p->forceFill(['intentos_aviso' => $p->intentos_aviso + 1] + ($ok ? ['notificado_at' => now()] : []))->save();
        if (! $ok && $p->estado === 'aprobado' && $p->intentos_aviso === 3) {
            FallaPago::registrar('Pago de '.strtoupper($p->origen).' aprobado en Wompi pero '.strtoupper($p->origen).' no confirmó que lo recibió (3 intentos). Revisar que se haya entregado.', null, [
                'referencia' => $p->referencia, 'valor' => Moneda::formato($p->monto, 'COP'), 'negocio' => trim($p->nombre.' · '.$p->concepto, ' ·'),
            ]);
        }
        if (! $ok) {
            Log::warning('PagosExternos: el sistema no recibió el aviso', ['ref' => $p->referencia]);
        }

        return $ok;
    }

    public static function datosAviso(PagoExterno $p): array
    {
        return [
            'referencia' => $p->referencia, 'estado' => $p->estado, 'tipo' => $p->tipo, 'ref_origen' => $p->ref_origen,
            'usuario' => $p->usuario_origen, 'monto' => (int) $p->monto, 'medio' => $p->medio, 'wompi_id' => $p->wompi_id,
            'aprobado_at' => optional($p->aprobado_at)->toIso8601String(), 'ts' => time(),
        ];
    }

    /** Pregunta a Wompi por un pago pendiente (requiere la llave privada). */
    public static function revisar(PagoExterno $p): PagoExterno
    {
        if ($p->estado === 'pendiente' && ($tx = Wompi::porReferencia($p->referencia))) {
            return self::procesar($tx) ?? $p;
        }

        return $p;
    }

    /** Para wompi:conciliar: pendientes de los últimos 3 días y avisos que no llegaron. */
    public static function conciliar(int $max = 100): int
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('pagos_externos')) {
            return 0;
        }
        $n = 0;
        PagoExterno::where('estado', 'pendiente')->where('created_at', '>=', now()->subDays(3))
            ->where('created_at', '<=', now()->subMinutes(2))->latest('id')->limit($max)->get()
            ->each(function ($p) use (&$n) {
                $antes = $p->estado;
                $p = self::revisar($p);
                if ($antes === 'pendiente' && $p->estado === 'aprobado') {
                    $n++;
                    FallaPago::registrar('Pago de '.strtoupper($p->origen).' aprobado en Wompi que no se había entregado: la persona no volvió después de pagar y el aviso de Wompi no llegó. Se entregó al revisar con Wompi.', null, [
                        'referencia' => $p->referencia, 'valor' => Moneda::formato($p->monto, 'COP'), 'negocio' => trim($p->nombre.' · '.$p->concepto, ' ·'),
                        'medio' => $p->medio, 'activado' => now()->format('d/m/Y H:i'),
                    ]);
                }
            });
        PagoExterno::whereIn('estado', ['aprobado', 'rechazado'])->whereNull('notificado_at')->where('intentos_aviso', '<', 50)
            ->where('created_at', '>=', now()->subDays(7))->limit($max)->get()->each(fn ($p) => self::avisar($p));

        return $n;
    }
}
