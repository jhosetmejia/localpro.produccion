@extends('layouts.app')

@section('title', 'Abrir caja')

@section('content')
<div class="lp-dash" style="max-width:560px;margin:0 auto">
    @include('layouts.partials.lp-flash')
    <div class="lp-box text-center" style="padding:2.2rem">
        <div class="mx-auto mb-3" style="width:72px;height:72px;border-radius:22px;background:var(--lp-grad);display:grid;place-items:center;font-size:1.8rem;color:#0b0d0c"><i class="fa-solid fa-cash-register"></i></div>
        <h1 style="font-size:2rem">Abrir caja</h1>
        <p class="text-muted">Cuente el dinero con el que empieza el turno (la base) y escríbalo aquí.</p>
        <form method="post" action="{{ route('cajas.guardarApertura') }}" class="text-start mt-3">
            @csrf
            <label class="form-label">Base de caja (efectivo inicial)</label>
            <div class="input-group mb-3">
                <span class="input-group-text fw-bold" style="border-radius:12px 0 0 12px">{{ moneda()['simbolo'] }}</span>
                <input data-dinero type="number" name="monto_inicial" min="0" step="{{ paso_dinero() }}" class="form-control form-control-lg fw-bold" value="{{ old('monto_inicial', $recibe ? '' : ($ultima?->deja_en_caja !== null ? (float) $ultima->deja_en_caja : 0)) }}" required autofocus>
            </div>
            <div class="d-flex gap-2 flex-wrap mb-3">
                @foreach (moneda()['decimales'] ? [20, 50, 100, 200] : [50000, 100000, 200000, 300000] as $b)
                <button type="button" class="btn btn-sm btn-info" onclick="this.form.monto_inicial.value={{ $b }}">@pesos($b)</button>
                @endforeach
            </div>
            @if ($recibe)
            <div class="mb-3 p-2 px-3 small fw-bold" style="background:#fff5d6;color:#8a6400;border-radius:14px">
                <div class="mb-2"><i class="fa-solid fa-circle-info me-1"></i>¿Con qué plata empieza? Cuéntela y toque la que tiene. Si hay otra cantidad, escríbala y diga en la nota por qué.</div>
                <button type="button" class="btn btn-sm btn-dark w-100 mb-1" onclick="this.form.monto_inicial.value={{ (float) $recibe->deja_en_caja }}">Recibo el cajón de {{ $recibe->user->name ?? 'otro vendedor' }}: @pesos($recibe->deja_en_caja)</button>
                @if ($ultima?->deja_en_caja !== null)
                <button type="button" class="btn btn-sm btn-light w-100" onclick="this.form.monto_inicial.value={{ (float) $ultima->deja_en_caja }}">Lo que dejé en mi último cierre: @pesos($ultima->deja_en_caja)</button>
                @endif
            </div>
            @elseif ($ultima?->deja_en_caja !== null)
            <div class="mb-3 p-2 px-3 small fw-bold" style="background:#fff5d6;color:#8a6400;border-radius:14px"><i class="fa-solid fa-circle-info me-1"></i>En su último cierre quedaron @pesos($ultima->deja_en_caja) en el cajón. Si hoy hay otra cantidad, escriba en la nota por qué.</div>
            @endif
            <label class="form-label">Nota</label>
            <input name="nota_apertura" class="form-control mb-4" maxlength="255" value="{{ old('nota_apertura') }}" placeholder="Ej: Turno mañana">
            <button class="btn btn-primary btn-lg w-100"><i class="fa-solid fa-lock-open me-1"></i>Abrir caja e ir al POS</button>
        </form>
        @if ($ultima)
        <p class="text-muted small mt-3 mb-0">Último cierre: {{ $ultima->cerrada_en?->format('d/m/Y h:i a') }} · contó @pesos($ultima->efectivo_contado)</p>
        @endif
    </div>
</div>
@endsection
