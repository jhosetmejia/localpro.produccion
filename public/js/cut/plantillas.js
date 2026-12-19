/* LocalProCut · Plantillas de video y Kit de marca (como CapCut)
   2026-11-30 (Jhoset): escoger una plantilla → poner fotos (de "Mis productos" de LocalPro o de la galería) →
   revisar los textos → el video sale armado en el editor, con el logo, los colores, la letra y el cierre del negocio.
   Todo se dibuja en el equipo (canvas): nada se sube al servidor. */

let A = null; // funciones del editor (cut.js)
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

/* ---------- Kit de marca ---------- */
export const LETRAS = [
  { id: 'moderna', n: 'Moderna', f: (s) => `900 ${s}px Montserrat` },
  { id: 'llamativa', n: 'Llamativa', f: (s) => `800 ${s}px Unbounded` },
  { id: 'elegante', n: 'Elegante', f: (s) => `italic 700 ${s}px "Playfair Display"` },
  { id: 'sencilla', n: 'Sencilla', f: (s) => `800 ${s}px Figtree` },
  { id: 'maquina', n: 'Máquina', f: (s) => `700 ${s}px "Space Mono"` },
];
const PALETAS = [['#a6f34a', '#0b0d0c'], ['#ffe14d', '#1d1d1f'], ['#ff4fa3', '#2a0f1c'], ['#39d5ff', '#0b1d2a'], ['#ff7a1a', '#2b1406'], ['#ffffff', '#b0122b'], ['#d4af37', '#111111'], ['#2fd15a', '#ffffff']];
const KIT0 = { nombre: '', c1: '#a6f34a', c2: '#0b0d0c', letra: 'moderna', whatsapp: '', direccion: '', link: '', marcaAgua: true, cierre: true, tieneLogo: false };
let KIT = { ...KIT0 };
let LOGO = null; // ImageBitmap del logo
let NEG = null; // datos que manda LocalPro si la persona entró (negocio + productos)

function leerKit() { try { KIT = { ...KIT0, ...(JSON.parse(localStorage.getItem('cutMarca') || '{}')) }; } catch (e) { KIT = { ...KIT0 }; } }
function guardarKit() { try { localStorage.setItem('cutMarca', JSON.stringify(KIT)); } catch (e) { /* modo privado */ } }
export function kit() { return KIT; }
export function logo() { return LOGO; }
const letra = (id) => LETRAS.find(l => l.id === id) || LETRAS[0];

async function bajarImagen(url) {
  const r = await fetch(url, { credentials: 'same-origin' });
  if (!r.ok) throw new Error('No se pudo bajar la foto');
  const b = await r.blob();
  return new File([b], (url.split('/').pop() || 'foto').split('?')[0] || 'foto.jpg', { type: b.type || 'image/jpeg' });
}
async function cargarLogo() {
  LOGO = null;
  const f = await A.DB.get('archivos', 'marca_logo');
  if (f) { try { LOGO = await A.abrirImagen(f); } catch (e) { LOGO = null; } }
  KIT.tieneLogo = !!LOGO;
}
// Al abrir el editor: kit guardado en el equipo y, si entró a LocalPro, su negocio y productos (llenan lo que falte)
export async function iniciar(api) {
  A = api;
  leerKit();
  await cargarLogo();
  try {
    const r = await fetch('/cut/marca', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
    const j = await r.json();
    if (j.ok && j.negocio) {
      NEG = j;
      const n = j.negocio;
      let cambio = false;
      for (const [k, v] of [['nombre', n.nombre], ['whatsapp', n.telefono], ['direccion', n.direccion], ['link', n.link]]) if (!KIT[k] && v) { KIT[k] = v; cambio = true; }
      if (!LOGO && n.logo && !KIT.logoQuitado) {
        try { const f = await bajarImagen(n.logo); await A.DB.put('archivos', 'marca_logo', f, true); await cargarLogo(); cambio = true; } catch (e) { /* sin logo */ }
      }
      if (cambio) guardarKit();
    }
  } catch (e) { /* sin conexión o sin sesión: se trabaja con el kit del equipo */ }
}

/* ---------- dibujo de los gráficos (base 1080 px de ancho, 9:16) ---------- */
const BW = 1080, BH = 1920;
function lienzo(w, h) { const c = document.createElement('canvas'); c.width = w; c.height = h; return c; }
function luz(hex) { const [r, g, b] = [1, 3, 5].map(i => parseInt(hex.slice(i, i + 2), 16) / 255); return 0.2126 * r + 0.7152 * g + 0.0722 * b; }
const sobre = (hex) => luz(hex) > 0.6 ? '#0b0d0c' : '#ffffff';
function caja(x, X, Y, W, H, r) { x.beginPath(); x.moveTo(X + r, Y); x.arcTo(X + W, Y, X + W, Y + H, r); x.arcTo(X + W, Y + H, X, Y + H, r); x.arcTo(X, Y + H, X, Y, r); x.arcTo(X, Y, X + W, Y, r); x.closePath(); }
// Ajusta el tamaño de la letra para que el texto quepa en el ancho (y lo parte en 2 renglones si hace falta)
function medir(x, txt, fuente, tam, maxW, maxLin = 2) {
  for (let s = tam; s >= 26; s -= 4) {
    x.font = fuente(s);
    const pal = String(txt).split(/\s+/).filter(Boolean); const lin = []; let a = '';
    for (const p of pal) { const t = a ? a + ' ' + p : p; if (x.measureText(t).width <= maxW || !a) a = t; else { lin.push(a); a = p; } }
    if (a) lin.push(a);
    if (lin.length <= maxLin && lin.every(l => x.measureText(l).width <= maxW)) return { s, lin };
  }
  x.font = fuente(26); return { s: 26, lin: [String(txt).slice(0, 40)] };
}
function recortar(c) {
  // Quita lo transparente de los bordes para que la capa quede del tamaño justo
  const x = c.getContext('2d'); const d = x.getImageData(0, 0, c.width, c.height).data;
  let a = c.width, b = c.height, X = 0, Y = 0;
  for (let y = 0; y < c.height; y += 2) for (let i = 0; i < c.width; i += 2) if (d[(y * c.width + i) * 4 + 3] > 8) { if (i < a) a = i; if (i > X) X = i; if (y < b) b = y; if (y > Y) Y = y; }
  if (X <= a || Y <= b) return c;
  a = Math.max(0, a - 6); b = Math.max(0, b - 6); X = Math.min(c.width, X + 8); Y = Math.min(c.height, Y + 8);
  const o = lienzo(X - a, Y - b); o.getContext('2d').drawImage(c, a, b, X - a, Y - b, 0, 0, X - a, Y - b); return o;
}
// Texto grande con contorno (estilo TikTok/CapCut), opcionalmente en una caja de color e inclinado
function gTitulo(txt, { fondo = null, color = '#fff', tam = 150, giro = 0, maxW = 920, mayus = true, f = KIT.letra } = {}) {
  const c = lienzo(BW, 700), x = c.getContext('2d');
  const F = letra(f).f; const t = mayus ? String(txt).toLocaleUpperCase('es') : String(txt);
  const m = medir(x, t, F, tam, maxW - (fondo ? 80 : 0));
  x.translate(BW / 2, 350); x.rotate(giro);
  x.font = F(m.s); x.textAlign = 'center'; x.textBaseline = 'middle'; x.lineJoin = 'round';
  const lh = m.s * 1.08, h = lh * m.lin.length;
  if (fondo) {
    const w = Math.max(...m.lin.map(l => x.measureText(l).width)) + 80;
    x.fillStyle = 'rgba(0,0,0,.25)'; caja(x, -w / 2 + 10, -h / 2 - 28 + 14, w, h + 56, 28); x.fill();
    x.fillStyle = fondo; caja(x, -w / 2, -h / 2 - 28, w, h + 56, 28); x.fill();
  }
  m.lin.forEach((l, i) => {
    const y = -h / 2 + lh * (i + 0.5);
    if (!fondo) { x.strokeStyle = '#000'; x.lineWidth = m.s * 0.16; x.strokeText(l, 0, y); }
    x.fillStyle = color; x.fillText(l, 0, y);
  });
  return recortar(c);
}
// Franja con el nombre del producto (abajo)
function gNombre(txt, sub = '') {
  const c = lienzo(BW, 520), x = c.getContext('2d'); const F = letra(KIT.letra).f;
  const m = medir(x, txt, F, 78, 860);
  const lh = m.s * 1.1; const hs = sub ? 54 : 0; const h = lh * m.lin.length + hs + 60;
  x.fillStyle = KIT.c2; x.globalAlpha = 0.88; caja(x, 60, 260 - h / 2, 960, h, 30); x.fill(); x.globalAlpha = 1;
  x.fillStyle = KIT.c1; caja(x, 60, 260 - h / 2, 14, h, 7); x.fill();
  x.fillStyle = sobre(KIT.c2); x.font = F(m.s); x.textAlign = 'left'; x.textBaseline = 'middle';
  m.lin.forEach((l, i) => x.fillText(l, 110, 260 - h / 2 + 30 + lh * (i + 0.5)));
  if (sub) { x.font = `700 40px Figtree`; x.globalAlpha = 0.85; x.fillText(sub, 110, 260 + h / 2 - 30 - 22); x.globalAlpha = 1; }
  return recortar(c);
}
// Sello con el precio (y el precio de antes tachado)
function gPrecio(precio, antes = '') {
  const c = lienzo(560, 560), x = c.getContext('2d');
  x.translate(280, 280); x.rotate(-0.12);
  const R = 220, picos = 18;
  x.beginPath();
  for (let i = 0; i < picos * 2; i++) { const r = i % 2 ? R : R * 0.88, a = Math.PI * i / picos; x.lineTo(Math.cos(a) * r, Math.sin(a) * r); }
  x.closePath(); x.fillStyle = 'rgba(0,0,0,.28)'; x.save(); x.translate(8, 10); x.fill(); x.restore();
  x.fillStyle = KIT.c1; x.fill();
  const col = sobre(KIT.c1); x.fillStyle = col; x.textAlign = 'center'; x.textBaseline = 'middle';
  const m = medir(x, precio, (s) => `900 ${s}px Montserrat`, 110, 320, 1);
  x.font = `900 ${m.s}px Montserrat`; x.fillText(m.lin[0], 0, antes ? 22 : 0);
  if (antes) {
    x.font = '700 46px Montserrat'; x.globalAlpha = 0.75; x.fillText(antes, 0, -62);
    const w = x.measureText(antes).width; x.fillRect(-w / 2 - 6, -64, w + 12, 6); x.globalAlpha = 1;
  }
  return c;
}
// Botón de llamado: "Pide por WhatsApp 300 123 4567"
function gBoton(txt, num = '') {
  const c = lienzo(BW, 260), x = c.getContext('2d');
  x.font = '800 54px Figtree'; const t1 = txt; const t2 = num;
  const w = Math.min(980, Math.max(x.measureText(t1).width, (x.font = '900 60px Montserrat', x.measureText(t2).width)) + 200);
  const X = (BW - w) / 2;
  x.fillStyle = 'rgba(0,0,0,.25)'; caja(x, X + 6, 38, w, t2 ? 190 : 130, 95); x.fill();
  x.fillStyle = '#25d366'; caja(x, X, 30, w, t2 ? 190 : 130, 95); x.fill();
  // ícono de chat
  const cx = X + 90, cy = 30 + (t2 ? 95 : 65);
  x.fillStyle = '#fff'; x.beginPath(); x.arc(cx, cy, 44, 0, Math.PI * 2); x.fill();
  x.beginPath(); x.moveTo(cx - 34, cy + 26); x.lineTo(cx - 48, cy + 50); x.lineTo(cx - 14, cy + 40); x.fill();
  x.fillStyle = '#25d366'; x.font = '900 44px Figtree'; x.textAlign = 'center'; x.textBaseline = 'middle'; x.fillText('✆', cx, cy + 2);
  x.fillStyle = '#fff'; x.textAlign = 'left';
  x.font = '800 54px Figtree'; x.fillText(t1, X + 160, t2 ? 30 + 62 : 30 + 65);
  if (t2) { x.font = '900 60px Montserrat'; x.fillText(t2, X + 160, 30 + 132); }
  return recortar(c);
}
// Logo redondeado para la marca de agua
function gLogo(tam = 260) {
  if (!LOGO) return null;
  const k = tam / Math.max(LOGO.width, LOGO.height), w = Math.round(LOGO.width * k), h = Math.round(LOGO.height * k);
  const c = lienzo(w + 24, h + 24), x = c.getContext('2d');
  x.fillStyle = 'rgba(255,255,255,.92)'; caja(x, 0, 0, w + 24, h + 24, 26); x.fill();
  x.drawImage(LOGO, 12, 12, w, h);
  return c;
}
// Etiqueta pequeña (fecha, lugar, "Hoy")
function gEtiqueta(txt, fondo = KIT.c1) {
  const c = lienzo(BW, 200), x = c.getContext('2d');
  x.font = '800 56px Montserrat'; const w = Math.min(1000, x.measureText(txt).width + 90);
  x.fillStyle = fondo; caja(x, (BW - w) / 2, 40, w, 110, 55); x.fill();
  x.fillStyle = sobre(fondo); x.textAlign = 'center'; x.textBaseline = 'middle'; x.fillText(txt, BW / 2, 96);
  return recortar(c);
}
// Cierre a pantalla completa con los datos del negocio
export function gCierre(op = {}) {
  const c = lienzo(BW, BH), x = c.getContext('2d');
  const g = x.createLinearGradient(0, 0, 0, BH); g.addColorStop(0, KIT.c2); g.addColorStop(1, mezclar(KIT.c2, '#000000', 0.45));
  x.fillStyle = g; x.fillRect(0, 0, BW, BH);
  x.globalAlpha = 0.16; x.fillStyle = KIT.c1; x.beginPath(); x.arc(BW * 0.9, 220, 330, 0, Math.PI * 2); x.fill(); x.beginPath(); x.arc(80, BH - 160, 260, 0, Math.PI * 2); x.fill(); x.globalAlpha = 1;
  let y = 520;
  if (LOGO) {
    const k = 380 / Math.max(LOGO.width, LOGO.height), w = LOGO.width * k, h = LOGO.height * k;
    x.fillStyle = '#fff'; caja(x, (BW - w) / 2 - 30, y - h / 2 - 30, w + 60, h + 60, 40); x.fill();
    x.drawImage(LOGO, (BW - w) / 2, y - h / 2, w, h); y += h / 2 + 130;
  } else y = 700;
  const F = letra(KIT.letra).f, col = sobre(KIT.c2);
  if (KIT.nombre) { const m = medir(x, KIT.nombre, F, 104, 940); x.font = F(m.s); x.fillStyle = col; x.textAlign = 'center'; x.textBaseline = 'middle'; m.lin.forEach((l, i) => x.fillText(l, BW / 2, y + i * m.s * 1.1)); y += m.lin.length * m.s * 1.1 + 40; }
  const frase = op.frase || 'Pídelo ya';
  x.font = '800 60px Figtree'; x.fillStyle = KIT.c1; x.fillText(frase, BW / 2, y); y += 110;
  if (KIT.whatsapp) { const b = gBoton('WhatsApp', KIT.whatsapp); x.drawImage(b, (BW - b.width) / 2, y); y += b.height + 60; }
  x.fillStyle = col; x.globalAlpha = 0.9; x.font = '700 46px Figtree';
  if (KIT.direccion) { const m = medir(x, '📍 ' + KIT.direccion, (s) => `700 ${s}px Figtree`, 46, 940); x.font = `700 ${m.s}px Figtree`; m.lin.forEach(l => { x.fillText(l, BW / 2, y); y += m.s * 1.3; }); y += 20; }
  if (KIT.link) { x.font = '800 48px Figtree'; x.fillStyle = KIT.c1; x.fillText(KIT.link, BW / 2, y); }
  x.globalAlpha = 1;
  return c;
}
function mezclar(a, b, k) { const p = (h) => [1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16)); const A1 = p(a), B1 = p(b); return '#' + A1.map((v, i) => Math.round(v + (B1[i] - v) * k).toString(16).padStart(2, '0')).join(''); }

/* ---------- las plantillas ----------
   Cada una arma: diapositivas (una por foto, con zoom suave), gráficos encima de cada una y el cierre. */
const hoy = () => new Date().toLocaleDateString('es-CO', { weekday: 'long', day: 'numeric', month: 'long' });
export const PLANTILLAS = [
  { id: 'promo', n: 'Promo de producto', cat: 'ventas', emo: '🛍️', fotos: [1, 6], dur: 2.6, trans: 'zoom',
    desc: 'Cada producto con su nombre y su precio en un sello que salta. Ideal para ofertas.',
    campos: [['titulo', 'Título', '¡OFERTA!'], ['cta', 'Frase del final', 'Pídelo ya por WhatsApp']], porFoto: true,
    armar: (d) => d.fotos.map((f, i) => ({ capas: [
      ...(i === 0 && d.titulo ? [{ g: gTitulo(d.titulo, { fondo: KIT.c1, color: sobre(KIT.c1), giro: -0.06 }), x: 0.5, y: 0.2, w: 820, hasta: 1.6 }] : []),
      ...(f.nombre ? [{ g: gNombre(f.nombre), x: 0.5, y: 0.8, w: 960, desde: 0.25 }] : []),
      ...(f.precio ? [{ g: gPrecio(f.precio, f.antes), x: 0.74, y: 0.62, w: 400, desde: 0.5 }] : []),
    ] })) },
  { id: 'nuevo', n: 'Nuevo en la tienda', cat: 'ventas', emo: '✨', fotos: [1, 8], dur: 2.4, trans: 'destello',
    desc: 'Presenta lo que acaba de llegar con un título llamativo y el nombre de cada producto.',
    campos: [['titulo', 'Título', '¡NUEVO!'], ['cta', 'Frase del final', 'Ven por el tuyo']], porFoto: true,
    armar: (d) => d.fotos.map((f, i) => ({ capas: [
      ...(d.titulo ? [{ g: gTitulo(d.titulo, { color: KIT.c1, tam: i === 0 ? 190 : 120 }), x: 0.5, y: i === 0 ? 0.42 : 0.12, w: i === 0 ? 920 : 560, hasta: i === 0 ? 1.4 : null }] : []),
      ...(f.nombre ? [{ g: gNombre(f.nombre, f.precio || ''), x: 0.5, y: 0.82, w: 960, desde: i === 0 ? 1.0 : 0.2 }] : []),
    ] })) },
  { id: 'menu', n: 'Menú del día', cat: 'comida', emo: '🍔', fotos: [1, 6], dur: 2.8, trans: 'izq',
    desc: 'Para restaurantes: el menú de hoy con cada plato y su precio.',
    campos: [['titulo', 'Título', 'MENÚ DEL DÍA'], ['fecha', 'Fecha', hoy()], ['cta', 'Frase del final', 'Pide a domicilio']], porFoto: true,
    armar: (d) => d.fotos.map((f, i) => ({ capas: [
      ...(i === 0 ? [{ g: gTitulo(d.titulo || 'MENÚ DEL DÍA', { fondo: KIT.c2, color: KIT.c1, tam: 120 }), x: 0.5, y: 0.13, w: 900 }, ...(d.fecha ? [{ g: gEtiqueta(d.fecha), x: 0.5, y: 0.24, w: 760, desde: 0.3 }] : [])] : []),
      ...(f.nombre ? [{ g: gNombre(f.nombre), x: 0.5, y: 0.8, w: 960, desde: 0.2 }] : []),
      ...(f.precio ? [{ g: gPrecio(f.precio, f.antes), x: 0.78, y: 0.6, w: 330, desde: 0.45 }] : []),
    ] })) },
  { id: 'evento', n: 'Evento', cat: 'eventos', emo: '🎤', fotos: [1, 5], dur: 2.6, trans: 'zoomin',
    desc: 'Anuncia tu evento con el nombre, la fecha y el lugar. Al final, dónde comprar las entradas.',
    campos: [['titulo', 'Nombre del evento', ''], ['fecha', 'Fecha y hora', ''], ['lugar', 'Lugar', ''], ['cta', 'Frase del final', 'Entradas ya a la venta']], porFoto: false,
    armar: (d) => d.fotos.map((f, i) => ({ capas: i === 0 ? [
      ...(d.titulo ? [{ g: gTitulo(d.titulo, { color: '#fff', tam: 160 }), x: 0.5, y: 0.4, w: 960 }] : []),
      ...(d.fecha ? [{ g: gEtiqueta('📅 ' + d.fecha), x: 0.5, y: 0.56, w: 860, desde: 0.5 }] : []),
      ...(d.lugar ? [{ g: gEtiqueta('📍 ' + d.lugar, KIT.c2), x: 0.5, y: 0.65, w: 860, desde: 0.8 }] : []),
    ] : [
      ...(d.fecha ? [{ g: gEtiqueta('📅 ' + d.fecha), x: 0.5, y: 0.85, w: 760 }] : []),
    ] })) },
  { id: 'catalogo', n: 'Catálogo rápido', cat: 'ventas', emo: '⚡', fotos: [3, 10], dur: 1.3, trans: 'barrido',
    desc: 'Muchos productos en pocos segundos, al ritmo, con el precio de cada uno.',
    campos: [['titulo', 'Título', 'MIRA TODO LO QUE TENEMOS'], ['cta', 'Frase del final', 'Escríbenos y te lo llevamos']], porFoto: true,
    armar: (d) => d.fotos.map((f, i) => ({ capas: [
      ...(i === 0 && d.titulo ? [{ g: gTitulo(d.titulo, { tam: 120 }), x: 0.5, y: 0.2, w: 940 }] : []),
      ...(f.precio ? [{ g: gEtiqueta(f.precio, KIT.c1), x: 0.5, y: 0.85, w: 520 }] : []),
    ] })) },
  { id: 'abierto', n: 'Abrimos hoy', cat: 'negocios', emo: '🏪', fotos: [1, 4], dur: 2.6, trans: 'disolver',
    desc: 'Cuenta que estás abierto, tu horario y dónde encontrarte.',
    campos: [['titulo', 'Título', '¡ESTAMOS ABIERTOS!'], ['horario', 'Horario', 'Lunes a sábado · 8 a. m. a 7 p. m.'], ['cta', 'Frase del final', 'Te esperamos']], porFoto: false,
    armar: (d) => d.fotos.map((f, i) => ({ capas: [
      ...(i === 0 && d.titulo ? [{ g: gTitulo(d.titulo, { fondo: KIT.c1, color: sobre(KIT.c1), tam: 120, giro: -0.04 }), x: 0.5, y: 0.3, w: 900 }] : []),
      ...(d.horario ? [{ g: gEtiqueta('🕒 ' + d.horario, KIT.c2), x: 0.5, y: 0.84, w: 960, desde: 0.3 }] : []),
    ] })) },
];
const CATS = [['todo', 'Para ti'], ['ventas', 'Ventas'], ['comida', 'Restaurantes'], ['eventos', 'Eventos'], ['negocios', 'Negocios']];

/* ---------- vista previa de cada plantilla (con una foto del catálogo si la hay) ---------- */
async function portada(p, foto) {
  await fuentes();
  const c = lienzo(BW, BH), x = c.getContext('2d');
  if (foto) {
    const k = Math.max(BW / foto.width, BH / foto.height); const w = foto.width * k, h = foto.height * k;
    x.filter = 'blur(30px) brightness(.7)'; x.drawImage(foto, (BW - w) / 2, (BH - h) / 2, w, h); x.filter = 'none';
    const k2 = Math.min(BW / foto.width, BH / foto.height) * 0.98; const w2 = foto.width * k2, h2 = foto.height * k2;
    x.drawImage(foto, (BW - w2) / 2, (BH - h2) / 2, w2, h2);
  } else {
    const g = x.createLinearGradient(0, 0, BW, BH); g.addColorStop(0, mezclar(KIT.c2, KIT.c1, 0.35)); g.addColorStop(1, KIT.c2);
    x.fillStyle = g; x.fillRect(0, 0, BW, BH);
    x.font = '520px "Apple Color Emoji","Segoe UI Emoji","Noto Color Emoji",sans-serif'; x.textAlign = 'center'; x.textBaseline = 'middle'; x.fillText(p.emo, BW / 2, BH * 0.47);
  }
  const ej = { nombre: NEG?.productos?.[0]?.nombre || 'Nombre del producto', precio: NEG?.productos?.[0]?.precio || '$49.900', antes: '' };
  const d = { fotos: [ej], ...Object.fromEntries(p.campos.map(([k, , v]) => [k, v || ({ titulo: 'MI EVENTO', fecha: 'Sábado 12 · 8 p. m.', lugar: 'Pasto' }[k] || '')])) };
  for (const k of p.armar(d)[0].capas) { const w = k.w, h = k.g.height * w / k.g.width; x.drawImage(k.g, k.x * BW - w / 2, k.y * BH - h / 2, w, h); }
  const o = lienzo(270, 480); o.getContext('2d').drawImage(c, 0, 0, 270, 480);
  return o.toDataURL('image/jpeg', 0.82);
}
let fuentesP = null;
function fuentes() {
  fuentesP ||= Promise.all(['900 60px Montserrat', '800 60px Unbounded', 'italic 700 60px "Playfair Display"', '800 60px Figtree', '700 60px Figtree', '700 60px "Space Mono"'].map(f => document.fonts.load(f).catch(() => {})));
  return fuentesP;
}

/* ---------- pantallas (como CapCut) ---------- */
function pantalla(html, cls = '') {
  cerrar();
  const m = document.createElement('div'); m.className = 'cut-pl ' + cls; m.id = 'cutPl'; m.innerHTML = html;
  document.body.appendChild(m);
  return m;
}
function cerrar() { $('#cutPl')?.remove(); }
const flechaAtras = '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>';

export async function abrirPlantillas(cat = 'todo') {
  A.contar?.('plantillas_abrio');
  const m = pantalla(`
    <header class="cut-pl-top"><button type="button" class="ic" data-x aria-label="Volver">${flechaAtras}</button><b>Plantillas</b><button type="button" class="cut-pl-kit" data-kit>🎨 Kit de marca</button></header>
    <div class="cut-pl-buscar"><input type="search" placeholder="Buscar plantillas" data-q></div>
    <div class="cut-pl-cats">${CATS.map(([id, n]) => `<button type="button" data-cat="${id}" class="${id === cat ? 'on' : ''}">${n}</button>`).join('')}</div>
    ${NEG?.productos?.length ? '' : `<p class="cut-pl-nota">💡 ${NEG ? 'Agregue fotos a sus productos en LocalPro y aparecen aquí para armar videos en segundos.' : '<a href="/login" target="_blank" rel="noopener">Entre a LocalPro</a> y las plantillas se arman solas con las fotos, precios y logo de su negocio.'}</p>`}
    <div class="cut-pl-grid" data-grid></div>`);
  const pintar = () => {
    const c = $('[data-cat].on', m).dataset.cat, q = $('[data-q]', m).value.trim().toLowerCase();
    const l = PLANTILLAS.filter(p => (c === 'todo' || p.cat === c) && (!q || (p.n + ' ' + p.desc).toLowerCase().includes(q)));
    $('[data-grid]', m).innerHTML = l.length ? l.map(p => `<button type="button" class="cut-pl-card" data-pl="${p.id}"><span class="cut-pl-img"><img alt="" data-por="${p.id}"><i class="dur">${segs(p)}</i></span><b>${esc(p.n)}</b><small>${p.fotos[0] === p.fotos[1] ? p.fotos[0] : p.fotos[0] + '-' + p.fotos[1]} fotos</small></button>`).join('') : '<p class="cut-pl-nota">No hay plantillas con ese nombre.</p>';
    cargarPortadas(m);
  };
  $('.cut-pl-cats', m).onclick = (e) => { const b = e.target.closest('[data-cat]'); if (!b) return; $$('[data-cat]', m).forEach(x => x.classList.toggle('on', x === b)); pintar(); };
  $('[data-q]', m).oninput = pintar;
  $('[data-x]', m).onclick = cerrar;
  $('[data-kit]', m).onclick = () => abrirKit(() => abrirPlantillas(cat));
  $('[data-grid]', m).onclick = (e) => { const b = e.target.closest('[data-pl]'); if (b) verPlantilla(PLANTILLAS.find(p => p.id === b.dataset.pl)); };
  pintar();
}
const segs = (p) => { const s = Math.round(p.dur * Math.min(p.fotos[1], Math.max(p.fotos[0], 4)) + (KIT.cierre ? 3 : 0)); return `0:${String(s).padStart(2, '0')}`; };
const PORT = {};
let fotoMuestra = null;
async function cargarPortadas(m) {
  if (NEG?.productos?.[0] && fotoMuestra === null) { fotoMuestra = false; try { fotoMuestra = await A.abrirImagen(await bajarImagen(NEG.productos[0].foto)); } catch (e) { fotoMuestra = false; } }
  for (const img of $$('[data-por]', m)) {
    const id = img.dataset.por;
    PORT[id] ||= await portada(PLANTILLAS.find(p => p.id === id), fotoMuestra || null).catch(() => '');
    img.src = PORT[id];
  }
}
function verPlantilla(p) {
  const m = pantalla(`
    <header class="cut-pl-top"><button type="button" class="ic" data-x aria-label="Volver">${flechaAtras}</button><b>${esc(p.n)}</b><span></span></header>
    <div class="cut-pl-ver"><span class="cut-pl-img grande"><img alt="" data-por="${p.id}"></span>
      <div class="cut-pl-info"><h3>${esc(p.n)}</h3><p>${esc(p.desc)}</p><small>${p.fotos[0]}-${p.fotos[1]} fotos · ${segs(p)} · con ${LOGO ? 'su logo, ' : ''}sus colores${KIT.cierre ? ' y cierre con sus datos' : ''}</small></div>
    </div>
    <div class="cut-pl-pie"><button type="button" class="cut-pl-usar" data-usar>Usar plantilla</button></div>`, 'ver');
  cargarPortadas(m);
  $('[data-x]', m).onclick = () => abrirPlantillas(p.cat);
  $('[data-usar]', m).onclick = () => elegirFotos(p);
}
// Escoger fotos: "Mis productos" (de LocalPro) o "Galería" (del equipo). Se numeran en el orden en que se tocan, como CapCut.
function elegirFotos(p) {
  const sel = []; // {tipo:'prod'|'archivo', prod?, file?, url}
  const prods = NEG?.productos || [];
  const m = pantalla(`
    <header class="cut-pl-top"><button type="button" class="ic" data-x aria-label="Volver">${flechaAtras}</button><b>Seleccione ${p.fotos[0] === p.fotos[1] ? p.fotos[0] : p.fotos[0] + ' a ' + p.fotos[1]} fotos</b><span></span></header>
    <div class="cut-pl-cats"><button type="button" data-fuente="prod" class="${prods.length ? 'on' : ''}" ${prods.length ? '' : 'hidden'}>Mis productos</button><button type="button" data-fuente="gal" class="${prods.length ? '' : 'on'}">Galería</button></div>
    <div class="cut-pl-fotos" data-fotos></div>
    <div class="cut-pl-bandeja"><div class="cut-pl-sel" data-sel></div><button type="button" class="cut-pl-usar" data-sig disabled>Siguiente</button></div>
    <input type="file" accept="image/*" multiple hidden data-arch>`, 'fotos');
  const pintarFotos = () => {
    const f = $('[data-fuente].on', m).dataset.fuente;
    const caja = $('[data-fotos]', m);
    if (f === 'prod') {
      caja.innerHTML = `<div class="cut-pl-g3">${prods.map(x => { const i = sel.findIndex(s => s.prod?.id === x.id); return `<button type="button" class="cut-pl-foto ${i >= 0 ? 'on' : ''}" data-prod="${x.id}"><img src="${esc(x.foto)}" alt="" loading="lazy"><i>${i >= 0 ? i + 1 : ''}</i><small>${esc(x.nombre)}${x.precio ? ' · ' + esc(x.precio) : ''}</small></button>`; }).join('')}</div>`;
    } else {
      const arch = sel.filter(s => s.tipo === 'archivo');
      caja.innerHTML = `<button type="button" class="cut-pl-gal" data-abrir>＋ Escoger fotos de la galería</button>${arch.length ? `<div class="cut-pl-g3">${arch.map(s => `<button type="button" class="cut-pl-foto on" data-quitar="${sel.indexOf(s)}"><img src="${s.url}" alt=""><i>${sel.indexOf(s) + 1}</i></button>`).join('')}</div>` : '<p class="cut-pl-nota">Use fotos de sus productos, de su local o de su evento. Verticales se ven mejor.</p>'}`;
    }
    $('[data-sel]', m).innerHTML = sel.map((s, i) => `<span><img src="${s.url}" alt=""><button type="button" data-quitar="${i}" aria-label="Quitar">✕</button></span>`).join('') || `<small>Toque las fotos en el orden en que quiere que salgan</small>`;
    const b = $('[data-sig]', m); b.disabled = sel.length < p.fotos[0]; b.textContent = sel.length ? `Siguiente (${sel.length})` : 'Siguiente';
  };
  m.onclick = (e) => {
    const t = e.target;
    if (t.closest('[data-x]')) return verPlantilla(p);
    const fu = t.closest('[data-fuente]'); if (fu) { $$('[data-fuente]', m).forEach(x => x.classList.toggle('on', x === fu)); return pintarFotos(); }
    const q = t.closest('[data-quitar]'); if (q) { const [s] = sel.splice(+q.dataset.quitar, 1); if (s?.tipo === 'archivo') URL.revokeObjectURL(s.url); return pintarFotos(); }
    if (t.closest('[data-abrir]')) return $('[data-arch]', m).click();
    const pr = t.closest('[data-prod]');
    if (pr) {
      const x = prods.find(y => y.id === +pr.dataset.prod); const i = sel.findIndex(s => s.prod?.id === x.id);
      if (i >= 0) sel.splice(i, 1); else if (sel.length >= p.fotos[1]) A.aviso(`Esta plantilla lleva hasta ${p.fotos[1]} fotos`); else sel.push({ tipo: 'prod', prod: x, url: x.foto });
      return pintarFotos();
    }
    if (t.closest('[data-sig]')) return textos(p, sel);
  };
  $('[data-arch]', m).onchange = (e) => {
    for (const f of [...e.target.files]) { if (sel.length >= p.fotos[1]) { A.aviso(`Esta plantilla lleva hasta ${p.fotos[1]} fotos`); break; } sel.push({ tipo: 'archivo', file: f, url: URL.createObjectURL(f) }); }
    e.target.value = ''; pintarFotos();
  };
  pintarFotos();
}
// Revisar textos antes de armar (vienen llenos con el catálogo y el kit de marca)
function textos(p, sel) {
  const m = pantalla(`
    <header class="cut-pl-top"><button type="button" class="ic" data-x aria-label="Volver">${flechaAtras}</button><b>Textos</b><span></span></header>
    <div class="cut-pl-form">
      ${p.campos.map(([k, n, v]) => `<label>${esc(n)}<input data-c="${k}" maxlength="60" value="${esc(v)}" placeholder="${esc(n)}"></label>`).join('')}
      ${p.porFoto ? sel.map((s, i) => `<div class="cut-pl-fila"><img src="${s.url}" alt=""><div><input data-n="${i}" maxlength="50" placeholder="Nombre (opcional)" value="${esc(s.prod?.nombre || '')}"><input data-p="${i}" maxlength="20" placeholder="Precio (opcional)" value="${esc(s.prod?.precio || '')}"></div></div>`).join('') : ''}
      <div class="cut-pl-marca"><span>🎨 ${LOGO ? 'Con su logo, ' : 'Con '}sus colores <i style="background:${KIT.c1}"></i><i style="background:${KIT.c2}"></i>${KIT.cierre ? ' y cierre con sus datos' : ''}</span><button type="button" data-kit>Editar kit</button></div>
    </div>
    <div class="cut-pl-pie"><button type="button" class="cut-pl-usar" data-crear>Crear video</button></div>`, 'textos');
  $('[data-x]', m).onclick = () => elegirFotos(p);
  $('[data-kit]', m).onclick = () => abrirKit(() => textos(p, sel));
  $('[data-crear]', m).onclick = async () => {
    const d = Object.fromEntries(p.campos.map(([k]) => [k, $(`[data-c="${k}"]`, m).value.trim()]));
    d.fotos = sel.map((s, i) => ({ ...s, nombre: p.porFoto ? $(`[data-n="${i}"]`, m).value.trim() : '', precio: p.porFoto ? $(`[data-p="${i}"]`, m).value.trim() : '', antes: s.prod?.antes || '' }));
    await crear(p, d);
  };
}

/* ---------- armar el video en el editor ---------- */
async function archivoDeCanvas(c, nombre) {
  const b = await new Promise(ok => c.toBlob(ok, 'image/png'));
  return new File([b], nombre, { type: 'image/png' });
}
async function crear(p, d) {
  if (A.S.clips.length && !(await A.preguntar('¿Crear el video con la plantilla?', 'El video que tiene abierto queda guardado en "Mis proyectos".', 'Crear video'))) return;
  A.cargandoMsg('Armando su video…');
  try {
    await fuentes();
    if (A.S.clips.length) await A.guardarYa();
    A.limpiarEditor();
    $('#cutVacio').hidden = true;
    cerrar();
    const S = A.S;
    S.aspecto = '9:16'; S.fondo = { modo: 'desenfoque', color: '#000000' };
    S.proy = 'p_' + A.uid();
    S.proyNombre = p.n + ' · ' + new Date().toLocaleDateString('es-CO', { day: 'numeric', month: 'short' });
    const plan = p.armar(d);
    // 1) diapositivas
    for (let i = 0; i < d.fotos.length; i++) {
      const s = d.fotos[i];
      const file = s.file || await bajarImagen(s.prod.foto);
      const dur = p.dur;
      const zin = i % 2 === 0;
      const c = { id: A.uid(), fileId: A.uid(), file, nombre: s.prod?.nombre || file.name, tipo: 'imagen', in: 0, out: dur, dur, mute: false,
        trans: { tipo: i < d.fotos.length - 1 || KIT.cierre ? p.trans : 'ninguna', dur: Math.min(0.45, dur / 4) },
        kf: [{ t: 0, z: zin ? 1 : 1.12, x: 0, y: 0 }, { t: dur, z: zin ? 1.12 : 1, x: 0, y: 0 }] };
      await A.prepararClip(c);
      S.clips.push(A.reg(c));
      await A.DB.put('archivos', c.fileId, file);
    }
    // 2) cierre con los datos del negocio
    if (KIT.cierre && (KIT.nombre || KIT.whatsapp || LOGO)) {
      const file = await archivoDeCanvas(gCierre({ frase: d.cta || 'Pídelo ya' }), 'cierre.png');
      const c = { id: A.uid(), fileId: A.uid(), file, nombre: 'Cierre', tipo: 'imagen', in: 0, out: 3, dur: 3, mute: false, trans: { tipo: 'ninguna', dur: 0.5 }, anim: { in: 'acercar', dur: 0.5 } };
      await A.prepararClip(c); S.clips.push(A.reg(c)); await A.DB.put('archivos', c.fileId, file);
    }
    // 3) gráficos encima de cada diapositiva (con los tiempos reales, ya con las transiciones)
    const L = A.lay();
    const pon = async (g, x, y, w, ini, fin, nombre) => {
      const file = await archivoDeCanvas(g, nombre + '.png');
      const k = { id: A.uid(), tipo: 'imagen', file, fileId: A.uid(), nombre, start: ini, end: Math.max(ini + 0.3, fin), x, y, tam: w / BW, op: 1 };
      await A.cargarCapaImagen(k); await A.DB.put('archivos', k.fileId, file);
      S.capas.push(A.reg(k));
    };
    for (let i = 0; i < plan.length; i++) {
      const ini = L.start[i], fin = ini + A.largo(S.clips[i]);
      for (const g of plan[i].capas) await pon(g.g, g.x, g.y, g.w, ini + (g.desde || 0), g.hasta ? ini + g.hasta : fin - 0.05, 'Texto');
    }
    // 4) marca de agua con el logo (todo el video menos el cierre) y llamado a WhatsApp en la última foto
    const finFotos = L.start[d.fotos.length - 1] + A.largo(S.clips[d.fotos.length - 1]);
    if (KIT.marcaAgua && LOGO) await pon(gLogo(220), 0.86, 0.07, 190, 0, finFotos, 'Logo');
    if (!KIT.cierre && KIT.whatsapp && d.cta) await pon(gBoton(d.cta, KIT.whatsapp), 0.5, 0.66, 900, L.start[d.fotos.length - 1] + 0.3, finFotos, 'WhatsApp');
    A.listo();
    A.contar?.('plantilla_uso', { id: p.id, fotos: d.fotos.length, catalogo: d.fotos.filter(f => f.prod).length });
    A.aviso('¡Listo! 🎬 Su video quedó armado. Cambie lo que quiera y toque Exportar');
  } catch (e) {
    A.cargandoMsg(null);
    A.aviso('No se pudo armar el video: ' + (e.message || e), 'mal');
    window.LPOpinion?.error(e instanceof Error ? e : new Error(String(e)), { fase: 'plantilla', id: p.id });
    if (!A.S.clips.length) $('#cutVacio').hidden = false;
  }
}

/* ---------- Kit de marca (pantalla como la de CapCut) ---------- */
export function abrirKit(volver = null) {
  A.contar?.('kit_abrio');
  const k = { ...KIT };
  let logoNuevo = undefined; // File | null (quitar)
  const m = pantalla(`
    <header class="cut-pl-top"><button type="button" class="ic" data-x aria-label="Volver">${flechaAtras}</button><b>Kit de marca</b><button type="button" class="cut-pl-kit" data-ok>Guardar</button></header>
    <div class="cut-pl-form kit">
      <section><h4>Logo</h4><div class="cut-kit-logo"><span data-vlogo>${LOGO ? '' : 'Sin logo'}</span><div><button type="button" data-logo>${LOGO ? 'Cambiar logo' : '＋ Subir logo'}</button>${LOGO ? '<button type="button" data-sinlogo class="sec">Quitar</button>' : ''}</div></div><input type="file" accept="image/*" hidden data-arch></section>
      <section><h4>Colores</h4><div class="cut-kit-cols"><label>Principal<input type="color" data-c1 value="${k.c1}"></label><label>Fondo<input type="color" data-c2 value="${k.c2}"></label></div>
        <div class="cut-kit-pal">${PALETAS.map(([a, b]) => `<button type="button" data-pal="${a},${b}" style="background:linear-gradient(135deg,${a} 50%,${b} 50%)" aria-label="Paleta"></button>`).join('')}</div></section>
      <section><h4>Letra</h4><div class="cut-kit-letras">${LETRAS.map(l => `<button type="button" data-letra="${l.id}" class="${l.id === k.letra ? 'on' : ''}" style="font:${l.f(20)}">${esc(k.nombre || l.n)}<small>${l.n}</small></button>`).join('')}</div></section>
      <section><h4>Datos del negocio</h4>
        <label>Nombre<input data-k="nombre" maxlength="50" value="${esc(k.nombre)}" placeholder="Nombre de su negocio"></label>
        <label>WhatsApp<input data-k="whatsapp" maxlength="25" inputmode="tel" value="${esc(k.whatsapp)}" placeholder="300 123 4567"></label>
        <label>Dirección<input data-k="direccion" maxlength="80" value="${esc(k.direccion)}" placeholder="Calle 18 # 25-30, Pasto"></label>
        <label>Página o redes<input data-k="link" maxlength="60" value="${esc(k.link)}" placeholder="localproo.com/t/mi-negocio"></label></section>
      <section><h4>En mis videos</h4>
        <label class="sw"><input type="checkbox" data-k="marcaAgua" ${k.marcaAgua ? 'checked' : ''}><span>Poner mi logo en una esquina (marca de agua)</span></label>
        <label class="sw"><input type="checkbox" data-k="cierre" ${k.cierre ? 'checked' : ''}><span>Terminar con mis datos (logo, WhatsApp y dirección)</span></label></section>
      <section><h4>Así se ve el cierre</h4><img class="cut-kit-prev" data-prev alt=""></section>
      ${NEG ? '<p class="cut-pl-nota">✅ Datos tomados de su negocio en LocalPro. Puede cambiarlos aquí solo para sus videos.</p>' : ''}
    </div>`, 'kit');
  const leer = () => {
    k.c1 = $('[data-c1]', m).value; k.c2 = $('[data-c2]', m).value;
    $$('[data-k]', m).forEach(i => { k[i.dataset.k] = i.type === 'checkbox' ? i.checked : i.value.trim(); });
  };
  let tPrev = null;
  const prev = () => {
    clearTimeout(tPrev);
    tPrev = setTimeout(async () => {
      leer(); const antes = KIT, antesL = LOGO; KIT = k;
      if (logoNuevo === null) LOGO = null; else if (logoNuevo) { try { LOGO = await A.abrirImagen(logoNuevo); } catch (e) { /* nada */ } }
      await fuentes();
      const c = gCierre(); const o = lienzo(270, 480); o.getContext('2d').drawImage(c, 0, 0, 270, 480);
      const img = $('[data-prev]', m); if (img) img.src = o.toDataURL('image/jpeg', 0.85);
      const v = $('[data-vlogo]', m); if (v) { v.innerHTML = LOGO ? '' : 'Sin logo'; if (LOGO) { const lc = lienzo(LOGO.width, LOGO.height); lc.getContext('2d').drawImage(LOGO, 0, 0); v.appendChild(lc); } }
      KIT = antes; LOGO = antesL;
    }, 120);
  };
  m.oninput = prev;
  m.onclick = async (e) => {
    const t = e.target;
    if (t.closest('[data-x]')) { cerrar(); return volver?.(); }
    if (t.closest('[data-logo]')) return $('[data-arch]', m).click();
    if (t.closest('[data-sinlogo]')) { logoNuevo = null; t.closest('[data-sinlogo]').remove(); return prev(); }
    const pa = t.closest('[data-pal]'); if (pa) { const [a, b] = pa.dataset.pal.split(','); $('[data-c1]', m).value = a; $('[data-c2]', m).value = b; return prev(); }
    const le = t.closest('[data-letra]'); if (le) { k.letra = le.dataset.letra; $$('[data-letra]', m).forEach(x => x.classList.toggle('on', x === le)); return prev(); }
    if (t.closest('[data-ok]')) {
      leer();
      if (logoNuevo === null) { await A.DB.borrar('archivos', 'marca_logo'); k.logoQuitado = true; }
      else if (logoNuevo) { await A.DB.put('archivos', 'marca_logo', logoNuevo); k.logoQuitado = false; }
      KIT = k; guardarKit(); await cargarLogo(); guardarKit(); PORTreset();
      A.aviso('Kit de marca guardado 🎨'); A.contar?.('kit_guardo');
      cerrar(); return volver?.();
    }
  };
  $('[data-arch]', m).onchange = (e) => { const f = e.target.files[0]; e.target.value = ''; if (f) { logoNuevo = f; prev(); } };
  prev();
}
function PORTreset() { for (const k in PORT) delete PORT[k]; }

/* ---------- pestaña "Marca" dentro del editor ---------- */
export function panelMarca(p) {
  p.innerHTML = `
    <div class="cut-marca-res"><span class="lg">${LOGO ? '' : '🏷️'}</span><div><b>${esc(KIT.nombre || 'Su marca')}</b><small><i style="background:${KIT.c1}"></i><i style="background:${KIT.c2}"></i>${esc(letra(KIT.letra).n)}${KIT.whatsapp ? ' · ' + esc(KIT.whatsapp) : ''}</small></div><button type="button" class="cut-btn-sec" data-mk>Editar</button></div>
    <div class="cut-acciones">
      <button type="button" data-ma="logo"><i>🏷️</i>Poner mi logo</button>
      <button type="button" data-ma="cierre"><i>🎬</i>Agregar cierre</button>
      <button type="button" data-ma="whatsapp"><i>💬</i>Botón WhatsApp</button>
      <button type="button" data-ma="colores"><i>🎨</i>Mis colores en textos</button>
      <button type="button" data-ma="plantillas"><i>🧩</i>Plantillas</button>
    </div>
    <p class="cut-nota">El logo y el botón quedan como capas: muévalos con el dedo y alárguelos en la línea de tiempo.</p>`;
  if (LOGO) { const c = gLogo(80); if (c) $('.lg', p).appendChild(c); }
  $('[data-mk]', p).onclick = () => abrirKit(() => A.abrirTab('marca'));
  $('.cut-acciones', p).onclick = async (e) => {
    const b = e.target.closest('[data-ma]'); if (!b) return;
    const a = b.dataset.ma, S = A.S;
    if (a === 'plantillas') return abrirPlantillas();
    if (!S.clips.length) return A.aviso('Primero agregue un video o use una plantilla');
    await fuentes();
    const L = A.lay();
    const capa = async (g, nombre, datos) => {
      const file = await archivoDeCanvas(g, nombre + '.png');
      const k = { id: A.uid(), tipo: 'imagen', file, fileId: A.uid(), nombre, op: 1, ...datos };
      await A.cargarCapaImagen(k); await A.DB.put('archivos', k.fileId, file);
      S.capas.push(A.reg(k)); S.selC = k.id; A.listoCapa();
    };
    if (a === 'logo') { if (!LOGO) return abrirKit(() => A.abrirTab('marca')); await capa(gLogo(220), 'Logo', { start: 0, end: L.total, x: 0.86, y: 0.07, tam: 190 / BW }); return A.aviso('Logo puesto en todo el video 🏷️'); }
    if (a === 'whatsapp') { if (!KIT.whatsapp) return abrirKit(() => A.abrirTab('marca')); return capa(gBoton('Pide por WhatsApp', KIT.whatsapp), 'WhatsApp', { start: Math.max(0, L.total - 3), end: L.total, x: 0.5, y: 0.7, tam: 900 / BW }); }
    if (a === 'colores') { Object.assign(S.sub, { color: KIT.c1 }); S.dirty = true; A.guardar(); return A.aviso('Sus textos y subtítulos ahora usan su color principal 🎨'); }
    if (a === 'cierre') {
      if (!KIT.nombre && !KIT.whatsapp && !LOGO) return abrirKit(() => A.abrirTab('marca'));
      A.cargandoMsg('Agregando el cierre…');
      const file = await archivoDeCanvas(gCierre(), 'cierre.png');
      const c = { id: A.uid(), fileId: A.uid(), file, nombre: 'Cierre', tipo: 'imagen', in: 0, out: 3, dur: 3, mute: false, trans: { tipo: 'ninguna', dur: 0.5 }, anim: { in: 'acercar', dur: 0.5 } };
      await A.prepararClip(c); S.clips.push(A.reg(c)); await A.DB.put('archivos', c.fileId, file);
      A.cargandoMsg(null); S.sel = c.id; A.guardar(); A.pintarLinea(); A.irA(A.lay().total - 2.9);
      return A.aviso('Cierre agregado al final 🎬');
    }
  };
}
