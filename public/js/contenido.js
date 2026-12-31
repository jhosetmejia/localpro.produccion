/* Contenido (Mis redes): arma las piezas y los reels en el navegador, con las fotos reales de los productos.
   Los nombres, los precios y el logo llegan del servidor; aquí solo se dibujan. */
const C = window.LP_CONTENIDO;
const $ = (id) => document.getElementById(id);
const CSRF = document.querySelector('meta[name="csrf-token"]').content;
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
const MOVIL = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
const FUENTE = '"Plus Jakarta Sans", system-ui, sans-serif';
const S = { piezas: C.piezas, usadas: C.usadas, objetivo: 'precio', sel: new Map(), fallas: new Map(), avance: new Map(), sucios: new Map(), cuando: new Map() };

function toast(msg, mal) {
  document.querySelector('.ct-toast')?.remove();
  const d = document.createElement('div'); d.className = 'ct-toast' + (mal ? ' mal' : ''); d.setAttribute('role', 'status'); d.textContent = msg;
  document.body.appendChild(d); setTimeout(() => d.remove(), mal ? 7000 : 4000);
}
async function pedir(url, datos) {
  let r;
  try {
    r = await fetch(url, { method: datos ? 'POST' : 'GET', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json', ...(datos && !(datos instanceof FormData) ? { 'Content-Type': 'application/json' } : {}) },
      body: datos ? (datos instanceof FormData ? datos : JSON.stringify(datos)) : undefined });
  } catch (e) { throw new Error('Sin conexión. Revise su internet e intente de nuevo.'); }
  const j = await r.json().catch(() => ({}));
  if (r.ok && j.ok !== false) return j;
  if (r.status === 419) throw new Error('La página lleva mucho tiempo abierta. Actualícela.');
  if (r.status === 429) throw new Error('Van muy seguidos. Espere un minuto.');
  throw new Error(j.msg || (j.errors && Object.values(j.errors)[0][0]) || 'No se pudo. Intente de nuevo.');
}
const ruta = (p, a) => C.base + '/' + p.id + '/' + a;
function poner(p) { const i = S.piezas.findIndex((x) => x.id === p.id); if (i >= 0) S.piezas[i] = p; else S.piezas.unshift(p); }

/* ---------- Pasos ---------- */
const PASOS = ['marca', 'crear', 'revisar', 'programar'];
function ir(p) {
  const alMes = p === 'mes';
  if (alMes) p = 'marca';
  if (!PASOS.includes(p)) p = 'crear';
  for (const x of PASOS) $('p-' + x).hidden = x !== p;
  document.querySelectorAll('#pasos button').forEach((b) => { const on = b.dataset.paso === p; b.classList.toggle('on', on); on ? b.setAttribute('aria-current', 'step') : b.removeAttribute('aria-current'); });
  $('p-mes').hidden = p !== 'marca';
  history.replaceState(null, '', '#' + p);
  if (alMes) setTimeout(() => $('p-mes').scrollIntoView({ block: 'start' }));
  if (p === 'crear' && !$('prods').childElementCount) cargarProductos();
  if (p === 'revisar') pintarPiezas();
  if (p === 'programar') pintarFilas();
}
$('pasos').addEventListener('click', (e) => { const b = e.target.closest('button'); if (b) ir(b.dataset.paso); });
const enRevision = () => S.piezas.filter((p) => !p.pub || p.pub.estado === 'error');
function contar() {
  const r = enRevision().filter((p) => p.estado === 'revisar').length, a = S.piezas.filter((p) => p.estado === 'aprobada' && (!p.pub || p.pub.estado === 'error')).length;
  $('nRev').hidden = !r; $('nRev').textContent = r; $('nPro').hidden = !a; $('nPro').textContent = a;
  $('cupo').textContent = 'Este mes ha usado ' + S.usadas + ' de ' + C.tope + ' piezas.';
}

$('logo').addEventListener('change', function () {
  const f = this.files[0]; if (!f) return;
  $('logoPrev').src = URL.createObjectURL(f); $('logoPrev').style.display = ''; $('logoVacio').style.display = 'none';
});

/* ---------- Qué se publicita este mes ---------- */
let mes = C.mes, pedidoMes = 0, esperaMes = null, res = null, colaMes = Promise.resolve();
const elegido = (tipo, id) => mes.lista.some((x) => x.tipo === tipo && x.id === id);
const unidades = (p) => (p.quedan ? (p.quedan === 1 ? 'Queda 1' : 'Quedan ' + p.quedan.toLocaleString('es-CO')) : 'Agotado');
const cuantos = (n) => n + (n === 1 ? ' producto' : ' productos');

function pintarMes() {
  $('mesNom').textContent = mes.mes;
  $('mesSel').innerHTML = mes.lista.map((x) => `<span class="${x.no ? 'mal' : ''}"><span>${esc(x.nombre)}${x.no ? ` <small>${esc(x.no)}</small>` : x.tipo === 'categoria' ? ` <small>${cuantos(x.n)}</small>` : ''}</span><button type="button" data-t="${x.tipo}" data-id="${x.id}" aria-label="Quitar ${esc(x.nombre)}">&times;</button></span>`).join('');
  $('mesTot').textContent = mes.lista.length ? 'Lleva ' + cuantos(mes.total) + ' para publicitar en ' + mes.mes + '.' : 'Todavía no ha escogido nada para ' + mes.mes + '.';
  $('mesAnt').hidden = !mes.anterior;
  $('mesAnt').textContent = 'Usar los mismos de ' + mes.anterior;
  $('mesIr').hidden = !mes.total;
  $('soloMesL').hidden = !mes.total;
  $('sinMes').hidden = !!mes.total;
  $('soloMesT').textContent = 'Solo los que escogí para ' + mes.mes + ' (' + mes.total + ')';
  pintarRes();
}
function pintarRes() {
  if (!res) return;
  const fila = (tipo, x, ico, sub) => { const ya = elegido(tipo, x.id) ? '✓ Agregado' : (x.cats || []).some((c) => elegido('categoria', c)) && !x.no ? '✓ En su categoría' : ''; return `<button type="button" data-t="${tipo}" data-id="${x.id}" ${ya || x.no ? 'disabled' : ''}>${ico}<span><b>${esc(x.nombre)}</b>${sub}</span><span class="mas">${ya || (x.no ? '' : '+ Agregar')}</span></button>`; };
  const top = $('mesRes').scrollTop;
  $('mesRes').innerHTML = res.categorias.map((c) => fila('categoria', c, '<i class="cat fa-solid fa-layer-group"></i>', `<small>Categoría completa · ${cuantos(c.n)}</small>`)).join('')
    + res.productos.map((p) => fila('producto', p, p.img ? `<img src="${esc(p.img)}" alt="" loading="lazy">` : '<i class="cat fa-solid fa-image"></i>', `<small class="${p.no ? 'no' : ''}">${esc(p.codigo)} · ${esc(p.no || p.precio)}${p.quedan === null || p.no ? '' : ' · ' + unidades(p)}</small>`)).join('')
    || '<p class="text-muted p-3 mb-0">No encontramos categorías ni productos con eso.</p>';
  $('mesRes').hidden = false;
  $('mesRes').scrollTop = top;
}
async function buscarMes() {
  const n = ++pedidoMes;
  try {
    const r = await pedir(C.base + '/mes?q=' + encodeURIComponent($('mesQ').value.trim()));
    if (n !== pedidoMes) return;
    res = r; $('mesRes').scrollTop = 0; pintarRes();
  } catch (e) { if (n === pedidoMes) toast(e.message, true); }
}
// Uno detrás de otro: así la lista siempre queda como el último toque
function guardarMes(d) {
  colaMes = colaMes.then(async () => {
    try { mes = (await pedir(C.base + '/mes', d)).mes; S.sel.clear(); $('prods').innerHTML = ''; } catch (e) { toast(e.message, true); }
    pintarMes(); pintarCrear();
  });
  return colaMes;
}
$('mesQ').addEventListener('focus', () => { if (!res) buscarMes(); });
$('mesQ').addEventListener('input', () => { clearTimeout(esperaMes); esperaMes = setTimeout(buscarMes, 300); });
for (const [caja, accion] of [['mesRes', 'agregar'], ['mesSel', 'quitar']]) {
  $(caja).addEventListener('click', (e) => {
    const b = e.target.closest('button'); if (!b || b.disabled) return;
    b.disabled = true; guardarMes({ accion, tipo: b.dataset.t, id: Number(b.dataset.id) });
  });
}
$('mesAnt').addEventListener('click', async function () { this.disabled = true; await guardarMes({ accion: 'copiar' }); this.disabled = false; });
$('mesIr').addEventListener('click', () => { ir('crear'); window.scrollTo({ top: 0 }); });
$('sinMesB').addEventListener('click', () => ir('mes'));
$('soloMes').addEventListener('change', () => cargarProductos());
try { $('soloHay').checked = localStorage.getItem('ct_hay') !== '0'; } catch (e) { /* queda marcado */ }
$('soloHay').addEventListener('change', () => {
  const si = $('soloHay').checked;
  try { localStorage.setItem('ct_hay', si ? '1' : '0'); } catch (e) { /* nada */ }
  if (si) for (const [id, agotado] of S.sel) if (agotado) S.sel.delete(id); // que no quede escogido uno que ya no se ve
  pintarCrear(); cargarProductos();
});

/* ---------- Crear ---------- */
let pedidoProd = 0, espera = null;
async function cargarProductos() {
  const n = ++pedidoProd, solo = mes.total > 0 && $('soloMes').checked, hay = $('soloHay').checked;
  try {
    const l = await pedir(C.base + '/productos?objetivo=' + S.objetivo + (solo ? '&mes=1' : '') + (hay ? '&hay=1' : '') + '&q=' + encodeURIComponent($('q').value.trim()));
    if (n !== pedidoProd) return;
    $('prods').innerHTML = l.length ? l.map((p) => `<button type="button" data-id="${p.id}" ${p.quedan === 0 ? 'data-ag="1"' : ''} ${p.no ? 'disabled' : ''} aria-pressed="${S.sel.has(p.id)}" class="${S.sel.has(p.id) ? 'on' : ''}">
      <img src="${esc(p.img)}" alt="" loading="lazy"><b>${esc(p.nombre)}</b><span>${p.antes ? `<s>${esc(p.antes)}</s> ` : ''}${esc(p.precio)}</span>${p.quedan === null ? '' : `<span class="hay ${p.quedan ? '' : 'ag'}">${unidades(p)}</span>`}${p.no ? `<span class="no">${esc(p.no)}</span>` : ''}</button>`).join('')
      : '<p class="text-muted">' + (solo || hay ? 'Con lo que marcó arriba no sale ningún producto' + (S.objetivo === 'promo' ? ' con descuento activo' : '') + '. Quite una marca para ver más.' : S.objetivo === 'promo' ? 'No hay productos con descuento activo. Póngale "precio antes" a uno en Productos.' : 'No encontramos productos con foto.') + '</p>';
  } catch (e) { if (n === pedidoProd) toast(e.message, true); }
}
function pintarCrear() {
  document.querySelectorAll('#objs button').forEach((b) => { const on = b.dataset.obj === S.objetivo; b.classList.toggle('on', on); b.setAttribute('aria-pressed', on); });
  const n = S.sel.size, t = n + (n > 1 && $('reel').checked ? 1 : 0);
  $('btnCrear').disabled = !n; $('btnCrear').textContent = n ? 'Crear ' + t + (t === 1 ? ' pieza' : ' piezas') : 'Escoja un producto';
}
$('objs').addEventListener('click', (e) => { const b = e.target.closest('button'); if (!b || b.dataset.obj === S.objetivo) return; S.objetivo = b.dataset.obj; S.sel.clear(); pintarCrear(); cargarProductos(); });
$('q').addEventListener('input', () => { clearTimeout(espera); espera = setTimeout(cargarProductos, 350); });
$('reel').addEventListener('change', pintarCrear);
$('prods').addEventListener('click', (e) => {
  const b = e.target.closest('button'); if (!b || b.disabled) return;
  const id = Number(b.dataset.id);
  if (S.sel.has(id)) S.sel.delete(id);
  else if (S.sel.size >= C.maxProd) return toast('Máximo ' + C.maxProd + ' productos a la vez.', true);
  else S.sel.set(id, !!b.dataset.ag); // true = agotado
  b.classList.toggle('on', S.sel.has(id)); b.setAttribute('aria-pressed', S.sel.has(id)); pintarCrear();
});
try { const g = localStorage.getItem('ct_recorte'); $('recorte').checked = g === null ? !MOVIL : g === '1'; } catch (e) { $('recorte').checked = !MOVIL; }
$('recorte').addEventListener('change', () => { try { localStorage.setItem('ct_recorte', $('recorte').checked ? '1' : '0'); } catch (e) { /* nada */ } });
$('btnCrear').addEventListener('click', async function () {
  this.disabled = true; this.textContent = 'Escribiendo los textos…';
  try {
    const j = await pedir(C.base + '/crear', { objetivo: S.objetivo, productos: [...S.sel.keys()], reel: $('reel').checked });
    for (const p of j.piezas) poner(p);
    S.usadas = j.usadas; S.sel.clear(); $('prods').innerHTML = ''; contar(); ir('revisar'); armarTodo();
  } catch (e) { toast(e.message, true); }
  pintarCrear();
});

/* ---------- Dibujo ---------- */
const fotos = new Map(), recortes = new Map();
function cargarImg(url) {
  if (!url) return Promise.resolve(null);
  if (!fotos.has(url)) {
    const p = new Promise((ok, mal) => { const i = new Image(); i.onload = () => ok(i); i.onerror = () => mal(new Error('No se pudo abrir la foto del producto.')); i.src = url; });
    p.catch(() => fotos.delete(url)); fotos.set(url, p);
  }
  return fotos.get(url);
}
async function recortar(url, avisar) {
  if (!$('recorte').checked) return null;
  if (!recortes.has(url)) {
    recortes.set(url, (async () => {
      const m = await import(C.cut + 'fondo.js');
      const c = await m.quitarAuto(await createImageBitmap(await cargarImg(url)), (p, f) => avisar(f === 'recortando' ? 'Quitando el fondo…' : 'Descargando la herramienta… ' + Math.round((p || 0) * 100) + ' %'));
      return ajustado(c);
    })().catch(() => null)); // si el equipo no alcanza, la pieza sale con la foto completa
  }
  return recortes.get(url);
}
// Quita los bordes vacíos del recorte
function ajustado(c) {
  const d = c.getContext('2d').getImageData(0, 0, c.width, c.height).data;
  let x0 = c.width, y0 = c.height, x1 = 0, y1 = 0;
  for (let y = 0; y < c.height; y += 2) for (let x = 0; x < c.width; x += 2) if (d[(y * c.width + x) * 4 + 3] > 40) { if (x < x0) x0 = x; if (x > x1) x1 = x; if (y < y0) y0 = y; if (y > y1) y1 = y; }
  if (x1 - x0 < c.width * 0.15 || y1 - y0 < c.height * 0.15) return null;
  const o = document.createElement('canvas'); o.width = x1 - x0 + 1; o.height = y1 - y0 + 1;
  o.getContext('2d').drawImage(c, x0, y0, o.width, o.height, 0, 0, o.width, o.height);
  return o;
}
const rgb = (h) => [1, 3, 5].map((i) => parseInt(h.slice(i, i + 2), 16));
function luz(h) { const v = rgb(h).map((c) => { c /= 255; return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; }); return 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2]; }
const tinta = (h) => (luz(h) > 0.18 ? '#0b0d0c' : '#ffffff');
const mezcla = (a, b, t) => { const x = rgb(a), y = rgb(b); return '#' + x.map((v, i) => Math.round(v * (1 - t) + y[i] * t).toString(16).padStart(2, '0')).join(''); };
const contraste = (a, b) => { const x = luz(a), y = luz(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); };
function cubrir(x, im, X, Y, W, H, zoom = 1, foco = 0.42) {
  const k = Math.max(W / im.width, H / im.height) * zoom, w = im.width * k, h = im.height * k;
  x.save(); x.beginPath(); x.rect(X, Y, W, H); x.clip(); x.drawImage(im, X + (W - w) / 2, Y + (H - h) * foco, w, h); x.restore();
}
function caber(x, im, X, Y, W, H) { const k = Math.min(W / im.width, H / im.height), w = im.width * k, h = im.height * k; x.drawImage(im, X + (W - w) / 2, Y + (H - h) / 2, w, h); }
function caja(x, X, Y, W, H, r) { x.beginPath(); if (x.roundRect) x.roundRect(X, Y, W, H, r); else x.rect(X, Y, W, H); }
// Parte el texto en renglones y baja el tamaño hasta que quepa
function renglones(x, t, ancho, tam, max, peso = 800, min = 30) {
  for (;; tam -= 2) {
    x.font = `${peso} ${tam}px ${FUENTE}`;
    const out = []; let l = '';
    for (const p of String(t).split(/\s+/)) { const n = l ? l + ' ' + p : p; if (l && x.measureText(n).width > ancho) { out.push(l); l = p; } else l = n; }
    if (l) out.push(l);
    if ((out.length <= max && out.every((r) => x.measureText(r).width <= ancho)) || tam <= min) return { r: out.slice(0, max), tam, alto: Math.round(tam * 1.16) };
  }
}
function escribir(x, b, X, Y, color, centro) { x.fillStyle = color; x.textBaseline = 'top'; x.textAlign = centro ? 'center' : 'left'; b.r.forEach((l, i) => x.fillText(l, X, Y + i * b.alto)); x.textAlign = 'left'; }
function logo(x, im, X, Y, alto, centro) {
  const M = C.marca;
  x.save();
  if (im) {
    const k = Math.min(alto / im.height, 330 / im.width), w = im.width * k, h = im.height * k, px = centro ? X - w / 2 : X;
    x.fillStyle = '#ffffff'; caja(x, px - 20, Y - 16, w + 40, h + 32, 14); x.fill(); x.drawImage(im, px, Y, w, h);
  } else {
    x.font = `800 40px ${FUENTE}`; const w = x.measureText(M.nombre).width, px = centro ? X - w / 2 : X;
    x.fillStyle = '#ffffff'; caja(x, px - 24, Y - 14, w + 48, 76, 14); x.fill(); x.fillStyle = '#0b0d0c'; x.textBaseline = 'top'; x.fillText(M.nombre, px, Y + 2);
  }
  x.restore();
}
// Etiqueta del precio. Devuelve su ancho.
function precio(x, v, X, Y, tam, fondo, derecha) {
  const col = tinta(fondo);
  x.font = `800 ${tam}px ${FUENTE}`; const w1 = x.measureText(v.precio).width;
  const antes = v.antes ? 'Antes ' + v.antes : ''; x.font = `700 ${Math.round(tam * 0.42)}px ${FUENTE}`; const w2 = antes ? x.measureText(antes).width : 0;
  const w = Math.max(w1, w2) + tam * 0.9, h = tam * (antes ? 2.05 : 1.6), px = derecha ? X - w : X;
  x.fillStyle = fondo; caja(x, px, Y, w, h, 18); x.fill();
  x.fillStyle = col; x.textBaseline = 'top'; let y = Y + tam * 0.3;
  if (antes) {
    const pb = 'Antes '; x.fillText(antes, px + tam * 0.45, y);
    const a = px + tam * 0.45 + x.measureText(pb).width; x.fillRect(a, y + tam * 0.21, w2 - x.measureText(pb).width, Math.max(3, tam * 0.045)); y += tam * 0.5;
  }
  x.font = `800 ${tam}px ${FUENTE}`; x.fillText(v.precio, px + tam * 0.45, y);
  return { w, h };
}
function descuento(x, v, cx, cy, r) {
  if (!v.descuento) return;
  x.fillStyle = '#d3123f'; x.beginPath(); x.arc(cx, cy, r, 0, Math.PI * 2); x.fill();
  x.fillStyle = '#ffffff'; x.textAlign = 'center'; x.textBaseline = 'middle'; x.font = `800 ${Math.round(r * 0.72)}px ${FUENTE}`; x.fillText('-' + v.descuento + '%', cx, cy + 2); x.textAlign = 'left';
}
function acentoSobre(fondo) { return contraste(C.marca.acento, fondo) >= 1.35 ? C.marca.acento : tinta(fondo); }

const DISENOS = {
  // Foto arriba, franja de la marca abajo
  franja(x, W, H, p, v, im, rec, lg) {
    const col = C.marca.color, t = tinta(col), F = 320;
    x.fillStyle = col; x.fillRect(0, 0, W, H); cubrir(x, im, 0, 0, W, H - F); logo(x, lg, 56, 52, 84);
    if (p.objetivo === 'valor') { const b = renglones(x, p.frase || v.nombre, W - 128, 74, 3); escribir(x, b, 64, H - F + (F - b.r.length * b.alto) / 2, t); return; }
    const a = precio(x, v, W - 56, H - F + (F - 72 * (v.antes ? 2.05 : 1.6)) / 2, 72, acentoSobre(col), true);
    const b = renglones(x, v.nombre, W - 56 - a.w - 56 - 40, 58, 4); escribir(x, b, 56, H - F + (F - b.r.length * b.alto) / 2, t);
    descuento(x, v, W - 128, 128, 84);
  },
  // Fondo del color de la marca y la prenda como en una vitrina
  vitrina(x, W, H, p, v, im, rec, lg) {
    const col = C.marca.color, t = tinta(col);
    x.fillStyle = col; x.fillRect(0, 0, W, H); x.fillStyle = mezcla(col, t, 0.12); x.beginPath(); x.arc(W / 2, 560, 440, 0, Math.PI * 2); x.fill();
    if (rec) { x.save(); x.shadowColor = 'rgba(0,0,0,.38)'; x.shadowBlur = 46; x.shadowOffsetY = 26; caber(x, rec, 110, 190, W - 220, 790); x.restore(); }
    else { x.save(); caja(x, 190, 190, W - 380, 780, 34); x.clip(); cubrir(x, im, 190, 190, W - 380, 780); x.restore(); }
    logo(x, lg, W / 2, 50, 78, true);
    if (p.objetivo === 'valor') { const b = renglones(x, p.frase || v.nombre, W - 140, 76, 3); escribir(x, b, W / 2, 1010 + (300 - b.r.length * b.alto) / 2, t, true); return; }
    const alto = 70 * (v.antes ? 2.05 : 1.6), a = precio(x, v, W - 60, 1160 - alto / 2, 70, acentoSobre(col), true);
    const b = renglones(x, v.nombre, W - 60 - a.w - 60 - 40, 60, 4); escribir(x, b, 60, 1160 - b.r.length * b.alto / 2, t);
    descuento(x, v, W - 150, 290, 88);
  },
  // Claro, con mucho aire
  limpia(x, W, H, p, v, im, rec, lg) {
    const col = C.marca.color, f = mezcla(col, '#ffffff', 0.92), t = '#0b0d0c';
    x.fillStyle = f; x.fillRect(0, 0, W, H);
    if (rec) { x.save(); x.shadowColor = 'rgba(0,0,0,.24)'; x.shadowBlur = 40; x.shadowOffsetY = 22; caber(x, rec, 90, 330, W - 180, 760); x.restore(); }
    else { x.save(); caja(x, 64, 330, W - 128, 780, 30); x.clip(); cubrir(x, im, 64, 330, W - 128, 780); x.restore(); }
    const b = renglones(x, p.objetivo === 'valor' ? (p.frase || v.nombre) : v.nombre, W - 128, 76, 2); escribir(x, b, 64, 74 + (220 - b.r.length * b.alto) / 2, t);
    logo(x, lg, 84, 1178, 84);
    if (p.objetivo !== 'valor') { precio(x, v, W - 64, 1220 - 76 * (v.antes ? 2.05 : 1.6) / 2, 76, col, true); descuento(x, v, W - 158, 424, 88); }
  },
  // Foto enmarcada
  marco(x, W, H, p, v, im, rec, lg) {
    const col = C.marca.color, t = tinta(col);
    x.fillStyle = col; x.fillRect(0, 0, W, H); x.fillStyle = '#ffffff'; x.fillRect(44, 44, W - 88, H - 88); cubrir(x, im, 72, 72, W - 144, 900);
    logo(x, lg, W / 2, 104, 76, true);
    if (p.objetivo === 'valor') { const b = renglones(x, p.frase || v.nombre, W - 220, 68, 3); escribir(x, b, W / 2, 990 + (290 - b.r.length * b.alto) / 2, '#0b0d0c', true); return; }
    const alto = 68 * (v.antes ? 2.05 : 1.6), a = precio(x, v, W - 84, 1139 - alto / 2, 68, col, true);
    const b = renglones(x, v.nombre, W - 84 - a.w - 84 - 36, 54, 4); escribir(x, b, 84, 1139 - b.r.length * b.alto / 2, '#0b0d0c');
    descuento(x, v, W - 172, 868, 84);
  },
};
const jpg = (c) => new Promise((ok, mal) => c.toBlob((b) => (b ? ok(b) : mal(new Error('No se pudo guardar la imagen.'))), 'image/jpeg', 0.9));
async function letra() { try { await Promise.all([800, 700].map((w) => document.fonts.load(`${w} 40px "Plus Jakarta Sans"`, 'Aáñ$0'))); } catch (e) { /* sale con la letra del equipo */ } }

async function armarFoto(p, avisar) {
  avisar('Armando la imagen…'); await letra();
  const v = p.productos[0], im = await cargarImg(v.img), lg = await cargarImg(C.marca.logo).catch(() => null);
  const rec = ['vitrina', 'limpia'].includes(p.plantilla) ? await recortar(v.img, avisar) : null;
  const c = document.createElement('canvas'); c.width = 1080; c.height = 1350;
  (DISENOS[p.plantilla] || DISENOS.franja)(c.getContext('2d'), 1080, 1350, p, v, im, rec, lg);
  const d = new FormData(); d.append('imagen', await jpg(c), 'pieza.jpg'); d.append('plantilla', p.plantilla);
  return d;
}

/* ---------- Reel ---------- */
const SEG = 2.8, CIERRE = 2.6, FPS = 30;
const suave = (t) => { t = Math.max(0, Math.min(1, t)); return 1 - (1 - t) ** 3; };
function escena(x, W, H, p, v, im, lg, t) {
  const col = C.marca.color, F = 470, e = suave(t / 0.45);
  cubrir(x, im, 0, 0, W, H - F + 4, 1.03 + t * 0.03); // la foto se acerca despacio
  x.fillStyle = col; x.fillRect(0, H - F, W, F); logo(x, lg, 64, 230, 92); // arriba libre: ahí van los botones de Instagram
  x.save(); x.globalAlpha = e; x.translate(0, (1 - e) * 50);
  if (p.objetivo === 'valor') { const b = renglones(x, v.nombre, W - 128, 78, 2); escribir(x, b, 64, H - F + 60, tinta(col)); }
  else { const b = renglones(x, v.nombre, W - 128, 62, 2); escribir(x, b, 64, H - F + 44, tinta(col)); precio(x, v, 64, H - F + 44 + b.r.length * b.alto + 22, v.antes ? 74 : 84, acentoSobre(col)); }
  x.restore();
}
function cierre(x, W, H, p, lg, t) {
  const col = C.marca.color, c = tinta(col), M = C.marca, e = suave(t / 0.5);
  x.fillStyle = col; x.fillRect(0, 0, W, H); x.save(); x.globalAlpha = e;
  logo(x, lg, W / 2, 620, 150, true); let y = 880;
  if (p.objetivo === 'valor' && p.frase) { const b = renglones(x, p.frase, W - 200, 70, 3); escribir(x, b, W / 2, y, c, true); y += b.r.length * b.alto + 50; }
  if (M.whatsapp) { const b = renglones(x, 'WhatsApp ' + M.whatsapp, W - 160, 60, 1); escribir(x, b, W / 2, y, c, true); y += b.alto + 26; }
  if (M.direccion) { const b = renglones(x, M.direccion, W - 220, 44, 3, 700); escribir(x, b, W / 2, y, c, true); }
  x.restore();
}
async function armarReel(p, avisar) {
  avisar('Preparando el reel…'); await letra();
  if (!('VideoEncoder' in window)) throw new Error('Este navegador no puede armar reels. Abra esta página en Chrome (Android o computador) o en un iPhone actualizado.');
  const MB = await import(C.cut + 'mediabunny.min.js');
  const W = 1080, H = 1920;
  if (!(await MB.canEncodeVideo('avc', { width: W, height: H }))) throw new Error('Este equipo no puede armar el reel. Pruebe en otro celular o computador.');
  const ims = []; for (const v of p.productos) ims.push(await cargarImg(v.img));
  const lg = await cargarImg(C.marca.logo).catch(() => null);
  const c = document.createElement('canvas'); c.width = W; c.height = H; const x = c.getContext('2d');
  escena(x, W, H, p, p.productos[0], ims[0], lg, 1); const portada = await jpg(c);
  const out = new MB.Output({ format: new MB.Mp4OutputFormat({ fastStart: 'in-memory' }), target: new MB.BufferTarget() });
  const vs = new MB.CanvasSource(c, { codec: 'avc', bitrate: 6e6, keyFrameInterval: 2 }); out.addVideoTrack(vs, { frameRate: FPS });
  const dur = p.productos.length * SEG + CIERRE, N = Math.round(dur * FPS);
  let as = null; // pista de audio en silencio: algunas redes rechazan videos sin audio
  try { if (await MB.canEncodeAudio('aac')) { as = new MB.AudioBufferSource({ codec: 'aac', bitrate: 96e3 }); out.addAudioTrack(as); } } catch (e) { as = null; }
  await out.start();
  if (as) await as.add(new AudioBuffer({ length: Math.round(dur * 48000), numberOfChannels: 2, sampleRate: 48000 }));
  for (let n = 0; n < N; n++) {
    const t = n / FPS, i = Math.floor(t / SEG);
    if (i < p.productos.length) escena(x, W, H, p, p.productos[i], ims[i], lg, t - i * SEG); else cierre(x, W, H, p, lg, t - p.productos.length * SEG);
    await vs.add(t, 1 / FPS);
    if (n % 15 === 0) { avisar('Armando el reel… ' + Math.round(n / N * 100) + ' %'); await new Promise((r) => setTimeout(r)); }
  }
  await out.finalize();
  const blob = new Blob([out.target.buffer], { type: 'video/mp4' }), parte = C.parteMb * 1024 * 1024, partes = Math.ceil(blob.size / parte);
  const subida = [...crypto.getRandomValues(new Uint8Array(16))].map((b) => b.toString(16).padStart(2, '0')).join('');
  for (let i = 0; i < partes; i++) {
    avisar('Guardando el reel… ' + Math.round(i / partes * 100) + ' %');
    const d = new FormData(); d.append('subida', subida); d.append('parte', i); d.append('partes', partes); d.append('total', blob.size); d.append('archivo', blob.slice(i * parte, (i + 1) * parte), 'parte.bin');
    await pedir(C.subir, d);
  }
  const d = new FormData(); d.append('imagen', portada, 'portada.jpg'); d.append('plantilla', p.plantilla); d.append('subida', subida); d.append('duracion', dur.toFixed(2));
  return d;
}

let armando = false;
async function armarTodo() {
  if (armando) return; armando = true;
  try {
    for (;;) {
      const p = S.piezas.find((q) => !q.lista && !q.pub && q.estado !== 'rechazada' && !q.cambio.length && !S.fallas.has(q.id));
      if (!p) break;
      const avisar = (t) => { S.avance.set(p.id, t); const e = document.querySelector(`[data-pz="${p.id}"] .ct-img span`); if (e) e.textContent = t; };
      try {
        const d = p.tipo === 'reel' ? await armarReel(p, avisar) : await armarFoto(p, avisar);
        const act = S.piezas.find((q) => q.id === p.id);
        if (act && act.plantilla === p.plantilla && act.estado !== 'rechazada') poner((await pedir(ruta(p, 'archivo'), d)).pieza);
      } catch (e) { const act = S.piezas.find((q) => q.id === p.id); if (act && act.plantilla === p.plantilla) S.fallas.set(p.id, e.message || 'No se pudo armar.'); }
      S.avance.delete(p.id); repintar(p.id);
    }
  } finally { armando = false; contar(); }
}

/* ---------- Revisar ---------- */
const ESTADOS = { revisar: 'Por revisar', aprobada: 'Aprobada', programada: 'Programada', pendiente: 'Publicando…', procesando: 'Subiendo…', publicada: 'Publicada', parcial: 'Salió en una sola red', error: 'No se publicó' };
const estadoDe = (p) => (p.pub ? p.pub.estado : p.estado);
function tarjeta(p) {
  const falla = S.fallas.get(p.id), est = estadoDe(p);
  const vis = p.lista ? (p.tipo === 'reel' ? `<video src="${esc(p.video)}" poster="${esc(p.imagen)}" controls playsinline preload="none"></video>` : `<img src="${esc(p.imagen)}" alt="Pieza de ${esc(p.productos[0].nombre)}">`)
    : falla ? `<div class="p-3">${esc(falla)}<br><button type="button" class="btn btn-dark btn-sm mt-2" data-a="reintentar">Intentar de nuevo</button></div>` : `<span class="p-3">${esc(p.cambio.length ? 'Pendiente de actualizar' : S.avance.get(p.id) || 'En cola…')}</span>`;
  return `<article class="ct-pz" data-pz="${p.id}"><div class="ct-img ${p.tipo === 'reel' && p.lista ? 'v' : ''}">${vis}</div><div class="ct-cu">
    <div class="cab"><span>${p.tipo === 'reel' ? 'Reel' : 'Publicación'}</span><span class="ct-est ${esc(est)}">${esc(ESTADOS[est] || est)}</span></div>
    ${p.pub?.error ? `<div class="ct-aviso">${esc(p.pub.error)}</div>` : ''}
    ${p.cambio.length ? `<div class="ct-aviso">Cambió el precio o ya no se vende: ${esc(p.cambio.join(', '))}.<button type="button" class="btn btn-dark btn-sm w-100 mt-2" data-a="actualizar">Actualizar con los datos de hoy</button></div>` : ''}
    <textarea class="form-control" maxlength="2200" aria-label="Texto de la publicación">${esc(S.sucios.get(p.id) ?? p.texto)}</textarea>
    <div class="ct-pide" hidden><input class="form-control mt-2" maxlength="300" placeholder="¿Qué le cambio? Ej. más corto, más alegre" aria-label="Qué cambiar en el texto"><button type="button" class="btn btn-dark w-100 mt-2" data-a="otro">Escribir otro texto</button></div>
    <div class="ct-bot">${p.estado === 'aprobada' ? '<button type="button" class="btn btn-dark todo" data-a="programar">Programar</button>' : `<button type="button" class="btn btn-primary todo" data-a="aprobar" ${p.lista && !p.cambio.length ? '' : 'disabled'}>Aprobar</button>`}
      ${p.tipo === 'foto' ? '<button type="button" class="btn btn-light" data-a="plantilla">Otro diseño</button>' : ''}<button type="button" class="btn btn-light" data-a="pedir">Otro texto</button>
      ${p.lista ? `<a class="btn btn-light" href="${esc(p.tipo === 'reel' ? p.video : p.imagen)}" download="contenido-${p.id}.${p.tipo === 'reel' ? 'mp4' : 'jpg'}">Descargar</a>` : ''}<button type="button" class="btn btn-light" data-a="rechazar">Rechazar</button></div></div></article>`;
}
function pintarPiezas() {
  const l = enRevision();
  $('piezas').innerHTML = l.length ? l.map(tarjeta).join('') : '<div class="lp-box">No hay piezas para revisar. Vaya a <b>Crear</b> y escoja sus productos.</div>';
  contar();
}
function repintar(id) {
  const e = document.querySelector(`[data-pz="${id}"]`), p = S.piezas.find((q) => q.id === id);
  if (e && p && (!p.pub || p.pub.estado === 'error')) { const d = document.createElement('div'); d.innerHTML = tarjeta(p); e.replaceWith(d.firstElementChild); } else e?.remove();
  contar();
}
$('piezas').addEventListener('input', (e) => { if (e.target.tagName === 'TEXTAREA') S.sucios.set(Number(e.target.closest('[data-pz]').dataset.pz), e.target.value); });
$('piezas').addEventListener('change', (e) => { if (e.target.tagName === 'TEXTAREA') guardarTexto(Number(e.target.closest('[data-pz]').dataset.pz)).catch((x) => toast(x.message, true)); });
const guardando = new Map();
function guardarTexto(id) {
  const antes = guardando.get(id) || Promise.resolve();
  const t = antes.catch(() => {}).then(async () => {
    if (!S.sucios.has(id)) return;
    const p = S.piezas.find((q) => q.id === id), v = S.sucios.get(id);
    if (!p || v === p.texto) { S.sucios.delete(id); return; }
    const j = await pedir(ruta(p, 'texto'), { accion: 'guardar', texto: v });
    poner(j.pieza); if (S.sucios.get(id) === v) S.sucios.delete(id);
    const est = document.querySelector(`[data-pz="${id}"] .ct-est`); if (est) { est.className = 'ct-est revisar'; est.textContent = ESTADOS.revisar; }
    const b = document.querySelector(`[data-pz="${id}"] [data-a="programar"]`); if (b && j.pieza.estado === 'revisar') { b.dataset.a = 'aprobar'; b.className = 'btn btn-primary todo'; b.textContent = 'Aprobar'; }
    contar();
  });
  guardando.set(id, t); return t;
}
$('piezas').addEventListener('click', async (e) => {
  const b = e.target.closest('button[data-a]'); if (!b) return;
  const el = b.closest('[data-pz]'), id = Number(el.dataset.pz), a = b.dataset.a; let p = S.piezas.find((q) => q.id === id);
  if (a === 'pedir') { const d = el.querySelector('.ct-pide'); d.hidden = !d.hidden; if (!d.hidden) d.querySelector('input').focus(); return; }
  if (a === 'programar') return ir('programar');
  if (a === 'reintentar') { S.fallas.delete(id); repintar(id); return armarTodo(); }
  if (a === 'rechazar' && !b.dataset.seguro) { b.dataset.seguro = 1; b.textContent = '¿Seguro? Toque otra vez'; setTimeout(() => { if (b.isConnected) { delete b.dataset.seguro; b.textContent = 'Rechazar'; } }, 4000); return; }
  const txt = b.textContent; b.disabled = true;
  try {
    if (a === 'otro') { b.textContent = 'Escribiendo…'; const j = await pedir(ruta(p, 'texto'), { accion: 'otro', pedido: el.querySelector('.ct-pide input').value }); S.sucios.delete(id); poner(j.pieza); }
    else {
      if (a !== 'rechazar') await guardarTexto(id);
      p = S.piezas.find((q) => q.id === id);
      const j = a === 'aprobar' ? await pedir(ruta(p, 'estado'), { estado: 'aprobada' }) : a === 'rechazar' ? await pedir(ruta(p, 'estado'), { estado: 'rechazada' }) : await pedir(ruta(p, a), {});
      if (a === 'rechazar') { S.piezas = S.piezas.filter((q) => q.id !== id); S.sucios.delete(id); return pintarPiezas(); }
      if (a === 'actualizar') S.sucios.delete(id);
      poner(j.pieza); S.fallas.delete(id); if (a === 'aprobar') toast('Aprobada. Prográmela cuando quiera.');
    }
    repintar(id); armarTodo();
  } catch (x) { toast(x.message, true); if (b.isConnected) { b.disabled = false; b.textContent = txt; } }
});

/* ---------- Programar ---------- */
const local = (d) => new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
function pintarFilas() {
  const ap = S.piezas.filter((p) => p.estado === 'aprobada' && (!p.pub || p.pub.estado === 'error')), pub = S.piezas.filter((p) => p.pub && p.pub.estado !== 'error'), hay = !!$('cuenta');
  ap.forEach((p, i) => { if (!S.cuando.has(p.id)) { const d = new Date(); d.setDate(d.getDate() + 1 + i * 2); d.setHours(18, 0, 0, 0); S.cuando.set(p.id, local(d)); } });
  const nom = (p) => (p.tipo === 'reel' ? 'Reel: ' : '') + p.productos.map((v) => v.nombre).join(', ');
  $('filas').innerHTML = (ap.length ? ap.map((p) => `<div class="ct-fila" data-pz="${p.id}"><img src="${esc(p.imagen)}" alt=""><div><b>${esc(nom(p))}</b>${p.pub?.error ? `<div class="ct-aviso mt-1 mb-0">${esc(p.pub.error)}</div>` : ''}</div>
      <div class="ct-acc"><input type="datetime-local" class="form-control" style="max-width:235px" aria-label="Día y hora" value="${esc(S.cuando.get(p.id))}" min="${local(new Date(Date.now() + 5 * 60000))}"><button type="button" class="btn btn-primary" data-a="programar" ${hay ? '' : 'disabled'}>Programar</button><button type="button" class="btn btn-light" data-a="ahora" ${hay ? '' : 'disabled'}>Publicar ahora</button></div></div>`).join('')
      : '<div class="lp-box mb-3">No hay piezas aprobadas esperando. Apruebe una en <b>Revisar</b>.</div>')
    + pub.map((p) => `<div class="ct-fila" data-pz="${p.id}"><img src="${esc(p.imagen)}" alt=""><div><b>${esc(nom(p))}</b><div><span class="ct-est fw-bold ${esc(p.pub.estado)}">${esc(ESTADOS[p.pub.estado] || p.pub.estado)}</span> · ${esc(p.pub.redes)}${p.pub.cuando ? ' · ' + esc(p.pub.cuando) : ''}</div>${p.pub.error ? `<small>${esc(p.pub.error)}</small>` : ''}</div>
      <div class="ct-acc">${p.pub.fb ? `<a class="btn btn-light" target="_blank" rel="noopener" href="${esc(p.pub.fb)}">Ver en Facebook</a>` : ''}${p.pub.ig ? `<a class="btn btn-light" target="_blank" rel="noopener" href="${esc(p.pub.ig)}">Ver en Instagram</a>` : ''}${p.pub.estado === 'programada' ? '<button type="button" class="btn btn-light" data-a="cancelar">Cancelar</button>' : ''}</div></div>`).join('');
  contar();
}
$('filas').addEventListener('change', (e) => { if (e.target.type === 'datetime-local') S.cuando.set(Number(e.target.closest('[data-pz]').dataset.pz), e.target.value); });
$('filas').addEventListener('click', async (e) => {
  const b = e.target.closest('button[data-a]'); if (!b) return;
  const f = b.closest('[data-pz]'), p = S.piezas.find((q) => q.id === Number(f.dataset.pz)), a = b.dataset.a, txt = b.textContent;
  if (a !== 'programar' && !b.dataset.seguro) { b.dataset.seguro = 1; b.textContent = '¿Seguro? Toque otra vez'; setTimeout(() => { if (b.isConnected && !b.disabled) { delete b.dataset.seguro; b.textContent = txt; } }, 4000); return; }
  f.querySelectorAll('button').forEach((x) => { x.disabled = true; }); b.textContent = a === 'ahora' ? 'Publicando…' : 'Un momento…';
  try {
    const j = a === 'cancelar' ? await pedir(ruta(p, 'cancelar'), {}) : await pedir(ruta(p, 'publicar'), { cuando: a === 'ahora' ? 'ahora' : 'programar', programada_para: a === 'ahora' ? null : f.querySelector('input').value, cuenta_id: Number($('cuenta').value), en_facebook: $('enFb').checked, en_instagram: $('enIg').checked && !$('enIg').disabled });
    poner(j.pieza); toast(j.msg || 'Listo.');
  } catch (x) { toast(x.message, true); }
  pintarFilas();
});
function pintarCuenta() { if (!$('cuenta')) return; const ig = $('cuenta').selectedOptions[0]?.dataset.ig; $('enIg').disabled = !ig; if (!ig) $('enIg').checked = false; else $('enIg').checked = true; }
$('cuenta')?.addEventListener('change', pintarCuenta); pintarCuenta();
window.addEventListener('beforeunload', (e) => { if (S.sucios.size) e.preventDefault(); });

pintarMes(); pintarCrear(); contar();
ir(C.errores || !C.hayMarca ? 'marca' : location.hash.slice(1) || (enRevision().length ? 'revisar' : 'crear'));
armarTodo();
