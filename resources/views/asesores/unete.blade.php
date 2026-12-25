<!DOCTYPE html>
<html lang="es">
<head>
    @include('layouts.partials.landing-head')
    <meta name="robots" content="noindex">
    <title>Únete como asesor — LocalPro</title>
    <style>
        .in{width:100%;padding:.85rem 1rem;border-radius:14px;border:2px solid var(--line);background:#fafdfb;font:inherit;font-weight:600;color:var(--ink)}
        select.in{appearance:auto}
        .in:focus{outline:none;border-color:var(--green);box-shadow:0 0 0 5px rgba(47,209,90,.18)}
        .dos{display:grid;grid-template-columns:1fr 1fr;gap:12px}
        @media (max-width:480px){.dos{grid-template-columns:1fr}}
        .listo{text-align:center;padding:10px 0}
        .seguro{display:flex;gap:10px;align-items:flex-start;background:#e8f8ec;color:#11702f;border-radius:14px;padding:.75rem .9rem;font-weight:600;font-size:.9rem;margin:-.2rem 0 1rem}
        .seguro i{margin-top:3px}
        .listo .ico{width:72px;height:72px;border-radius:22px;background:var(--grad);display:grid;place-items:center;font-size:1.8rem;margin:0 auto 1rem}
    </style>
</head>
<body>
<div class="auth">
    <aside class="auth-side">
        <a href="{{ url('/') }}" class="brand"><span class="brand-mark">L</span>LocalPro</a>
        <div>
            <h2 class="serif">Gana con LocalPro <em>desde tu celular</em>.</h2>
            <p>{{ $invita->id ? $invita->nombre . ' te invita a su equipo de asesores.' : 'LocalPro te invita a su equipo de asesores.' }} Inscribe negocios, gana comisión por cada uno y cada año cuando renuevan.</p>
            <ul class="auth-list">
                <li><span><i class="fa-solid fa-check"></i></span> Sin inversión: trabajo independiente por comisión, sin sueldo fijo</li>
                <li><span><i class="fa-solid fa-check"></i></span> Tu propio panel, enlace y comisiones</li>
                <li><span><i class="fa-solid fa-check"></i></span> Prueba básica corta, gratis y en línea</li>
                <li><span><i class="fa-solid fa-check"></i></span> Puedes crecer a líder</li>
            </ul>
        </div>
        <small>© {{ date('Y') }} LocalProo · Todos los derechos reservados</small>
    </aside>

    <main class="auth-main">
        <div class="auth-card rise" style="width:min(480px,100%)">
            @if ($enviado)
                <div class="listo">
                    <div class="ico">🎉</div>
                    <h1 class="serif" style="font-size:2rem">¡Listo, {{ strtok($enviado, ' ') }}!</h1>
                    <p class="sub">Tu solicitud le llegó a <b>{{ $invita->nombre }}</b>. Apenas te apruebe podrás entrar con tu correo y clave.</p>
                    <a href="{{ route('login') }}" class="btn btn-amber btn-block">Ir a ingresar</a>
                </div>
            @else
            <h1 class="serif" style="font-size:2.2rem">Únete como asesor</h1>
            <p class="sub">Te invita <b>{{ $invita->nombre }}</b>{{ $invita->id ? ' (' . $invita->cargo_nombre . ')' : '' }}. Llena tus datos, mira 4 lecciones cortas (unos 10 minutos) y presenta una prueba fácil. Si la pasas, quedas activo de una vez.</p>
            <div class="seguro"><i class="fa-solid fa-shield-halved"></i><span>Aquí <b>no</b> te pedimos cédula ni cuentas bancarias. Eso lo llenas después en tu perfil, solo si decides trabajar con nosotros.</span></div>

            @if ($errors->any())<div class="alert">{{ $errors->first() }}</div>@endif

            <form method="post" novalidate>
                @csrf
                <div class="field"><label>Nombre completo</label><input class="in" name="name" value="{{ old('name', session('aspirante_datos.name')) }}" maxlength="80" required autocomplete="name"></div>
                <div class="field"><label>Celular (WhatsApp)</label><input class="in" name="telefono" value="{{ old('telefono', session('aspirante_datos.telefono')) }}" maxlength="20" inputmode="tel" required autocomplete="tel" placeholder="Ej: 300 123 4567"></div>
                @include('layouts.partials.ubicacion', ['pais' => $invita->pais ?: 'CO', 'departamento' => $invita->departamento, 'ciudad' => $invita->ciudad, 'clase' => 'in', 'envoltura' => 'field', 'etiqueta' => ''])
                <div class="field"><label>¿Tienes experiencia en ventas?</label>
                    <select class="in" name="experiencia" required>
                        <option value="">Elige una opción…</option>
                        @foreach (\App\Models\Asesor::EXPERIENCIA as $k => $t)<option value="{{ $k }}" @selected(old('experiencia') === $k)>{{ $t }}</option>@endforeach
                    </select>
                </div>
                <div class="field"><label>Correo (para entrar)</label><input class="in" type="email" name="email" value="{{ old('email') }}" maxlength="120" required autocomplete="email"></div>
                {{-- 2026-12-25: la clave una sola vez (el ojito deja verla) y la zona recogida, para que inscribirse sea corto --}}
                <div class="field"><label>Clave (mínimo 8 caracteres)</label><input class="in" type="password" name="password" minlength="8" required autocomplete="new-password"></div>
                <details @if (old('zona', $invita->zona)) open @endif style="margin:0 0 .9rem">
                    <summary style="cursor:pointer;font-weight:700;padding:.6rem 0">Agregar mi zona o comuna (opcional)</summary>
                    <div class="field"><label>Zona / comuna donde trabajarías <span style="font-weight:500;opacity:.7">(opcional)</span></label><input class="in" name="zona" value="{{ old('zona', $invita->zona) }}" maxlength="60" placeholder="Ej: Comuna 10"></div>
                </details>
                <p style="font-size:.85rem;color:#6b7570;margin:.2rem 0 .8rem">Es una actividad independiente por comisión, sin salario fijo ni contrato laboral. Al inscribirte aceptas las <a href="{{ route('legal.terminos') }}" target="_blank" rel="noopener" style="font-weight:800">condiciones de uso</a> y la <a href="{{ route('legal.privacidad') }}" target="_blank" rel="noopener" style="font-weight:800">política de privacidad</a>.</p>
                <button class="btn btn-amber btn-block" type="submit" style="margin-top:.4rem">Inscribirme y presentar la prueba <i class="fa-solid fa-arrow-right"></i></button>
            </form>
            @endif
        </div>
    </main>
</div>
@include('layouts.partials.lp-ui')
</body>
</html>
