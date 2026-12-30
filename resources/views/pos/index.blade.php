<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
@include('layouts.partials.pwa')
@include('layouts.partials.lp-ui')
<title>POS · {{ $negocio->nombre }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous" defer></script>
<style>
:root{--g:linear-gradient(135deg,#a6f34a 0%,#2fd15a 45%,#16b34a 100%);--g2:#16b34a;--lime:#a6f34a;--k:#0b0d0c;--ink:#151a17;--bg:#f4f8f5;--line:#e3efe5;--mut:#5b665e;--gold:#ffcc33;--pink:#ff5d8f}
*{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%;height:100dvh}
body{font-family:'Plus Jakarta Sans',system-ui,sans-serif;background:var(--bg);color:var(--ink);-webkit-font-smoothing:antialiased;overflow:hidden;width:100%;max-width:100vw}
button{font:inherit;cursor:pointer;border:0;background:none;color:inherit}
input{font:inherit}
.app{display:grid;grid-template-rows:calc(64px + env(safe-area-inset-top)) 1fr;height:100vh;height:100dvh}
/* Barra superior */
.top{display:flex;align-items:center;gap:14px;padding:env(safe-area-inset-top) 18px 0;background:var(--k);color:#fff}
.mbar{display:none}
.cx{display:none}
.brand{display:flex;align-items:center;gap:.55rem;font-weight:800;letter-spacing:.06em}
.mk{width:30px;height:30px;position:relative;flex:none}
.mk::before,.mk::after{content:"";position:absolute;width:17px;height:17px;border-radius:5px;transform:rotate(45deg);top:6px}
.mk::before{left:2px;background:var(--g2)}.mk::after{left:11px;background:var(--lime);mix-blend-mode:screen}
.pill{background:#1a201c;border-radius:999px;padding:.4rem .8rem;font-size:.8rem;font-weight:700;color:#cfd8d2;display:flex;gap:.45rem;align-items:center;white-space:nowrap}
.pill i{color:var(--lime)}
.top .sp{flex:1}
.tbtn{background:#1a201c;color:#fff;border-radius:12px;height:40px;padding:0 .9rem;font-weight:700;font-size:.85rem;display:flex;align-items:center;gap:.45rem;text-decoration:none;white-space:nowrap}
.tbtn:hover{background:#252c27}
.tbtn.red{color:#ff9fbd}
/* Cuerpo */
.main{display:grid;grid-template-columns:minmax(0,1fr) 400px;min-height:0;min-width:0}
.main>*,.cat,.search{min-width:0}
.top{min-width:0;overflow:hidden}
.top .pill{min-width:0;overflow:hidden;text-overflow:ellipsis}
.cat{display:flex;flex-direction:column;min-height:0;padding:18px}
.search{position:relative;margin-bottom:14px}
.search input{width:100%;min-width:0;text-overflow:ellipsis;height:56px;border-radius:18px;border:2px solid var(--line);background:#fff;padding:0 56px 0 52px;font-size:1.05rem;font-weight:600;outline:none;transition:border-color .15s,box-shadow .15s}
.search input:focus{border-color:#2fd15a;box-shadow:0 0 0 5px rgba(47,209,90,.15)}
.search .ic{position:absolute;left:18px;top:50%;transform:translateY(-50%);color:#93a097;font-size:1.1rem}
.search .scan{position:absolute;right:10px;top:50%;transform:translateY(-50%);background:var(--k,#0b0d0c);width:42px;height:38px;border-radius:12px;display:grid;place-items:center;color:#a6f34a;border:0;cursor:pointer;font-size:1rem}
.grid{flex:1;overflow:auto;display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:12px;align-content:start;padding-bottom:90px}
.card{background:#fff;border:1.5px solid var(--line);border-radius:20px;padding:12px;text-align:left;transition:transform .15s,box-shadow .15s,border-color .15s;display:flex;flex-direction:column;gap:8px;position:relative}
.card:hover{transform:translateY(-3px);border-color:#bfeccb;box-shadow:0 18px 30px -22px rgba(22,179,74,.9)}
.card:active{transform:scale(.97)}
.card.off{opacity:.45}
.thumb{aspect-ratio:1/1;border-radius:14px;background:var(--bg);display:grid;place-items:center;overflow:hidden;font-weight:800;font-size:2rem;color:var(--g2)}
.thumb img{width:100%;height:100%;object-fit:contain;background:#fff}
.card b{font-size:.92rem;line-height:1.25;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.card .row{display:flex;justify-content:space-between;align-items:center;gap:6px}
.price{font-weight:800}
.stk{font-size:.72rem;font-weight:800;border-radius:999px;padding:.15rem .5rem;background:#e8f8ec;color:#11702f}
.stk.low{background:#fff5d6;color:#8a6400}.stk.zero{background:#ffe9f3;color:#b0206a}
.empty{grid-column:1/-1;text-align:center;color:var(--mut);padding:50px 10px;font-weight:600}
.empty i{font-size:2.4rem;color:#bfeccb;display:block;margin-bottom:10px}
/* Carrito */
.cart{background:#fff;border-left:1.5px solid var(--line);display:flex;flex-direction:column;min-height:0}
.ch{padding:16px 18px;display:flex;justify-content:space-between;align-items:center;border-bottom:1.5px solid var(--line)}
.ch h2{font-size:1.1rem;font-weight:800}
.ch button{color:var(--mut);font-weight:700;font-size:.82rem}
.ch > div{display:flex;align-items:center;gap:6px}
.items{flex:1;overflow:auto;padding:6px 14px}
.it{display:flex;gap:10px;align-items:center;padding:10px 4px;border-bottom:1px dashed var(--line);animation:pop .25s ease}
@keyframes pop{from{opacity:0;transform:translateX(10px)}}
.it .t{flex:1;min-width:0}
.it .t b{display:block;font-size:.9rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.it .t small{color:var(--mut);font-weight:600;font-size:.78rem}
.qty{display:flex;align-items:center;background:var(--bg);border-radius:12px}
.qty button{width:32px;height:32px;font-weight:800;font-size:1rem}
.qty span{min-width:22px;text-align:center;font-weight:800}
.it .s{font-weight:800;min-width:76px;text-align:right}
.rm{color:#c4cdc7;width:26px}
.rm:hover{color:var(--pink)}
.cempty{text-align:center;color:var(--mut);padding:40px 16px;font-weight:600}
.cempty i{font-size:2.6rem;color:#d7eedd;display:block;margin-bottom:10px}
.cf{padding:14px 18px 18px;border-top:1.5px solid var(--line);display:flex;flex-direction:column;gap:10px}
.line{display:flex;justify-content:space-between;align-items:center;color:var(--mut);font-weight:600;font-size:.92rem}
.line input{width:120px;text-align:right;border:1.5px solid var(--line);border-radius:10px;padding:.35rem .6rem;font-weight:700}
.cli{display:block}
.cli-busca{display:flex;gap:8px}
.cli-busca input{flex:1}
.cli-busca.pide input{border-color:#ff5d8f;animation:sacude .35s}
@keyframes sacude{25%{transform:translateX(-5px)}75%{transform:translateX(5px)}}
.cli-nuevo{flex:none;border:1.5px solid #c9efd2;background:#f2fbf3;color:#11702f;border-radius:12px;padding:0 .8rem;font-weight:800;font-size:.85rem;white-space:nowrap}
.cli input{border:1.5px solid var(--line);border-radius:12px;padding:.55rem .7rem;font-weight:600;font-size:.88rem;min-width:0}
.cli input:focus,.line input:focus{outline:none;border-color:#2fd15a}
.cli{position:relative}
.cli-res{position:absolute;left:0;right:0;bottom:calc(100% + 6px);background:#fff;border:1.5px solid var(--line);border-radius:14px;box-shadow:0 20px 40px -20px rgba(0,0,0,.35);overflow:hidden;display:none;z-index:5}
.cli-res button{display:block;width:100%;text-align:left;padding:.6rem .8rem;border-bottom:1px solid var(--line);font-size:.86rem}
.cli-res button:hover{background:#f2fbf3}
.cli-res small{color:var(--mut);display:block;font-size:.75rem}
.cli-sel{display:none;justify-content:space-between;align-items:center;background:#f2fbf3;border:1.5px solid #c9efd2;border-radius:12px;padding:.45rem .7rem;font-weight:700;font-size:.86rem;color:#11702f}
.credit{margin-top:10px;width:100%;border:2px dashed var(--line);border-radius:14px;padding:.6rem;font-weight:800;color:var(--g2)}
.total{display:flex;justify-content:space-between;align-items:baseline;font-weight:800}
.bs-tot{display:none;justify-content:space-between;align-items:center;gap:8px;font-weight:800;color:#11702f;background:#f2fbf3;border:1.5px solid #c9efd2;border-radius:12px;padding:.4rem .7rem;font-size:.95rem}
body.bs .bs-tot{display:flex}
.bs-tasa{border:0;background:#fff;border-radius:999px;padding:.2rem .6rem;font-size:.75rem;font-weight:800;color:#11702f;box-shadow:inset 0 0 0 1.5px #c9efd2;white-space:nowrap}
.bs-tasa.vieja{color:#8a5a00;box-shadow:inset 0 0 0 1.5px #f5d98a;background:#fff8e6}
.prow .bsx{font-size:.72rem;color:var(--mut);display:block;font-weight:700}
.sum .bsl{font-size:.85rem;color:#9fe3b0;font-weight:700}
.total span:last-child{font-size:2rem;letter-spacing:-.03em}
.pay{height:62px;border-radius:18px;background:var(--g);color:var(--k);font-weight:800;font-size:1.15rem;display:flex;align-items:center;justify-content:center;gap:.6rem;box-shadow:0 16px 30px -14px rgba(47,209,90,.95);transition:transform .15s,filter .15s}
.pay:hover{filter:brightness(1.05);transform:translateY(-1px)}
.pay:disabled{opacity:.4;box-shadow:none;cursor:not-allowed;transform:none}
kbd{background:rgba(0,0,0,.12);border-radius:6px;padding:.05rem .35rem;font-size:.7rem;font-family:inherit}
/* Modales */
.ov{position:fixed;inset:0;background:rgba(11,13,12,.55);backdrop-filter:blur(4px);display:none;align-items:center;justify-content:center;z-index:50;padding:calc(16px + env(safe-area-inset-top)) 16px calc(16px + env(safe-area-inset-bottom))}
.ov.on{display:flex}
.md{background:#fff;border-radius:28px;width:min(560px,100%);max-height:100%;overflow:auto;padding:22px;animation:up .22s cubic-bezier(.2,.8,.2,1)}
@keyframes up{from{opacity:0;transform:translateY(20px) scale(.98)}}
.mh{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:14px}
.mh h3{font-size:1.25rem;font-weight:800;line-height:1.2}
.mh small{color:var(--mut);font-weight:600}
.x{width:38px;height:38px;border-radius:12px;background:var(--bg);flex:none;font-size:1.1rem}
.lbl{font-size:.75rem;font-weight:800;text-transform:uppercase;letter-spacing:.08em;color:var(--mut);margin:12px 0 8px}
.chips{display:flex;flex-wrap:wrap;gap:8px}
.chip{border:2px solid var(--line);border-radius:14px;padding:.6rem .85rem;font-weight:800;min-width:64px;text-align:center;background:#fff;transition:all .12s}
.chip small{display:block;font-size:.7rem;font-weight:700;color:var(--mut)}
.chip:hover{border-color:#2fd15a}
.chip.sel{background:var(--k);border-color:var(--k);color:#fff}
.chip.sel small{color:var(--lime)}
.chip:disabled{opacity:.35;text-decoration:line-through;cursor:not-allowed}
.mbtn{width:100%;height:56px;border-radius:16px;background:var(--g);color:var(--k);font-weight:800;font-size:1.05rem;margin-top:18px}
.mbtn:disabled{opacity:.4}
.mbtn.dark{background:var(--k);color:#fff}
.mbtn.wa{background:#25d366;color:#fff}
.methods{display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:8px}
.mt{border:2px solid var(--line);border-radius:16px;padding:.8rem .6rem;font-weight:800;font-size:.9rem;display:flex;flex-direction:column;align-items:center;gap:.35rem;background:#fff}
.mt i{font-size:1.2rem;color:var(--g2)}
.mt.sel{border-color:#2fd15a;background:#f2fbf3;box-shadow:0 0 0 4px rgba(47,209,90,.15)}
.prow{display:flex;gap:8px;align-items:center;margin-top:8px;background:var(--bg);border-radius:14px;padding:8px 10px}
.prow b{flex:1;font-size:.9rem}
.prow input{width:150px;text-align:right;border:1.5px solid var(--line);border-radius:10px;padding:.5rem .6rem;font-weight:800;font-size:1rem}
.prow input:focus{outline:none;border-color:#2fd15a}
.quick{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
.quick button{background:#e8f8ec;color:#11702f;border-radius:999px;padding:.35rem .75rem;font-weight:800;font-size:.82rem}
.sum{margin-top:14px;border-radius:18px;background:var(--k);color:#fff;padding:14px 16px;display:grid;gap:6px}
.sum div{display:flex;justify-content:space-between;font-weight:700}
.sum .big{font-size:1.4rem;color:var(--lime)}
.sum .warn{color:#ff9fbd}
.sum .cli-l{font-size:.85rem;color:#cfd8d2;font-weight:600}
.sum .cli-l span:last-child{text-align:right;max-width:65%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
#pOk{position:sticky;bottom:0;z-index:2;box-shadow:0 0 0 10px #fff}
.err{background:#ffe9f3;color:#9b1c5a;border-radius:14px;padding:.7rem .9rem;font-weight:700;font-size:.9rem;margin-top:12px;display:none}
.ok{text-align:center}
.ok .badge{width:84px;height:84px;border-radius:26px;background:var(--g);display:grid;place-items:center;margin:4px auto 14px;font-size:2.2rem;color:var(--k);animation:bounce .5s cubic-bezier(.2,1.6,.4,1)}
@keyframes bounce{from{transform:scale(.3)}}
.ok h3{font-size:1.6rem;font-weight:800}
.ok .chg{font-size:2.6rem;font-weight:800;letter-spacing:-.03em;margin:6px 0}
.ok p{color:var(--mut);font-weight:600}
.wa-in{display:flex;gap:8px;margin-top:14px}
.wa-in input{flex:1;border:2px solid var(--line);border-radius:14px;padding:.7rem .9rem;font-weight:700}
.toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%) translateY(120px);background:var(--k);color:#fff;border-radius:16px;padding:.8rem 1.1rem;font-weight:700;z-index:60;transition:transform .25s;display:flex;gap:.5rem;align-items:center;max-width:92vw}
.toast.on{transform:translateX(-50%) translateY(0)}
.toast .ti{width:24px;height:24px;border-radius:50%;background:var(--lime);color:var(--k);display:grid;place-items:center;font-size:.8rem;flex:none}
.toast.bad{background:#9b1c5a}
.toast.bad .ti{background:#fff;color:#9b1c5a}
.cart.bump{animation:bump .4s ease}
@keyframes bump{0%{transform:scale(1)}35%{transform:scale(1.02)}100%{transform:scale(1)}}
.fcli{display:grid;gap:10px}
.fcli label{display:flex;flex-direction:column;gap:4px;font-weight:700;font-size:.82rem;color:var(--mut)}
.fcli input{border:1.5px solid var(--line);border-radius:12px;padding:.7rem .8rem;font-weight:600;font-size:1rem;color:var(--ink)}
.fcli input:focus{outline:none;border-color:#2fd15a}
.vya{color:#0a8a3c;font-weight:700;font-size:.85rem;min-height:1.1em;margin:.2rem 0 .4rem}
/* Celular / tablet vertical: todo en una sola pantalla que baja (buscador, venta y productos) */
@media (max-width:900px){
  body{overflow:auto;overflow-x:hidden}
  html,body{height:auto;min-height:100%}
  .app{height:auto;min-height:100dvh;grid-template-rows:auto 1fr;align-content:start}
  .top{min-height:calc(64px + env(safe-area-inset-top))}
  .main{display:flex;flex-direction:column;padding:12px 12px calc(24px + env(safe-area-inset-bottom));gap:12px}
  .cat{display:contents}
  .search{order:1;margin:0;position:sticky;top:8px;z-index:20}
  .search input{height:52px;font-size:.98rem;padding:0 50px 0 46px;box-shadow:0 10px 24px -18px rgba(0,0,0,.4)}
  .cart{order:2;position:static;border:1.5px solid var(--line);border-radius:22px;overflow:visible}
  .grid{order:3;overflow:visible;padding-bottom:0;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:10px}
  .ch{padding:12px 14px}
  .items{flex:none;overflow:visible;padding:2px 10px}
  .cempty{padding:14px;font-size:.9rem}
  .cempty i{display:inline;font-size:1.1rem;margin:0 .35rem 0 0}
  .cf{padding:12px 14px 14px}
  body:not(.hay) .cf .line,body:not(.hay) .cf .total{display:none}
  .total span:last-child{font-size:1.7rem}
  .pay{height:58px}
  .cli-res{bottom:auto;top:calc(100% + 6px)}
  .ov{align-items:flex-start;padding-top:calc(76px + env(safe-area-inset-top));backdrop-filter:none}
  .ov .md{max-height:calc(100% - 90px)}
  #ovPay .md{padding:16px 16px 14px}
  #ovPay .mh{margin-bottom:6px}
  #ovPay .mh small{display:none}
  #ovPay .lbl{margin:6px 0}
  .methods{grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}
  .mt{padding:.5rem .25rem;font-size:.78rem;border-radius:12px;gap:.2rem;text-align:center;line-height:1.15}
  .mt i,.mt svg{font-size:1rem}
  .prow input{width:130px}
  .credit{padding:.45rem;font-size:.85rem;margin-top:8px}
  .sum{margin-top:10px;padding:10px 14px;gap:4px}
  .sum .big{font-size:1.25rem}
  #pOk{margin-top:12px}
  .card{transition:none}
  .card:hover{transform:none;box-shadow:none}
  .toast{top:calc(74px + env(safe-area-inset-top));bottom:auto;transform:translateX(-50%) translateY(-160px);width:max-content;max-width:calc(100vw - 24px);font-size:.92rem}
  .toast.on{transform:translateX(-50%) translateY(0)}
  .top .pill{flex:0 1 auto}
  .top .pill.hide-m{display:none}
  .top{gap:8px;padding:env(safe-area-inset-top) 10px 0}
  .brand span:last-child{display:none}
  .tbtn{flex:none;flex-direction:column;gap:2px;height:48px;padding:0 .55rem;font-size:.66rem;justify-content:center}
  .tbtn span{display:block;line-height:1}
}
.fe-sw{display:flex;gap:10px;align-items:flex-start;background:#f2fbf3;border:1.5px solid #bfeccb;border-radius:14px;padding:10px 12px;margin:10px 0 0;cursor:pointer;font-size:.88rem}
.fe-sw input{width:20px;height:20px;accent-color:#16b34a;flex:none;margin-top:2px}.fe-sw b{display:block}.fe-sw small{color:#5b665e;font-weight:600}
.fe-sw.on{cursor:default}.fe-sw.on i{color:#16b34a;margin-top:3px}
</style>
</head>
<body>
<div class="app">
    <header class="top">
        <div class="brand"><span class="mk"></span><span>LOCALPRO</span></div>
        <div class="pill hide-m"><i class="fa-solid fa-store"></i>{{ $negocio->nombre }}</div>
        <div class="pill"><i class="fa-solid fa-cash-register"></i>Caja #{{ $caja->id }}</div>
        <div class="pill hide-m"><i class="fa-solid fa-user"></i>{{ auth()->user()->name }}</div>
        <div class="sp"></div>
        <a class="tbtn" href="{{ route('cajas.show', $caja) }}" title="Ver las ventas de mi turno"><i class="fa-solid fa-receipt"></i><span>Mi turno</span></a>
        <a class="tbtn" href="{{ route('cajas.cerrar') }}" title="Cerrar caja y hacer el cuadre"><i class="fa-solid fa-lock"></i><span>Cerrar caja</span></a>
        <a class="tbtn" href="{{ route('panel') }}" title="Volver al panel"><i class="fa-solid fa-house"></i><span>Panel</span></a>
    </header>

    <div class="main">
        <section class="cat">
            <div class="search">
                <i class="fa-solid fa-magnifying-glass ic"></i>
                <input id="q" type="search" placeholder="Buscar {{ \App\Models\Tienda::palabraProducto() }} o escanear el código con la cámara 📷…" autocomplete="off" autofocus>
                <button type="button" class="scan" data-escanear="q" data-continuo data-titulo="Escanee las prendas que va a vender" title="Escanear con la cámara del celular"><i class="fa-solid fa-camera"></i></button>
                <script src="{{ asset('js/escaner.js') }}?v=1"></script>
            </div>
            <div class="grid" id="grid"></div>
        </section>

        <aside class="cart" id="cart">
            <div class="ch"><h2><i class="fa-solid fa-bag-shopping me-1" style="color:#16b34a"></i> Venta actual</h2><div><button id="clear">Vaciar</button></div></div>
            @if ($pedido)<div style="margin:.4rem .8rem 0;background:#fef3c7;color:#92400e;border-radius:12px;padding:.5rem .7rem;font-weight:800;font-size:.85rem"><i class="fa-solid fa-receipt me-1"></i>Cobrando pedido {{ $pedido['titulo'] }} · <a href="{{ $pedido['volver'] }}" style="color:inherit">volver</a></div>@endif
            @if ($cotizacion)<div style="margin:.4rem .8rem 0;background:#e8f8ec;color:#11702f;border-radius:12px;padding:.5rem .7rem;font-weight:800;font-size:.85rem"><i class="fa-solid fa-file-signature me-1"></i>Cotización {{ $cotizacion['numero'] }} · <a href="{{ $cotizacion['volver'] }}" style="color:inherit">volver</a>
                @if ($cotizacion['avisos'])<div style="color:#8a6400;font-weight:700;margin-top:.3rem">Revise: {{ implode(' · ', $cotizacion['avisos']) }}</div>@endif</div>@endif
            <div class="items" id="items"></div>
            <div class="cf">
                <div class="line"><span>Subtotal</span><b id="sub">$0</b></div>
                <div class="line"><span>Descuento</span><input id="desc" data-dinero type="number" min="0" step="{{ paso_dinero() }}" placeholder="0" inputmode="decimal"></div>
                <div class="cli">
                    <div class="cli-sel" id="cliSel"><span id="cliSelTxt"></span><button type="button" id="cliQuitar" aria-label="Quitar cliente">&times;</button></div>
                    <div class="cli-busca" id="cliBusca">
                        <input id="cn" placeholder="Cliente: nombre, cédula o WhatsApp" maxlength="80" autocomplete="off">
                        <button type="button" class="cli-nuevo" id="cliNuevo"><i class="fa-solid fa-user-plus"></i> Nuevo</button>
                    </div>
                    <input type="hidden" id="ct">
                    <div class="cli-res" id="cliRes"></div>
                </div>
                <div class="total"><span>Total</span><span id="tot">$0</span></div>
                <div class="bs-tot"><span id="totBs">Bs 0</span><button type="button" class="bs-tasa" id="tasaBtn">Tasa</button></div>
                <button class="pay" id="payBtn" disabled><i class="fa-solid fa-money-bill-wave"></i> Cobrar <kbd>F2</kbd></button>
            </div>
        </aside>
    </div>
</div>


<!-- Elegir talla y color -->
<div class="ov" id="ovVar">
    <div class="md">
        <div class="mh"><div><h3 id="vNom"></h3><small id="vInfo"></small></div><button class="x" data-close>&times;</button></div>
        <div id="vTallasW"><div class="lbl">Talla</div><div class="chips" id="vTallas"></div></div>
        <div id="vColoresW"><div class="lbl">Color</div><div class="chips" id="vColores"></div></div>
        <div class="vya" id="vYa"></div>
        <button class="mbtn" id="vAdd" disabled>Agregar a la venta</button>
    </div>
</div>

<!-- Cliente nuevo -->
<div class="ov" id="ovCli">
    <div class="md">
        <div class="mh"><div><h3>Cliente nuevo</h3><small>Queda guardado para las próximas ventas</small></div><button class="x" data-close>&times;</button></div>
        <div class="fcli">
            <label>Nombre completo *<input id="ncNom" maxlength="80" autocomplete="off"></label>
            <label>Cédula<input id="ncDoc" maxlength="20" inputmode="numeric" autocomplete="off"></label>
            <label>WhatsApp<input id="ncTel" maxlength="20" inputmode="tel" autocomplete="off"></label>
            <label>Dirección<input id="ncDir" maxlength="80" autocomplete="off"></label>
        </div>
        <div class="err" id="ncErr"></div>
        <button class="mbtn" id="ncOk">Guardar cliente</button>
    </div>
</div>

<!-- Actualizar datos del cliente (pide solo lo que falta) -->
<div class="ov" id="ovAct">
    <div class="md">
        <div class="mh"><div><h3>Actualizar datos</h3><small id="actQuien"></small></div><button class="x" data-close>&times;</button></div>
        <p style="color:#5b665e;font-weight:600;font-size:.88rem;margin:0 0 .6rem">Pídale al cliente lo que falta: así le envía la factura, le avisa de mercancía nueva y lo tiene completo.</p>
        <div class="fcli">
            <label data-f="documento">Cédula<input id="actDoc" maxlength="20" inputmode="numeric" autocomplete="off"></label>
            <label data-f="telefono">WhatsApp<input id="actTel" maxlength="20" inputmode="tel" autocomplete="off"></label>
            <label data-f="email">Correo<input id="actMail" maxlength="120" inputmode="email" autocomplete="off"></label>
            <label data-f="direccion">Dirección<input id="actDir" maxlength="80" autocomplete="off"></label>
        </div>
        <div class="err" id="actErr"></div>
        <button class="mbtn" id="actOk">Guardar datos</button>
        <button class="mbtn dark" id="actLuego" style="margin-top:8px" data-close>Ahora no</button>
    </div>
</div>

<!-- Recordatorio: vender sin cliente -->
<div class="ov" id="ovSinCli">
    <div class="md" style="width:min(440px,100%)">
        <div class="mh"><div><h3 id="scTit">¿Vender sin cliente?</h3></div><button class="x" data-close>&times;</button></div>
        <p id="scTxt" style="color:var(--mut);font-weight:600;line-height:1.45"></p>
        <button class="mbtn" id="scAgregar"><i class="fa-solid fa-user-plus"></i> Agregar cliente</button>
        <button class="mbtn dark" id="scBuscar" style="margin-top:8px;display:none">Buscar cliente</button>
        <button class="mbtn dark" id="scSeguir" style="margin-top:8px">Seguir sin cliente</button>
    </div>
</div>

<!-- Cobrar -->
<div class="ov" id="ovPay">
    <div class="md">
        <div class="mh"><div><h3>Cobrar</h3><small>Puede combinar varios métodos de pago</small></div><button class="x" data-close>&times;</button></div>
        <div class="lbl">Método de pago</div>
        <div class="methods" id="methods"></div>
        <div id="prows"></div>
        <button type="button" class="credit" id="usarSaldo"><i class="fa-solid fa-ticket"></i> Usar saldo a favor (nota crédito)</button>
        @if ($fiado)
        <button type="button" class="credit" id="fiarBtn"><i class="fa-solid fa-hand-holding-dollar"></i> Fiar lo que falta (a crédito)</button>
        <div class="fcli" id="fiarW" style="display:none;margin-top:10px"><label>¿Cuándo paga lo que queda debiendo?
            <select id="fiarDias" data-nativo style="border:1.5px solid var(--line);border-radius:12px;padding:.7rem .8rem;font-weight:700;font-size:1rem;background:#fff;color:var(--ink)">
                <option value="8">En 8 días</option><option value="15">En 15 días</option><option value="30" selected>En 30 días</option><option value="60">En 60 días</option><option value="90">En 90 días</option><option value="0">Sin fecha</option>
            </select></label></div>
        @endif
        <div class="sum">
            <div class="cli-l"><span>Cliente</span><span id="pCli"></span></div>
            <div><span>Total a cobrar</span><span id="pTot">$0</span></div>
            <div class="bsl" id="pTotBsRow" style="display:none"><span>En bolívares</span><span id="pTotBs"></span></div>
            <div><span>Recibido</span><span id="pRec">$0</span></div>
            <div class="big" id="pChgRow"><span id="pChgLbl">Cambio</span><span id="pChg">$0</span></div>
            <div class="bsl" id="pChgBsRow" style="display:none"><span id="pChgBsLbl">o en bolívares</span><span id="pChgBs"></span></div>
        </div>
        @php $tFe = \App\Support\TiendaActual::tienda(); @endphp
        @if ($tFe?->fe_activa && \App\Support\Pro::tiene($tFe))
        <label class="fe-sw"><input type="checkbox" id="pFe"> <span><b>El cliente pide factura electrónica</b><small>Necesita cliente con cédula o NIT y correo. Le llega a su correo desde la DIAN.</small></span></label>
        @elseif ($tFe?->pos_electronico)
        <div class="fe-sw on"><i class="fa-solid fa-receipt"></i> <span><b>POS electrónico</b><small>Esta venta se reporta a la DIAN automáticamente.</small></span></div>
        @endif
        <div class="err" id="pErr"></div>
        <div class="fcli" id="pClaveW" style="display:none"><label>Clave del dueño para autorizar el descuento<input id="pClave" type="password" inputmode="numeric" maxlength="20" autocomplete="one-time-code"></label></div>
        <button class="mbtn" id="pOk">Confirmar venta <kbd>Enter</kbd></button>
    </div>
</div>

<!-- Venta lista -->
<div class="ov" id="ovOk">
    <div class="md ok">
        <div class="badge"><i class="fa-solid fa-check"></i></div>
        <h3>¡Venta registrada!</h3>
        <p id="okNum"></p>
        <div id="okChgW"><p style="margin-top:10px">Cambio a entregar</p><div class="chg" id="okChg"></div></div>
        <button class="mbtn dark" id="okPrint"><i class="fa-solid fa-print"></i> Imprimir tiquete</button>
        <div class="wa-in"><input id="okTel" placeholder="WhatsApp del cliente" inputmode="tel" maxlength="20"></div>
        <button class="mbtn wa" id="okWa" style="margin-top:8px"><i class="fa-brands fa-whatsapp"></i> Enviar factura por WhatsApp</button>
        <button class="mbtn" id="okNew">Nueva venta <kbd>Enter</kbd></button>
    </div>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"><b class="ti">✓</b><span></span></div>

<script>
(function () {
    var URL_BUSCAR = @json(route('pos.buscar')), URL_VENTA = @json(route('pos.store'));
    var URL_NUEVO = @json(route('productos.create'));
    var hayProductos = true;
    var URL_CLIENTES = @json(route('pos.clientes')), URL_SALDO = @json(route('pos.saldo'));
    var URL_CLIENTE_NUEVO = @json(route('pos.clientes.crear'));
    var URL_CLIENTE_DATOS = @json(url('/pos/clientes')) + '/';
    var CLIENTE_OBLIGATORIO = @json((bool) $negocio->cliente_obligatorio);
    var NEGOCIO = @json($negocio->nombre);
    var METODOS = @json($metodos);
    // Venezuela: precios en dólares; se cobra también en bolívares a la tasa del día
    var BS = @json($bs);
    var bsOn = function () { return !!(BS && BS.activo && BS.tasa > 0); };
    var enBs = function (m) { return !!(m && m.moneda === 'VES' && bsOn()); };
    var aBs = function (usd) { return Math.round((usd || 0) * BS.tasa * 100) / 100; };
    var fmtBs = function (n) { var r = Math.round((+n || 0) * 100) / 100, a = Math.abs(r), t = a.toFixed(2).split('.'); t[0] = t[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.'); return (r < 0 ? '-' : '') + 'Bs ' + t.join(','); };
    var metodo = function (id) { return METODOS.find(function (x) { return String(x.id) === String(id); }); };
    var CSRF = document.querySelector('meta[name=csrf-token]').content;
    var $ = function (id) { return document.getElementById(id); };
    var M = @json(moneda());
    var redondear = function (n) { return Number((n || 0).toFixed(M.decimales)); };
    // Cantidades: 3 -> "3", 1.5 -> "1,5"
    var cant = function (n) { n = Math.round((+n || 0) * 1000) / 1000; var t = String(n).split('.'); t[0] = t[0].replace(/\B(?=(\d{3})+(?!\d))/g, M.miles); return t.join(M.decimal); };
    var und = function (o) { return o.fraccion ? o.unidad_txt : 'und'; };
    var fmt = function (n) {
        n = redondear(n);
        var t = Math.abs(n).toFixed(M.decimales).split('.');
        t[0] = t[0].replace(/\B(?=(\d{3})+(?!\d))/g, M.miles);
        return (n < 0 ? '-' : '') + M.simbolo + t.join(M.decimal);
    };
    var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); };

    var PEDIDO = @json($pedido ?? null);
    var COT = {!! json_encode($cotizacion, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}, FIADO = {{ $fiado ? (int) $fiado : 'null' }};
    var productos = [], cart = [], actual = null, sel = { talla: null, color: null }, pagos = {}, ultima = null, enviando = false, clienteId = null, credito = null;

    // ---------- Catálogo ----------
    var timer;
    function buscar(q) {
        fetch(URL_BUSCAR + '?q=' + encodeURIComponent(q || ''), { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                productos = d.productos;
                hayProductos = d.hay_productos !== false;
                pintarGrid();
                if (d.etiqueta_nueva) toast('La etiqueta ' + d.etiqueta_nueva + ' es de mercancía nueva y todavía no tiene producto. Créelo en Productos → Nuevo producto escaneando esta etiqueta.', true);
                if (d.agotado) toast('Producto agotado: ' + d.agotado.nombre + ' (código ' + d.agotado.codigo + '). Agregue existencia en Entradas para poder venderlo.', true);
                if (d.exacta) {
                    var v = buscarVariante(d.exacta);
                    if (v) { agregar(v.p, v.v); $('q').value = ''; buscar(''); }
                }
            })
            .catch(function () { toast('No se pudo buscar. Revise la conexión.', true); });
    }
    function buscarVariante(id) {
        for (var i = 0; i < productos.length; i++) for (var j = 0; j < productos[i].variantes.length; j++)
            if (productos[i].variantes[j].id === id) return { p: productos[i], v: productos[i].variantes[j] };
        return null;
    }
    function pintarGrid() {
        var g = $('grid');
        if (!productos.length) {
            g.innerHTML = $('q').value.trim()
                ? '<div class="empty"><i class="fa-solid fa-magnifying-glass"></i>No se encontró "' + esc($('q').value.trim()) + '" con existencia.<br><small>Si está agotado, búsquelo exacto por su código o código de barras.</small></div>'
                : hayProductos ? '<div class="empty"><i class="fa-solid fa-box-open"></i>No hay productos con existencia.<br><small>Los agotados no se muestran: búsquelos por su código para verlos.</small></div>'
                : '<div class="empty"><i class="fa-solid fa-box-open"></i>Aún no tiene productos para vender.<br><a href="' + URL_NUEVO + '" style="display:inline-block;margin-top:12px;background:#0b0d0c;color:#fff;border-radius:999px;padding:.7rem 1.2rem;font-weight:800;text-decoration:none">+ Crear mi primer producto</a></div>';
            return;
        }
        g.innerHTML = productos.map(function (p, i) {
            var cls = !p.controla ? '' : (p.stock <= 0 ? 'zero' : (p.stock <= 5 ? 'low' : ''));
            var off = p.pausado || (p.controla && p.stock <= 0);
            return '<button class="card ' + (off ? 'off' : '') + '" data-i="' + i + '">' +
                '<div class="thumb">' + (p.img ? '<img src="' + esc(p.img) + '" alt="" loading="lazy">' : esc(p.nombre.charAt(0))) + '</div>' +
                '<b>' + esc(p.nombre) + '</b>' +
                '<div class="row"><span class="price">' + fmt(p.precio) + (p.fraccion ? '<small style="font-weight:700;opacity:.7">/' + esc(p.unidad_txt) + '</small>' : '') + '</span><span class="stk ' + (p.pausado ? 'zero' : cls) + '">' + (p.pausado ? 'Desactivado' : p.controla ? cant(p.stock) + ' ' + esc(und(p)) : 'Disponible') + '</span></div></button>';
        }).join('');
    }
    $('grid').addEventListener('click', function (e) {
        var c = e.target.closest('.card'); if (!c) return;
        abrirVariantes(productos[+c.dataset.i]);
    });
    $('q').addEventListener('input', function () { clearTimeout(timer); var v = this.value; timer = setTimeout(function () { buscar(v); }, 220); });
    $('q').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); clearTimeout(timer); buscar(this.value.trim()); } });

    // ---------- Talla y color ----------
    function abrirVariantes(p) {
        if (p.pausado) { toast(p.nombre + ' está desactivado. Actívelo en Productos para venderlo.', true); return; }
        if (p.variantes.length === 1) { agregar(p, p.variantes[0]); return; }
        var conUnidades = p.controla ? p.variantes.filter(function (v) { return libre(v) > 0; }) : p.variantes;
        if (conUnidades.length === 1) { agregar(p, conUnidades[0]); return; }
        actual = p; sel = { talla: null, color: null };
        $('vNom').textContent = p.nombre;
        $('vInfo').textContent = 'Código ' + p.codigo + (p.controla ? ' · ' + cant(p.stock) + ' ' + (p.fraccion ? p.unidad_pl : 'unidades') : '');
        pintarChips();
        abrir('ovVar');
    }
    function enVenta(v) { var it = cart.find(function (x) { return x.variante_id === v.id; }); return it ? it.cantidad : 0; }
    function libre(v) { return Math.max(v.stock - enVenta(v), 0); }
    function uniq(a) { return a.filter(function (x, i) { return a.indexOf(x) === i; }); }
    function pintarChips() {
        var vs = actual.variantes;
        var tallas = uniq(vs.map(function (v) { return v.talla; }));
        var colores = uniq(vs.map(function (v) { return v.color; }));
        var hayT = tallas.some(function (x) { return x; }), hayC = colores.some(function (x) { return x; });
        if (!hayT || tallas.length === 1) sel.talla = tallas[0];
        if (!hayC || colores.length === 1) sel.color = colores[0];
        $('vTallasW').style.display = hayT ? '' : 'none';
        $('vColoresW').style.display = hayC ? '' : 'none';
        $('vTallas').innerHTML = tallas.map(function (t) {
            var st = vs.filter(function (v) { return v.talla === t && (!sel.color || v.color === sel.color); }).reduce(function (a, v) { return a + libre(v); }, 0);
            return '<button class="chip ' + (sel.talla === t ? 'sel' : '') + '" data-t="' + esc(t) + '" ' + (actual.controla && st <= 0 ? 'disabled' : '') + '>' + esc(t || 'Única') + (actual.controla ? '<small>' + cant(st) + ' ' + esc(und(actual)) + '</small>' : '') + '</button>';
        }).join('');
        $('vColores').innerHTML = colores.map(function (c) {
            var st = vs.filter(function (v) { return v.color === c && (!sel.talla || v.talla === sel.talla); }).reduce(function (a, v) { return a + libre(v); }, 0);
            return '<button class="chip ' + (sel.color === c ? 'sel' : '') + '" data-c="' + esc(c) + '" ' + (actual.controla && st <= 0 ? 'disabled' : '') + '>' + esc(c || 'Único') + (actual.controla ? '<small>' + cant(st) + ' ' + esc(und(actual)) + '</small>' : '') + '</button>';
        }).join('');
        var v = varianteElegida();
        var ya = v ? enVenta(v) : 0;
        $('vAdd').disabled = !v || (actual.controla && libre(v) <= 0);
        $('vAdd').textContent = !v ? 'Elija talla y color'
            : (actual.controla && libre(v) <= 0 ? 'Ya están todas en la venta (' + ya + ')'
            : 'Agregar · ' + fmt(v.precio) + (actual.controla ? ' (quedan ' + cant(libre(v)) + ')' : ''));
        $('vYa').textContent = ya ? 'Ya tiene ' + ya + ' de esta en la venta.' : '';
    }
    function varianteElegida() {
        if (!actual) return null;
        return actual.variantes.find(function (v) { return v.talla === sel.talla && v.color === sel.color; }) || null;
    }
    $('vTallas').addEventListener('click', function (e) { var b = e.target.closest('.chip'); if (!b || b.disabled) return; sel.talla = actual.variantes.find(function (v) { return String(v.talla || '') === b.dataset.t; }).talla; pintarChips(); agregarSiListo(); });
    $('vColores').addEventListener('click', function (e) { var b = e.target.closest('.chip'); if (!b || b.disabled) return; sel.color = actual.variantes.find(function (v) { return String(v.color || '') === b.dataset.c; }).color; pintarChips(); agregarSiListo(); });
    function agregarSiListo() {
        var v = varianteElegida();
        if (v && (!actual.controla || libre(v) > 0)) { agregar(actual, v); cerrar('ovVar'); }
    }
    $('vAdd').addEventListener('click', function () { var v = varianteElegida(); if (v) { agregar(actual, v); cerrar('ovVar'); } });

    // ---------- Carrito ----------
    // Por metro, kilo o litro: se pregunta la medida (acepta decimales)
    function leerMedida(txt) { var n = parseFloat(String(txt || '').replace(/\s/g, '').replace(',', '.')); return isFinite(n) ? Math.round(n * 1000) / 1000 : 0; }
    function pedirMedida(p, v, actualCant) {
        var disp = p.controla ? libre(v) + (actualCant || 0) : null;
        return LP.pedir({
            titulo: '¿Cuántos ' + p.unidad_pl + ' de ' + p.nombre + (v.etiqueta && p.variantes.length > 1 ? ' (' + v.etiqueta + ')' : '') + '?',
            texto: fmt(v.precio) + ' por ' + p.unidad_txt + (disp !== null ? ' · Disponible: ' + cant(disp) + ' ' + p.unidad_txt : ''),
            placeholder: 'Ej: 1,5', inputmode: 'decimal', valor: actualCant ? cant(actualCant) : '', ok: actualCant ? 'Cambiar' : 'Agregar'
        }).then(function (r) {
            if (r === null) return null;
            var n = leerMedida(r);
            if (n <= 0) { toast('Escriba una medida mayor a cero', true); return null; }
            if (disp !== null && n > disp + 0.0005) { toast('Solo hay ' + cant(disp) + ' ' + p.unidad_txt + ' disponibles', true); return null; }
            return n;
        });
    }
    function agregar(p, v) {
        // Con una cotización abierta, sus productos se agregan al precio cotizado
        if (COT && COT.precios[p.id] !== undefined) v = Object.assign({}, v, { precio: COT.precios[p.id] });
        var it = cart.find(function (x) { return x.variante_id === v.id; });
        var enCarrito = it ? it.cantidad : 0;
        if (p.fraccion) {
            pedirMedida(p, v, 0).then(function (n) {
                if (!n) return;
                if (it) it.cantidad = Math.round((it.cantidad + n) * 1000) / 1000;
                else cart.push({ variante_id: v.id, nombre: p.nombre, etiqueta: v.etiqueta, precio: v.precio, stock: v.stock, controla: p.controla, cantidad: n, fraccion: true, unidad_txt: p.unidad_txt, unidad_pl: p.unidad_pl, p: p, v: v });
                pintarCarrito(); toast(p.nombre + ' · ' + cant(n) + ' ' + p.unidad_txt + ' agregado'); avisarFab();
            });
            return;
        }
        if (p.controla && enCarrito + 1 > v.stock) { toast('Ya agregó las ' + v.stock + ' unidades de ' + p.nombre + ' ' + v.etiqueta + '. Toque "Ver venta y cobrar".', true); avisarFab(); return; }
        if (it) it.cantidad++;
        else cart.push({ variante_id: v.id, nombre: p.nombre, etiqueta: v.etiqueta, precio: v.precio, stock: v.stock, controla: p.controla, cantidad: 1 });
        pintarCarrito();
        toast(p.nombre + ' · ' + v.etiqueta + ' agregado');
        avisarFab();
        if (window.innerWidth > 900) $('q').focus();
    }
    function avisarFab() { var f = $('cart'); f.classList.remove('bump'); void f.offsetWidth; f.classList.add('bump'); }
    function subtotal() { return cart.reduce(function (a, i) { return a + i.precio * i.cantidad; }, 0); }
    function descuento() { return Math.min(Math.max(parseFloat($('desc').value) || 0, 0), subtotal()); }
    function total() { return Math.max(subtotal() - descuento(), 0); }
    // Venezuela: total en bolívares y botón de la tasa del día
    function pintarBs() {
        if (!BS) return;
        document.body.classList.toggle('bs', true);
        if (bsOn()) {
            $('totBs').textContent = fmtBs(aBs(total()));
            $('tasaBtn').textContent = (BS.vieja ? '⚠ ' : '') + 'Tasa ' + fmtBs(BS.tasa).replace('Bs ', 'Bs ');
        } else {
            $('totBs').textContent = 'Sin tasa: cobra solo en dólares';
            $('tasaBtn').textContent = 'Poner tasa';
        }
        $('tasaBtn').classList.toggle('vieja', !bsOn() || !!BS.vieja);
        $('tasaBtn').title = BS.vieja ? 'La tasa no es de hoy: actualícela' : (BS.propia ? 'Tasa propia de su tienda' : 'Tasa general de LocalPro');
    }
    if (BS) {
        $('tasaBtn').addEventListener('click', function () {
            if (!BS.puede) { toast(bsOn() ? 'Tasa de hoy: US$1 = ' + fmtBs(BS.tasa) + '. Solo el dueño o el administrador la cambian.' : 'Pídale al dueño que ponga la tasa del día.', !bsOn()); return; }
            LP.pedir({ titulo: 'Tasa del día', texto: 'Cuántos bolívares vale US$1 en su tienda. Déjelo vacío para usar la tasa general de LocalPro.', placeholder: bsOn() ? String(BS.tasa).replace('.', ',') : 'Ej. 40,50', ok: 'Guardar tasa', icono: '💱' }).then(function (v) {
                if (v === null || v === undefined) return;
                var n = parseFloat(String(v).replace(/\./g, '').replace(',', '.')) || 0;
                if (String(v).indexOf(',') === -1) n = parseFloat(String(v)) || 0;
                fetch(BS.url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF }, body: JSON.stringify({ tasa: n }) })
                    .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
                    .then(function (res) {
                        if (!res.ok) { toast(res.d.message || 'No se pudo guardar la tasa', true); return; }
                        BS.tasa = res.d.tasa; BS.activo = res.d.activo; BS.propia = res.d.propia; BS.vieja = false;
                        pintarCarrito(); toast(res.d.mensaje);
                    });
            });
        });
    }
    function pintarCarrito() {
        var el = $('items');
        if (!cart.length) el.innerHTML = '<div class="cempty"><i class="fa-solid fa-bag-shopping"></i>Toque una prenda o escanee su código para agregarla.</div>';
        else el.innerHTML = cart.map(function (i, k) {
            return '<div class="it"><div class="t"><b>' + esc(i.nombre) + '</b><small>' + esc(i.etiqueta) + ' · ' + fmt(i.precio) + '</small></div>' +
                '<div class="qty"><button data-k="' + k + '" data-d="-1">−</button>' + (i.fraccion ? '<span data-med="' + k + '" title="Cambiar medida" style="cursor:pointer;text-decoration:underline dotted">' + cant(i.cantidad) + ' ' + esc(i.unidad_txt) + '</span>' : '<span>' + i.cantidad + '</span>') + '<button data-k="' + k + '" data-d="1">+</button></div>' +
                '<div class="s">' + fmt(i.precio * i.cantidad) + '</div><button class="rm" data-rm="' + k + '" aria-label="Quitar"><i class="fa-solid fa-xmark"></i></button></div>';
        }).join('');
        $('sub').textContent = fmt(subtotal());
        $('tot').textContent = fmt(total());
        pintarBs();
        document.body.classList.toggle('hay', cart.length > 0);
        $('payBtn').disabled = !cart.length;
    }
    $('items').addEventListener('click', function (e) {
        var m = e.target.closest('[data-med]');
        if (m) {
            var im = cart[+m.dataset.med];
            pedirMedida(im.p, im.v, im.cantidad).then(function (n) { if (n) { im.cantidad = n; pintarCarrito(); } });
            return;
        }
        var b = e.target.closest('button'); if (!b) return;
        if (b.dataset.rm !== undefined) { cart.splice(+b.dataset.rm, 1); }
        else {
            var i = cart[+b.dataset.k], n = Math.round((i.cantidad + (+b.dataset.d)) * 1000) / 1000;
            if (i.controla && n > i.stock + 0.0005) { toast('Solo hay ' + cant(i.stock) + ' ' + (i.fraccion ? i.unidad_txt : '') + ' disponibles', true); return; }
            if (n <= 0) cart.splice(+b.dataset.k, 1); else i.cantidad = n;
        }
        pintarCarrito();
    });
    $('desc').addEventListener('input', pintarCarrito);
    $('clear').addEventListener('click', function () {
        if (!cart.length) return;
        LP.confirmar({ titulo: '¿Vaciar la venta?', texto: 'Se quitan todos los productos de la venta actual.', ok: 'Sí, vaciar', peligro: true })
            .then(function (si) { if (si) { cart = []; pintarCarrito(); } });
    });

    // ---------- Cobro ----------
    var ICONOS = { efectivo: 'fa-money-bill-wave', otro: 'fa-mobile-screen-button' };
    function abrirCobro(sinCliente) {
        if (!cart.length) return;
        if (!clienteId && sinCliente !== true) {
            $('scTxt').textContent = $('cn').value.trim()
                ? 'Escribió "' + $('cn').value.trim() + '" pero no lo eligió de la lista ni lo creó. ¿Lo guardamos como cliente?'
                : 'La venta quedará como consumidor final. Con el cliente puede enviarle la factura por WhatsApp y avisarle de mercancía nueva.';
            if (CLIENTE_OBLIGATORIO) {
                $('scTit').textContent = 'Falta el cliente';
                $('scTxt').textContent = ($('cn').value.trim() ? 'Escribió "' + $('cn').value.trim() + '" pero no lo eligió de la lista ni lo creó. ' : '') + 'Para cobrar, pídale los datos al cliente: búsquelo si ya le ha comprado o créelo.';
                $('scSeguir').style.display = 'none'; $('scBuscar').style.display = '';
            }
            abrir('ovSinCli');
            return;
        }
        cerrar('ovSinCli');
        $('toast').classList.remove('on'); $('cart').classList.remove('open');
        $('pCli').textContent = clienteId || $('cn').value.trim() ? $('cn').value.trim() : 'Consumidor final (sin cliente)';
        pagos = {}; credito = null;
        var ef = METODOS.find(function (m) { return m.es_efectivo; }) || METODOS[0];
        if (ef) pagos[ef.id] = '';
        if (FIADO) $('fiarDias').value = '30';
        pintarMetodos();
        $('pClave').value = ''; $('pClaveW').style.display = 'none';
        abrir('ovPay');
        setTimeout(function () { var i = document.querySelector('#prows input'); if (i) i.focus(); }, 60);
    }
    function pintarMetodos() {
        $('methods').innerHTML = METODOS.map(function (m) {
            return '<button class="mt ' + (m.id in pagos ? 'sel' : '') + '" data-m="' + m.id + '"><i class="fa-solid ' + (m.es_efectivo ? ICONOS.efectivo : ICONOS.otro) + '"></i>' + esc(m.nombre) + '</button>';
        }).join('');
        var ids = Object.keys(pagos);
        $('prows').innerHTML = ids.map(function (id) {
            var m = METODOS.find(function (x) { return String(x.id) === id; });
            if (!m && credito && String(credito.metodo_id) === id) m = { id: credito.metodo_id, nombre: 'Saldo a favor ' + credito.codigo + ' (máx. ' + fmt(credito.saldo) + ')', es_efectivo: false };
            if (!m && +id === FIADO) m = { id: FIADO, nombre: 'Queda debiendo', es_efectivo: false };
            var bsm = enBs(m), falta = Math.max(total() - montos().filter(function (p) { return String(p.metodo_id) !== id; }).reduce(function (a, p) { return a + p.monto; }, 0), 0);
            var exacto = bsm ? aBs(falta || total()) : (falta || total());
            var billetes = bsm ? [] : (M.decimales ? [10, 20, 50, 100] : [20000, 50000, 100000]);
            var quick = m.es_efectivo && !(FIADO && FIADO in pagos) ? '<div class="quick">' + [exacto].concat(billetes).filter(function (v, i, a) { return v > 0 && a.indexOf(v) === i; }).map(function (v, i) { return '<button data-q="' + v + '" data-id="' + id + '">' + (i === 0 ? 'Exacto ' : '') + (bsm ? fmtBs(v) : fmt(v)) + '</button>'; }).join('') + '</div>' : '';
            var ph = ids.length === 1 ? (bsm ? aBs(total()) : redondear(total())) : '0';
            return '<div class="prow"><b>' + esc(m.nombre) + (bsm ? '<span class="bsx">En bolívares · tasa ' + fmtBs(BS.tasa) + '</span>' : (bsOn() ? '<span class="bsx">En dólares</span>' : '')) + '</b><input data-dinero data-id="' + id + '" type="number" min="0" step="' + (M.decimales || bsm ? '0.01' : '1') + '" inputmode="decimal" placeholder="' + ph + '" value="' + pagos[id] + '"></div>' + quick;
        }).join('');
        if (FIADO) { $('fiarW').style.display = FIADO in pagos ? '' : 'none'; $('fiarBtn').innerHTML = FIADO in pagos ? 'Quitar lo fiado' : '<i class="fa-solid fa-hand-holding-dollar"></i> Fiar lo que falta (a crédito)'; }
        resumen();
    }
    function montos() {
        var ids = Object.keys(pagos);
        return ids.map(function (id) {
            var m = metodo(id);
            if (enBs(m)) {
                // Se escribe en bolívares; se envía lo recibido en Bs y su valor en dólares
                var bs = pagos[id] === '' ? (ids.length === 1 ? aBs(total()) : 0) : parseFloat(pagos[id]) || 0;
                return { metodo_id: +id, monto: Math.round(bs / BS.tasa * 10000) / 10000, monto_moneda: bs };
            }
            var v = pagos[id] === '' ? (ids.length === 1 ? total() : 0) : parseFloat(pagos[id]) || 0;
            var p = { metodo_id: +id, monto: v };
            if (credito && +id === credito.metodo_id) { p.monto = Math.min(v, credito.saldo); p.referencia = credito.codigo; }
            return p;
        });
    }
    function resumen() {
        var rec = montos().reduce(function (a, p) { return a + p.monto; }, 0), t = total(), d = rec - t;
        $('pTot').textContent = fmt(t);
        $('pRec').textContent = fmt(rec);
        $('pChgLbl').textContent = d >= 0 ? 'Cambio' : 'Falta';
        $('pChg').textContent = fmt(Math.abs(d));
        $('pChgRow').classList.toggle('warn', d < 0);
        var tol = M.decimales ? 0.011 : 0.5;
        if (bsOn()) {
            $('pTotBsRow').style.display = ''; $('pTotBs').textContent = fmtBs(aBs(t));
            $('pChgBsRow').style.display = Math.abs(d) > tol ? '' : 'none';
            $('pChgBsLbl').textContent = d >= 0 ? 'Cambio en bolívares' : 'Falta en bolívares';
            $('pChgBs').textContent = fmtBs(aBs(Math.abs(d)));
            if (Math.abs(d) <= tol) { $('pChgLbl').textContent = 'Cambio'; $('pChg').textContent = fmt(0); }
        }
        $('pOk').disabled = d < -tol || enviando;
        $('pErr').style.display = 'none';
    }
    $('methods').addEventListener('click', function (e) {
        var b = e.target.closest('.mt'); if (!b) return;
        var id = b.dataset.m;
        if (id in pagos) { if (Object.keys(pagos).length > 1) { delete pagos[id]; ajustarFiado(id); } }
        else {
            // El método nuevo propone lo que falta por pagar
            var explicito = montos().reduce(function (a, p) { return a + p.monto; }, 0);
            var falta = total() - explicito;
            pagos[id] = falta > 0.004 ? String(enBs(metodo(id)) ? aBs(falta) : redondear(falta)) : '';
        }
        pintarMetodos();
    });
    // Con algo fiado: lo que queda debiendo es siempre lo que falta después de los otros pagos
    function ajustarFiado(id) {
        if (!FIADO || !(FIADO in pagos) || +id === FIADO) return;
        var otros = montos().filter(function (p) { return p.metodo_id !== FIADO; }).reduce(function (a, p) { return a + p.monto; }, 0);
        pagos[FIADO] = String(redondear(Math.max(total() - otros, 0)));
        var i = document.querySelector('#prows input[data-id="' + FIADO + '"]');
        if (i) { i.value = pagos[FIADO]; i.dispatchEvent(new Event('change', { bubbles: true })); }
    }
    $('prows').addEventListener('input', function (e) { if (e.target.dataset.id) { pagos[e.target.dataset.id] = e.target.value; ajustarFiado(e.target.dataset.id); resumen(); } });
    $('prows').addEventListener('click', function (e) { var b = e.target.closest('[data-q]'); if (!b) return; pagos[b.dataset.id] = b.dataset.q; ajustarFiado(b.dataset.id); pintarMetodos(); });
    if (FIADO) $('fiarBtn').addEventListener('click', function () {
        if (FIADO in pagos) { delete pagos[FIADO]; if (!Object.keys(pagos).length && METODOS[0]) pagos[METODOS[0].id] = ''; pintarMetodos(); return; }
        if (!clienteId) { cerrar('ovPay'); toast('Para fiar elija el cliente: búsquelo o toque "Nuevo"', true); $('cn').scrollIntoView({ block: 'center', behavior: 'smooth' }); $('cn').focus(); return; }
        // Lo escrito en los otros pagos es lo que da hoy; si no ha escrito nada, queda debiendo todo
        Object.keys(pagos).forEach(function (k) { if (pagos[k] === '') pagos[k] = '0'; });
        var dado = montos().reduce(function (a, p) { return a + p.monto; }, 0);
        if (dado >= total()) { Object.keys(pagos).forEach(function (k) { pagos[k] = '0'; }); dado = 0; }
        pagos[FIADO] = String(redondear(total() - dado));
        pintarMetodos();
    });
    $('payBtn').addEventListener('click', function () { abrirCobro(); });
    $('scAgregar').addEventListener('click', function () { cerrar('ovSinCli'); abrirNuevoCliente(); });
    $('scSeguir').addEventListener('click', function () { if (!CLIENTE_OBLIGATORIO) abrirCobro(true); });
    $('scBuscar').addEventListener('click', function () {
        cerrar('ovSinCli'); $('cn').focus(); $('cn').scrollIntoView({ block: 'center', behavior: 'smooth' });
        $('cliBusca').classList.remove('pide'); void $('cliBusca').offsetWidth; $('cliBusca').classList.add('pide');
    });
    $('usarSaldo').addEventListener('click', function () {
        LP.pedir({ titulo: 'Usar saldo a favor', texto: 'Escriba el código de la nota crédito que tiene el cliente.', placeholder: 'Ej. NC-000012', ok: 'Aplicar', icono: '🎟' }).then(function (c) {
        if (!c) return;
        fetch(URL_SALDO + '?codigo=' + encodeURIComponent(c.trim()), { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
            .then(function (res) {
                if (!res.ok) { toast(res.d.message || 'Nota crédito no válida', true); return; }
                credito = res.d;
                Object.keys(pagos).forEach(function (k) { if (pagos[k] === '') pagos[k] = '0'; });
                pagos[credito.metodo_id] = String(redondear(Math.min(credito.saldo, total())));
                var falta = total() - Math.min(credito.saldo, total());
                var otro = Object.keys(pagos).find(function (k) { return +k !== credito.metodo_id; });
                if (otro) pagos[otro] = falta > 0 ? String(redondear(falta)) : '0';
                pintarMetodos();
                toast('Saldo a favor aplicado: ' + fmt(Math.min(credito.saldo, total())));
            });
        });
    });

    // ---------- Clientes ----------
    var tc;
    $('cn').addEventListener('input', function () {
        if (clienteId) return;
        clearTimeout(tc); var v = this.value.trim();
        if (v.length < 2) { $('cliRes').style.display = 'none'; return; }
        tc = setTimeout(function () {
            fetch(URL_CLIENTES + '?q=' + encodeURIComponent(v), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (l) {
                $('cliRes').innerHTML = l.map(function (c, i) { return '<button type="button" data-i="' + i + '">' + esc(c.nombre) + '<small>' + esc([c.documento && c.documento.indexOf('TEL-') !== 0 ? 'CC ' + c.documento : '', c.telefono || ''].filter(Boolean).join(' · ')) + '</small></button>'; }).join('') +
                    '<button type="button" data-nuevo="1" style="color:#11702f;font-weight:800">' + (l.length ? '+ Crear otro cliente' : '+ No está registrado: crearlo') + '</button>';
                $('cliRes')._l = l; $('cliRes').style.display = 'block';
            });
        }, 250);
    });
    $('cliRes').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-i]');
        if (!b) { if (e.target.closest('[data-nuevo]')) abrirNuevoCliente(); return; }
        elegirCliente($('cliRes')._l[+b.dataset.i]);
    });
    var clienteActual = null, NOMBRES_DATO = { documento: 'cédula', telefono: 'WhatsApp', email: 'correo', direccion: 'dirección' };
    function elegirCliente(c, sinPreguntar) {
        clienteId = c.id; clienteActual = c; $('cn').value = c.nombre; $('ct').value = c.telefono || '';
        $('cliSelTxt').innerHTML = esc('👤 ' + c.nombre + (c.documento ? ' · CC ' + c.documento : '') + (c.telefono ? ' · ' + c.telefono : ''))
            + (c.faltan && c.faltan.length ? ' <a href="#" id="cliAct" style="color:#a86b00;font-weight:800;white-space:nowrap">⚠ Actualizar datos</a>' : '');
        $('cliSel').style.display = 'flex'; $('cliBusca').style.display = 'none'; $('cliBusca').classList.remove('pide'); $('cliRes').style.display = 'none';
        var a = $('cliAct'); if (a) a.addEventListener('click', function (e) { e.preventDefault(); abrirActualizar(); });
        if (!sinPreguntar && c.faltan && c.faltan.length) abrirActualizar();
    }
    function abrirActualizar() {
        var c = clienteActual; if (!c) return;
        $('actQuien').textContent = c.nombre + ' · le falta: ' + c.faltan.map(function (k) { return NOMBRES_DATO[k]; }).join(', ');
        document.querySelectorAll('#ovAct [data-f]').forEach(function (l) { l.style.display = c.faltan.indexOf(l.dataset.f) >= 0 ? '' : 'none'; });
        $('actDoc').value = ''; $('actTel').value = ''; $('actMail').value = ''; $('actDir').value = ''; $('actErr').textContent = '';
        abrir('ovAct');
        setTimeout(function () { var l = document.querySelector('#ovAct [data-f]:not([style*="none"]) input'); if (l) l.focus(); }, 50);
    }
    $('actOk').addEventListener('click', function () {
        var btn = this, c = clienteActual; if (!c) return;
        var datos = { documento: $('actDoc').value.trim(), telefono: $('actTel').value.trim(), email: $('actMail').value.trim(), direccion: $('actDir').value.trim() };
        if (!datos.documento && !datos.telefono && !datos.email && !datos.direccion) { cerrar('ovAct'); return; }
        btn.disabled = true; btn.textContent = 'Guardando…'; $('actErr').textContent = '';
        fetch(URL_CLIENTE_DATOS + c.id + '/datos', {
            method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF }, body: JSON.stringify(datos)
        }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
          .then(function (res) {
            if (!res.ok) { var m = res.d.message || 'No se pudo guardar.'; if (res.d.errors) m = res.d.errors[Object.keys(res.d.errors)[0]][0]; $('actErr').textContent = m; return; }
            elegirCliente(res.d, true); cerrar('ovAct');
            toast(res.d.faltan.length ? 'Datos guardados' : '¡Cliente completo! ✅');
        }).catch(function () { $('actErr').textContent = 'Sin conexión. Intente de nuevo.'; })
          .finally(function () { btn.disabled = false; btn.textContent = 'Guardar datos'; });
    });
    function quitarCliente() { clienteActual = null; clienteId = null; $('cliSel').style.display = 'none'; $('cliBusca').style.display = ''; $('cn').value = ''; $('ct').value = ''; }
    function abrirNuevoCliente() {
        var t = $('cn').value.trim();
        $('ncNom').value = /^[\d\s+-]+$/.test(t) ? '' : t;
        $('ncDoc').value = ''; $('ncTel').value = /^[\d\s+-]{7,}$/.test(t) ? t : ''; $('ncDir').value = ''; $('ncErr').textContent = '';
        $('cliRes').style.display = 'none';
        abrir('ovCli'); setTimeout(function () { ($('ncNom').value ? $('ncDoc') : $('ncNom')).focus(); }, 50);
    }
    $('cliNuevo').addEventListener('click', abrirNuevoCliente);
    $('ncOk').addEventListener('click', function () {
        var nom = $('ncNom').value.trim();
        if (nom.length < 2) { $('ncErr').textContent = 'Escriba el nombre del cliente.'; $('ncNom').focus(); return; }
        if (CLIENTE_OBLIGATORIO && !$('ncDoc').value.trim() && !$('ncTel').value.trim()) { $('ncErr').textContent = 'Escriba la cédula o el WhatsApp del cliente.'; $('ncTel').focus(); return; }
        var btn = this; btn.disabled = true; btn.textContent = 'Guardando…'; $('ncErr').textContent = '';
        fetch(URL_CLIENTE_NUEVO, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({ nombre: nom, documento: $('ncDoc').value.trim(), telefono: $('ncTel').value.trim(), direccion: $('ncDir').value.trim() })
        }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
          .then(function (res) {
            if (!res.ok) {
                var m = res.d.message || 'No se pudo guardar.';
                if (res.d.errors) m = res.d.errors[Object.keys(res.d.errors)[0]][0];
                $('ncErr').textContent = m; return;
            }
            elegirCliente(res.d, true); cerrar('ovCli');
            toast(res.d.existia ? 'Ese cliente ya estaba registrado: quedó elegido' : 'Cliente guardado y elegido');
        }).catch(function () { $('ncErr').textContent = 'Sin conexión. Intente de nuevo.'; })
          .finally(function () { btn.disabled = false; btn.textContent = 'Guardar cliente'; });
    });
    $('cliQuitar').addEventListener('click', quitarCliente);
    document.addEventListener('click', function (e) { if (!e.target.closest('.cli')) $('cliRes').style.display = 'none'; });

    function confirmar() {
        if (enviando || $('pOk').disabled) return;
        enviando = true; $('pOk').disabled = true; $('pOk').textContent = 'Registrando…'; $('pErr').style.display = 'none';
        fetch(URL_VENTA, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({
                items: cart.map(function (i) { return { variante_id: i.variante_id, cantidad: i.cantidad }; }),
                descuento: descuento(),
                pagos: montos().filter(function (p) { return p.monto > 0; }),
                cliente_id: clienteId,
                cliente_nombre: $('cn').value.trim() || null,
                cliente_telefono: $('ct').value.trim() || null,
                factura_electronica: !!($('pFe') && $('pFe').checked),
                pedido_id: PEDIDO ? PEDIDO.id : null,
                cotizacion_id: COT ? COT.id : null,
                credito_dias: FIADO && FIADO in pagos ? +$('fiarDias').value : null,
                clave_descuento: $('pClave').value || null
            })
        }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
          .then(function (res) {
            if (!res.ok) {
                var m = res.d.message || 'No se pudo registrar la venta.';
                if (res.d.errors) { var k = Object.keys(res.d.errors)[0]; m = res.d.errors[k][0]; }
                $('pErr').textContent = m; $('pErr').style.display = 'block';
                if (res.d.pide_clave) { $('pClaveW').style.display = ''; $('pClave').value = ''; $('pClave').focus(); }
                return;
            }
            ultima = res.d;
            $('pClave').value = ''; $('pClaveW').style.display = 'none';
            cerrar('ovPay');
            $('okNum').textContent = ({ fe: 'Factura electrónica ', pos_e: 'POS electrónico ' }[ultima.tipo_doc] || '') + ultima.numero + ' · ' + fmt(ultima.total);
            if ($('pFe')) $('pFe').checked = false;
            $('okChgW').style.display = ultima.cambio > 0 ? '' : 'none';
            $('okChg').textContent = fmt(ultima.cambio) + (ultima.tasa_bs > 0 ? ' · o ' + fmtBs(ultima.cambio * ultima.tasa_bs) : '');
            if (ultima.tasa_bs > 0) $('okNum').textContent += ' · ' + fmtBs(ultima.total * ultima.tasa_bs);
            $('okTel').value = $('ct').value.trim();
            abrir('ovOk');
        }).catch(function () {
            $('pErr').textContent = 'Sin conexión. La venta NO se registró, intente de nuevo.'; $('pErr').style.display = 'block';
        }).finally(function () {
            enviando = false; $('pOk').innerHTML = 'Confirmar venta <kbd>Enter</kbd>';
            var verErr = $('pErr').style.display; resumen(); $('pErr').style.display = verErr; // resumen() lo esconde: el error debe quedar a la vista
        });
    }
    $('pOk').addEventListener('click', confirmar);

    // ---------- Después de vender ----------
    $('okPrint').addEventListener('click', function () { if (ultima) window.open(ultima.ticket_url + '?imprimir=1', 'tiquete', 'width=420,height=720'); });
    $('okWa').addEventListener('click', function () {
        if (!ultima) return;
        var t = $('okTel').value.replace(/\D/g, '');
        if (t.length < 7) { $('okTel').focus(); toast('Escriba el WhatsApp del cliente', true); return; }
        if (t.indexOf(M.indicativo) !== 0 || t.length <= 10) t = M.indicativo + t.replace(/^0+/, '');
        var nombre = $('cn').value.trim();
        var msg = 'Hola' + (nombre ? ' ' + nombre : '') + ', gracias por su compra en ' + NEGOCIO + ' 🛍️\n' +
            'Factura ' + ultima.numero + ' por ' + fmt(ultima.total) + '.\nVea y descargue su factura aquí: ' + ultima.factura_url;
        window.open('https://wa.me/' + t + '?text=' + encodeURIComponent(msg), '_blank');
    });
    function nuevaVenta() {
        if (PEDIDO && ultima) { location.href = PEDIDO.volver; return; }
        if (COT && ultima) { location.href = COT.volver; return; }
        cart = []; ultima = null;
        $('desc').value = ''; quitarCliente();
        pintarCarrito(); cerrar('ovOk'); $('cart').classList.remove('open');
        buscar($('q').value.trim());
        if (window.innerWidth > 900) $('q').focus(); else window.scrollTo(0, 0);
    }
    $('okNew').addEventListener('click', nuevaVenta);

    // ---------- Utilidades ----------
    function abrir(id) { $(id).classList.add('on'); }
    function cerrar(id) { $(id).classList.remove('on'); }
    document.querySelectorAll('[data-close]').forEach(function (b) { b.addEventListener('click', function () { cerrar(b.closest('.ov').id); }); });
    document.querySelectorAll('.ov').forEach(function (o) { o.addEventListener('click', function (e) { if (e.target === o && o.id !== 'ovOk') cerrar(o.id); }); });
    var tt;
    function toast(m, bad) {
        if (window.LP && LP.toast) { LP.toast(m, bad ? 'error' : 'ok'); return; }
        var t = $('toast'); t.querySelector('span').textContent = m;
        t.querySelector('.ti').textContent = bad ? '!' : '✓';
        t.classList.toggle('bad', !!bad);
        t.classList.add('on'); clearTimeout(tt); tt = setTimeout(function () { t.classList.remove('on'); }, bad ? 3200 : 1800);
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'F2') { e.preventDefault(); abrirCobro(); }
        else if (e.key === 'Escape') { ['ovVar', 'ovPay', 'ovCli', 'ovSinCli'].forEach(cerrar); $('cart').classList.remove('open'); }
        else if (e.key === 'Enter') {
            if ($('ovCli').classList.contains('on')) { e.preventDefault(); $('ncOk').click(); }
            else if ($('ovPay').classList.contains('on')) { e.preventDefault(); confirmar(); }
            else if ($('ovOk').classList.contains('on') && document.activeElement !== $('okTel')) { e.preventDefault(); nuevaVenta(); }
        }
    });
    window.addEventListener('beforeunload', function (e) { if (cart.length && !ultima) { e.preventDefault(); e.returnValue = ''; } });

    if (window.innerWidth < 600) $('q').placeholder = 'Buscar o escanear…';
    if (window.innerWidth <= 900) $('q').blur();
    // Pedido de restaurante para cobrar: sus productos llegan cargados con el nombre del cliente
    if (PEDIDO) {
        PEDIDO.items.forEach(function (i) { cart.push({ variante_id: i.variante_id, nombre: i.nombre, etiqueta: i.etiqueta, precio: i.precio, stock: i.stock, controla: i.controla, cantidad: i.cantidad }); });
        if (PEDIDO.cliente) $('cn').value = PEDIDO.cliente;
    }
    // Cotización que pasa a venta: productos al precio cotizado, descuento y cliente
    if (COT) {
        COT.items.forEach(function (i) {
            var v = { id: i.variante_id, etiqueta: i.etiqueta, precio: i.precio, stock: i.stock };
            cart.push({ variante_id: i.variante_id, nombre: i.nombre, etiqueta: i.etiqueta, precio: i.precio, stock: i.stock, controla: i.controla, cantidad: i.cantidad, fraccion: i.fraccion,
                unidad_txt: i.unidad_txt, unidad_pl: i.unidad_pl, v: v, p: { nombre: i.nombre, unidad_txt: i.unidad_txt, unidad_pl: i.unidad_pl, controla: i.controla, fraccion: i.fraccion, variantes: [v] } });
        });
        if (COT.descuento > 0) { $('desc').value = COT.descuento; $('desc').dispatchEvent(new Event('change', { bubbles: true })); }
        if (COT.cliente) elegirCliente(COT.cliente, true);
        else { $('cn').value = COT.cliente_nombre || ''; $('ct').value = COT.cliente_telefono || ''; }
    }
    pintarCarrito();
    buscar('');
    @if (session('bienvenida'))
    setTimeout(function () { toast('¡Su tienda está lista! Toque un producto para hacer su primera venta 🎉'); }, 600);
    @endif
    @if (session('success'))
    setTimeout(function () { toast(@json(session('success'))); }, 400);
    @endif
})();
</script>
@includeWhen(\App\Support\PagosVoz::activo(\App\Support\TiendaActual::tienda()), 'pagos-voz._voz')
@include('layouts.partials.plan-bloqueado')
</body>
</html>
