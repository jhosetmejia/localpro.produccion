@extends('layouts.app')

@section('title','Permisos del vendedor')

@push('css')
<style>
    .perm-grupo { border: 1px solid #e5e7eb; border-radius: 12px; padding: 14px 16px; height: 100%; background: #fff; }
    .perm-grupo h6 { font-weight: 700; display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
    .perm-grupo .form-check { margin-bottom: 6px; }
    .perm-grupo .form-check-label { cursor: pointer; }
    .perm-base { font-size: .9rem; color: #555; }
    #perm-estado { position: fixed; left: 50%; bottom: 22px; transform: translateX(-50%); z-index: 1080; background: #0b0d0c; color: #fff; border-radius: 999px; padding: 10px 18px; font-weight: 700; font-size: .92rem; box-shadow: 0 8px 24px rgba(0,0,0,.25); display: none; }
    #perm-estado.ok { background: #16a34a; } #perm-estado.mal { background: #dc2626; }
</style>
@endpush

@section('content')
@include('layouts.partials.alert')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Permisos de {{ $user->name }}</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Usuarios</a></li>
        <li class="breadcrumb-item active">Permisos</li>
    </ol>

    <div class="alert alert-light border perm-base">
        <i class="fa-solid fa-cash-register me-1"></i>
        Como vendedor ya puede: vender en caja, ver productos y existencias, ver y crear clientes.
        Marque abajo lo que quiera que <strong>además</strong> pueda hacer. Nunca podrá manejar usuarios, los datos del negocio ni el plan.
    </div>

    {{-- 2026-12-07: se guarda solo al tocar cada interruptor (antes había que bajar a "Guardar permisos" y al recargar
         el navegador mostraba prendidos los que no se habían guardado). autocomplete=off: al recargar se ve lo guardado. --}}
    <form action="{{ route('users.permisos.guardar', ['user' => $user]) }}" method="post" id="form-permisos" autocomplete="off">
        @method('PUT')
        @csrf

        @if (empty($grupos))
            <div class="alert alert-warning">No hay permisos extra para asignar.</div>
        @else
        <div class="row g-3">
            @foreach ($grupos as $grupo => $permisos)
            <div class="col-md-6 col-xl-4">
                <div class="perm-grupo" data-grupo>
                    <h6>
                        <span>{{ $grupo }}</span>
                        <span class="form-check form-switch m-0" title="Marcar todo">
                            <input class="form-check-input" type="checkbox" data-todo autocomplete="off">
                        </span>
                    </h6>
                    @foreach ($permisos as $p => $txt)
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="permisos[]" value="{{ $p }}" id="p-{{ $p }}" autocomplete="off"
                            @checked(in_array($p, old('permisos', $actuales)))>
                        <label class="form-check-label" for="p-{{ $p }}">{{ $txt }}</label>
                    </div>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>
        @endif

        <div class="d-flex gap-2 justify-content-center my-4">
            <a href="{{ route('users.index') }}" class="btn btn-secondary">Volver</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i>Guardar permisos</button>
        </div>
        <p class="text-center text-muted small">Los cambios se guardan solos al tocar cada interruptor. El vendedor los ve al recargar su panel.</p>
    </form>
    <div id="perm-estado"></div>
</div>
@endsection

@push('js')
<script>
(function () {
    const form = document.getElementById('form-permisos'), estado = document.getElementById('perm-estado');
    if (!form) return;
    let timer = null, ocultar = null, enCurso = null;
    function aviso(txt, cls) {
        estado.textContent = txt; estado.className = cls || ''; estado.style.display = 'block';
        clearTimeout(ocultar); if (cls) ocultar = setTimeout(() => { estado.style.display = 'none'; }, 2200);
    }
    function guardar() {
        clearTimeout(timer);
        timer = setTimeout(function () {
            aviso('Guardando…');
            if (enCurso) enCurso.abort();
            enCurso = new AbortController();
            fetch(form.action, { method: 'POST', body: new FormData(form), signal: enCurso.signal,
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(r => r.ok ? r.json() : Promise.reject(r.status))
                .then(d => {
                    // Lo que el sistema agregó solo (p. ej. "Ver categorías" si puede crearlas) se marca también
                    (d.permisos || []).forEach(p => { const el = document.getElementById('p-' + p); if (el) el.checked = true; });
                    document.querySelectorAll('[data-grupo]').forEach(g => { const t = g.querySelector('[data-todo]'); t.checked = [...g.querySelectorAll('input[name="permisos[]"]')].every(i => i.checked); });
                    aviso('✓ ' + (d.msg || 'Guardado'), 'ok');
                })
                .catch(e => { if (e && e.name === 'AbortError') return; aviso('No se pudo guardar. Revise la conexión y toque de nuevo.', 'mal'); });
        }, 350);
    }
    document.querySelectorAll('[data-grupo]').forEach(function (g) {
        const todo = g.querySelector('[data-todo]');
        const items = g.querySelectorAll('input[name="permisos[]"]');
        const refrescar = () => { todo.checked = [...items].every(i => i.checked); };
        todo.addEventListener('change', () => { items.forEach(i => i.checked = todo.checked); guardar(); });
        items.forEach(i => i.addEventListener('change', () => { refrescar(); guardar(); }));
        refrescar();
    });
    // Si el navegador restauró interruptores al recargar, se vuelve a lo guardado de verdad
    window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
})();
</script>
@endpush
