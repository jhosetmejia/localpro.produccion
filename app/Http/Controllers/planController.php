<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\PagoSuscripcion;
use App\Models\Plan;
use App\Support\TiendaActual;
use App\Support\Wompi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// "Mi plan": el dueño ve su plan, cuándo vence y paga (Wompi o por WhatsApp con LocalPro)
class planController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:editar-negocio')->except('index', 'vencido');
    }

    public function index()
    {
        Wompi::revisarTienda(TiendaActual::tienda());
        $tienda = TiendaActual::tienda()->refresh()->load('plan');
        return view('plan.index', [
            'tienda' => $tienda,
            'planes' => Plan::paraTienda($tienda, false),
            'pagos' => PagoSuscripcion::with('plan')->where('tienda_id', $tienda->id)->latest()->limit(12)->get(),
            'wompi' => self::wompiActivo(),
            'soporte' => Ajuste::valor('soporte_whatsapp'),
        ]);
    }

    // Pantalla completa al terminar la prueba (o vencer el plan): pagar mensual o anual, y fecha en que se borra la información
    public function vencido(Request $request)
    {
        // Pagó con Wompi y no volvió (PSE): se confirma antes de mostrar el bloqueo
        if (Wompi::revisarTienda(TiendaActual::tienda())) {
            return redirect()->route('plan.pagos')->with('success', '¡Pago aprobado! Su plan quedó activo. Aquí tiene su comprobante de pago.');
        }
        $tienda = TiendaActual::tienda()->load('plan');
        // LocalPro gratis: si un emprendedor invitado ya cumplió los pasos, se suma el mes y se desbloquea
        $rm = \App\Support\ReferidosMes::revisar($tienda);
        if ($rm['nuevos']) {
            $tienda->refresh()->load('plan');
            if (!$tienda->plan_vencido) {
                return redirect()->route('panel')->with('success', '🎉 ¡Ganó ' . $rm['nuevos'] . ' ' . ($rm['nuevos'] === 1 ? 'mes gratis' : 'meses gratis') . ' de LocalPro por invitar emprendedores! Su cuenta ya está activa hasta el ' . $tienda->plan_vence->format('d/m/Y') . '.');
            }
        }
        if (!$tienda->plan_vencido) {
            return redirect()->route('panel');
        }
        $user = Auth::user();
        $puedePagar = $user->can('editar-negocio');
        if ($puedePagar) {
            \App\Support\AvisosPlan::registrarVisto($tienda, $user, $request->ip());
        }
        $esPrueba = \App\Support\AvisosPlan::esPrueba($tienda);
        return view('plan.vencido', [
            'tienda' => $tienda,
            'planes' => Plan::paraTienda($tienda),
            'esPrueba' => $esPrueba,
            'fechaBorrado' => $tienda->datos_depurados ? null : \App\Support\AvisosPlan::fechaBorrado($tienda),
            'puedePagar' => $puedePagar,
            'wompi' => self::wompiActivo(),
            'soporte' => preg_replace('/\D/', '', (string) Ajuste::valor('soporte_whatsapp')),
            'rm' => $rm,
            // El plan que venció era el mes gratis ganado por invitar
            'mesGanado' => \Illuminate\Support\Facades\Schema::hasTable('referido_meses')
                && \Illuminate\Support\Facades\DB::table('referido_meses')->where('tienda_id', $tienda->id)->whereDate('vence_nuevo', $tienda->plan_vence)->exists(),
        ]);
    }

    // Facturación del plan: suscripción actual, historial de pagos con su comprobante, datos de facturación y medios de pago
    public function pagos()
    {
        $tienda = TiendaActual::tienda()->load('plan');
        $pagos = PagoSuscripcion::with('plan')->where('tienda_id', $tienda->id)
            ->where('referencia', 'not like', PagoSuscripcion::PREFIJO_PRUEBA . '%')
            ->latest()->paginate(20);
        $aprobados = PagoSuscripcion::where('tienda_id', $tienda->id)->where('estado', 'aprobado')
            ->where('referencia', 'not like', PagoSuscripcion::PREFIJO_PRUEBA . '%');
        return view('plan.pagos', [
            'tienda' => $tienda,
            'pagos' => $pagos,
            'ultimo' => (clone $aprobados)->dePlan()->latest('periodo_hasta')->first(),
            // En la moneda en que paga el negocio (pesos, o dólares en Venezuela)
            'totalPagado' => (clone $aprobados)->get()->sum(fn ($p) => ($p->moneda ?: 'COP') === $tienda->moneda_cobro ? (float) $p->monto : ($tienda->moneda_cobro === 'COP' ? $p->monto_cop : (float) $p->monto)),
            'numPagos' => (clone $aprobados)->count(),
            'soporte' => preg_replace('/\D/', '', (string) Ajuste::valor('soporte_whatsapp')),
            'wompi' => self::wompiActivo(),
        ]);
    }

    // Datos que salen en los comprobantes de pago del plan (a nombre de quién)
    public function datosFacturacion(Request $request)
    {
        $tienda = TiendaActual::tienda();
        $datos = $request->validate([
            'razon_social' => 'nullable|string|max:120',
            'nit' => 'nullable|string|max:30',
            'dv' => 'nullable|digits:1',
            'direccion' => 'nullable|string|max:120',
            'ciudad' => 'nullable|string|max:80',
            'email_facturacion' => 'nullable|email|max:120',
        ], [], [
            'razon_social' => 'razón social', 'nit' => 'NIT o cédula', 'dv' => 'dígito de verificación',
            'direccion' => 'dirección', 'ciudad' => 'ciudad', 'email_facturacion' => 'correo para comprobantes',
        ]);
        $tienda->forceFill($datos)->save();
        return redirect()->route('plan.pagos')->with('success', 'Datos de facturación guardados. Así salen en sus comprobantes de pago.');
    }

    public function pagar(Request $request, Plan $plan)
    {
        abort_unless($plan->activo && !$plan->es_gratis, 404);
        $tienda = TiendaActual::tienda();
        abort_unless($plan->sirvePara($tienda), 404);
        $donar = \App\Support\Donacion::activa() && $request->boolean('donar') ? \App\Support\Donacion::monto() : 0;

        $breb = $request->boolean('breb') && \App\Support\OnePay::activo();
        if (!$breb && !self::wompiActivo()) {
            $tel = preg_replace('/\D/', '', (string) Ajuste::valor('soporte_whatsapp'));
            $m = $tienda->moneda_cobro;
            $msg = "Hola LocalPro, quiero pagar el plan {$plan->nombre} (" . \App\Support\Moneda::formato($plan->precioEn($m), $m, true) . ") para la tienda {$tienda->nombre} (#{$tienda->id}).";
            if ($donar) $msg .= ' Y quiero donar ' . \App\Support\Moneda::formato($donar, 'COP', true) . ' para los niños en diciembre.';
            return $tel
                ? redirect()->away('https://wa.me/' . $tel . '?text=' . rawurlencode($msg))
                : back()->withErrors('El pago en línea aún no está disponible. Comuníquese con LocalPro.');
        }

        $pago = pagarController::crearPago($tienda, $plan, Auth::id(), 'Pagado por ' . Auth::user()->name . ' desde Mi plan', $donar);
        if ((float) $pago->monto <= 0) {
            // Todo lo cubre el saldo por referidos: se activa sin pasar por Wompi
            $pago->aprobar();
            return redirect()->route('plan.index')->with('success', '🎁 ¡Su plan ' . $plan->nombre . ' quedó activo con su saldo por referidos! Vence el ' . optional($pago->fresh()->periodo_hasta)->format('d/m/Y') . '.');
        }
        // 2026-12-19: Bre-B con OnePay (comisión fija) para los pagos grandes
        if ($breb && \App\Support\OnePay::aplica(Wompi::pesos($pago), (string) $pago->moneda)) {
            return onepayController::iniciar($pago);
        }
        if (!self::wompiActivo()) {
            $pago->update(['estado' => 'rechazado', 'nota' => 'Sin medio de pago disponible']);
            return back()->withErrors('El pago en línea aún no está disponible. Comuníquese con LocalPro.');
        }
        $url = Wompi::urlCheckout($pago, route('plan.retorno', ['ref' => $pago->referencia]), Auth::user()->email, Auth::user()->name, $tienda->telefono);

        return redirect()->away($url);
    }

    // Ampliar productos: va directo a pagar el paquete (pago único). Al aprobarse, el límite sube solo
    public function ampliar()
    {
        $tienda = TiendaActual::tienda();
        $uso = TiendaActual::uso('productos');
        if (!$uso || $uso['gratis'] || $tienda->plan_vencido) {
            return redirect()->route('plan.index')->withErrors('Para ampliar sus productos primero active un plan.');
        }
        if (!self::wompiActivo() || \App\Support\AmpliarProductos::precioPara($tienda) <= 0) {
            return redirect()->route('plan.index')->withErrors('El pago en línea no está disponible en este momento. Intente más tarde.');
        }
        $pago = \App\Support\AmpliarProductos::crearPago($tienda, Auth::id(), 'Pagado por ' . Auth::user()->name . ' desde Mi plan');

        return redirect()->away(Wompi::urlCheckout($pago, route('plan.retorno', ['ref' => $pago->referencia]), Auth::user()->email, Auth::user()->name, $tienda->telefono));
    }

    // Wompi devuelve al cliente aquí con ?id=<transacción>: se confirma de una vez (el aviso de Wompi y la conciliación son respaldo)
    public function retorno(Request $request)
    {
        $tienda = TiendaActual::tienda();
        $pago = PagoSuscripcion::where('tienda_id', $tienda->id)->where('referencia', (string) $request->query('ref'))->first();
        if ($pago && $pago->estado !== 'aprobado' && ($id = $request->query('id'))) {
            $tx = Wompi::transaccion((string) $id);
            if ($tx && ($tx['reference'] ?? '') === $pago->referencia) {
                $pago = Wompi::procesar($tx) ?? $pago;
            }
        }
        $r = redirect()->route('plan.index');
        if ($pago?->es_ampliacion && $pago->estado !== 'rechazado') {
            return $r->with('success', $pago->estado === 'aprobado'
                ? '¡Pago aprobado! Ya tiene ' . $pago->concepto . '. Es un pago único: no se le vuelve a cobrar.'
                : 'Su pago está en proceso. Los ' . $pago->concepto . ' se suman solos apenas Wompi lo confirme (normalmente en pocos minutos).');
        }
        return match ($pago?->estado) {
            'aprobado' => $r->with('success', '¡Pago aprobado! Su plan ' . ($pago->plan->nombre ?? '') . ' quedó activo hasta el ' . optional($pago->periodo_hasta)->format('d/m/Y') . '. El comprobante de pago (para su contador) está abajo, en el historial de pagos.' . ($pago->donacion ? ' 🎁 ¡Gracias por su donación para los niños de Pasto! Lo invitaremos a la entrega en diciembre.' : '')),
            'rechazado' => $r->withErrors('El pago no fue aprobado. Puede intentarlo de nuevo con otro medio de pago.'),
            default => $r->with('success', 'Su pago está en proceso. El plan se activa apenas Wompi lo confirme (normalmente en pocos minutos).'),
        };
    }

    public static function wompiActivo(): bool
    {
        return Wompi::activo();
    }

    // El dueño ya vio el aviso de que cambió su tiempo de prueba gratis
    public function avisoPruebaVisto()
    {
        \App\Support\TiendaActual::tienda()?->forceFill(['aviso_prueba' => null])->save();
        return back();
    }
}
