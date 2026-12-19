/*
 * LocalProo 360 · 2026-12-04
 * El MP4 que graba el navegador (MediaRecorder) sale "fragmentado": sin la duración en el encabezado.
 * La galería y WhatsApp lo ven de 1 segundo. Esto lo reescribe como un MP4 normal (moov con tablas de muestras,
 * duración real y "faststart"), sin volver a comprimir: es solo reordenar bytes, tarda milisegundos.
 * Uso: giro360Mp4.arreglar(arrayBuffer) -> Uint8Array (o null si no es un MP4 fragmentado / no se pudo).
 */
(function (root) {
  'use strict';

  function leerCajas(u8, ini, fin) {
    var dv = new DataView(u8.buffer, u8.byteOffset, u8.byteLength), out = [], p = ini;
    while (p + 8 <= fin) {
      var size = dv.getUint32(p), tipo = String.fromCharCode(u8[p + 4], u8[p + 5], u8[p + 6], u8[p + 7]), hdr = 8;
      if (size === 1) { size = dv.getUint32(p + 8) * 4294967296 + dv.getUint32(p + 12); hdr = 16; }
      else if (size === 0) size = fin - p;
      if (size < hdr || p + size > fin) break;
      out.push({ tipo: tipo, ini: p, fin: p + size, datos: p + hdr });
      p += size;
    }
    return out;
  }
  function hijo(u8, caja, tipo) { var l = leerCajas(u8, caja.datos, caja.fin); for (var i = 0; i < l.length; i++) if (l[i].tipo === tipo) return l[i]; return null; }
  function hijos(u8, caja, tipo) { return leerCajas(u8, caja.datos, caja.fin).filter(function (c) { return c.tipo === tipo; }); }
  function ruta(u8, caja, tipos) { var c = caja; for (var i = 0; i < tipos.length && c; i++) c = hijo(u8, c, tipos[i]); return c; }

  // ---- escritura ----
  function u32(n) { return [(n >>> 24) & 255, (n >>> 16) & 255, (n >>> 8) & 255, n & 255]; }
  function u16(n) { return [(n >>> 8) & 255, n & 255]; }
  function cc(t) { return [t.charCodeAt(0), t.charCodeAt(1), t.charCodeAt(2), t.charCodeAt(3)]; }
  function caja(tipo, partes) {
    var len = 8, i; for (i = 0; i < partes.length; i++) len += partes[i].length;
    var o = new Uint8Array(len); o.set(u32(len), 0); o.set(cc(tipo), 4);
    var p = 8; for (i = 0; i < partes.length; i++) { o.set(partes[i], p); p += partes[i].length; }
    return o;
  }
  function bytes(arr) { return new Uint8Array(arr); }
  function full(tipo, ver, flags, cuerpo) { return caja(tipo, [bytes([ver].concat(u32(flags).slice(1))), cuerpo]); }
  function tabla(lista, ancho) { // lista de arrays de enteros u32
    var o = new Uint8Array(lista.length * ancho * 4), p = 0;
    for (var i = 0; i < lista.length; i++) for (var j = 0; j < ancho; j++) { var n = lista[i][j]; o[p++] = (n >>> 24) & 255; o[p++] = (n >>> 16) & 255; o[p++] = (n >>> 8) & 255; o[p++] = n & 255; }
    return o;
  }
  function copia(u8, c) { return u8.slice(c.ini, c.fin); }

  function arreglar(buf) {
    var u8 = new Uint8Array(buf), dv = new DataView(buf), top = leerCajas(u8, 0, u8.length);
    var moov = top.filter(function (c) { return c.tipo === 'moov'; })[0];
    var moofs = top.filter(function (c) { return c.tipo === 'moof'; });
    if (!moov || !moofs.length) return null;

    var mvhd = hijo(u8, moov, 'mvhd');
    var tsMovie = dv.getUint32(mvhd.datos + (u8[mvhd.datos] === 1 ? 20 : 12));
    var trex = {}, mvex = hijo(u8, moov, 'mvex');
    if (mvex) hijos(u8, mvex, 'trex').forEach(function (t) {
      var d = t.datos + 4; trex[dv.getUint32(d)] = { dur: dv.getUint32(d + 8), size: dv.getUint32(d + 12), flags: dv.getUint32(d + 16) };
    });
    var pistas = {}, orden = [];
    hijos(u8, moov, 'trak').forEach(function (tk) {
      var tkhd = hijo(u8, tk, 'tkhd'), v = u8[tkhd.datos], id = dv.getUint32(tkhd.datos + (v === 1 ? 20 : 12));
      var mdia = hijo(u8, tk, 'mdia'), mdhd = hijo(u8, mdia, 'mdhd'), mv = u8[mdhd.datos];
      var minf = hijo(u8, mdia, 'minf'), stbl = hijo(u8, minf, 'stbl');
      pistas[id] = {
        id: id, tkhd: tkhd, ts: dv.getUint32(mdhd.datos + (mv === 1 ? 20 : 12)), lang: u8.slice(mdhd.fin - 4, mdhd.fin - 2),
        hdlr: copia(u8, hijo(u8, mdia, 'hdlr')), minf: minf, stsd: copia(u8, hijo(u8, stbl, 'stsd')),
        video: !!hijo(u8, minf, 'vmhd'), muestras: [], trozos: []
      };
      orden.push(id);
    });

    // Muestras de cada fragmento
    moofs.forEach(function (moof) {
      hijos(u8, moof, 'traf').forEach(function (traf) {
        var tfhd = hijo(u8, traf, 'tfhd'), fl = dv.getUint32(tfhd.datos) & 0xffffff, p = tfhd.datos + 4, id = dv.getUint32(p); p += 4;
        var pista = pistas[id]; if (!pista) return;
        var def = trex[id] || { dur: 0, size: 0, flags: 0 }, base = moof.ini, dDur = def.dur, dSize = def.size, dFlags = def.flags;
        if (fl & 1) { base = dv.getUint32(p) * 4294967296 + dv.getUint32(p + 4); p += 8; }
        if (fl & 2) p += 4;
        if (fl & 8) { dDur = dv.getUint32(p); p += 4; }
        if (fl & 0x10) { dSize = dv.getUint32(p); p += 4; }
        if (fl & 0x20) { dFlags = dv.getUint32(p); p += 4; }
        hijos(u8, traf, 'trun').forEach(function (trun) {
          var ver = u8[trun.datos], tf = dv.getUint32(trun.datos) & 0xffffff, q = trun.datos + 4, n = dv.getUint32(q); q += 4;
          var off = base, primero = null;
          if (tf & 1) { off = base + dv.getInt32(q); q += 4; }
          if (tf & 4) { primero = dv.getUint32(q); q += 4; }
          var trozo = { off: off, n: n, tam: 0 };
          for (var i = 0; i < n; i++) {
            var d = dDur, s = dSize, f = (i === 0 && primero !== null) ? primero : dFlags, c = 0;
            if (tf & 0x100) { d = dv.getUint32(q); q += 4; }
            if (tf & 0x200) { s = dv.getUint32(q); q += 4; }
            if (tf & 0x400) { f = dv.getUint32(q); q += 4; if (i === 0 && primero !== null) f = primero; }
            if (tf & 0x800) { c = ver ? dv.getInt32(q) : dv.getUint32(q); q += 4; }
            pista.muestras.push({ d: d, s: s, sync: !((f >>> 16) & 1), c: c });
            trozo.tam += s;
          }
          if (n) { trozo.primera = pista.muestras.length - n; pista.trozos.push(trozo); }
        });
      });
    });

    // Duración 0 en alguna muestra (pasa en la última): se usa la anterior
    orden.forEach(function (id) {
      var m = pistas[id].muestras;
      for (var i = 0; i < m.length; i++) if (!m[i].d) m[i].d = i ? m[i - 1].d : 1;
    });

    // Tamaño del moov para saber dónde empieza el mdat (faststart): se arma dos veces
    function armarMoov(inicioMdat) {
      var offset = inicioMdat + 8, traks = [], durMovieMax = 0;
      // Los datos van pista por pista, trozo por trozo, en el orden en que llegaron
      var trozosOrd = [];
      orden.forEach(function (id) { pistas[id].trozos.forEach(function (t, k) { trozosOrd.push({ id: id, t: t, k: k, off: t.off }); }); });
      trozosOrd.sort(function (a, b) { return a.off - b.off; });
      var nuevos = {}; orden.forEach(function (id) { nuevos[id] = []; });
      trozosOrd.forEach(function (x) { nuevos[x.id][x.k] = offset; offset += x.t.tam; });

      orden.forEach(function (id) {
        var P = pistas[id], m = P.muestras, durMedia = 0, i;
        for (i = 0; i < m.length; i++) durMedia += m[i].d;
        var durMovie = Math.round(durMedia * tsMovie / P.ts); if (durMovie > durMovieMax) durMovieMax = durMovie;
        // stts
        var stts = [], ult = null;
        for (i = 0; i < m.length; i++) { if (ult && ult[1] === m[i].d) ult[0]++; else { ult = [1, m[i].d]; stts.push(ult); } }
        // ctts
        var hayC = m.some(function (x) { return x.c !== 0; }), ctts = [];
        if (hayC) { ult = null; for (i = 0; i < m.length; i++) { var cv = m[i].c >>> 0; if (ult && ult[1] === cv) ult[0]++; else { ult = [1, cv]; ctts.push(ult); } } }
        // stss
        var todosSync = m.every(function (x) { return x.sync; }), stss = [];
        if (!todosSync) for (i = 0; i < m.length; i++) if (m[i].sync) stss.push([i + 1]);
        // stsc / stco
        var stsc = [], stco = [];
        P.trozos.forEach(function (t, k) {
          if (!stsc.length || stsc[stsc.length - 1][1] !== t.n) stsc.push([k + 1, t.n, 1]);
          stco.push([nuevos[id][k]]);
        });
        var stbl = caja('stbl', [
          P.stsd,
          full('stts', 0, 0, bytes(u32(stts.length).concat(Array.from(tabla(stts, 2))))),
          hayC ? full('ctts', 0, 0, bytes(u32(ctts.length).concat(Array.from(tabla(ctts, 2))))) : new Uint8Array(0),
          todosSync ? new Uint8Array(0) : full('stss', 0, 0, bytes(u32(stss.length).concat(Array.from(tabla(stss, 1))))),
          full('stsc', 0, 0, bytes(u32(stsc.length).concat(Array.from(tabla(stsc, 3))))),
          full('stsz', 0, 0, bytes(u32(0).concat(u32(m.length)).concat(Array.from(tabla(m.map(function (x) { return [x.s]; }), 1))))),
          full('stco', 0, 0, bytes(u32(stco.length).concat(Array.from(tabla(stco, 1)))))
        ]);
        var cajasMinf = leerCajas(u8, P.minf.datos, P.minf.fin).filter(function (c) { return c.tipo !== 'stbl'; }).map(function (c) { return copia(u8, c); });
        var minf = caja('minf', cajasMinf.concat([stbl]));
        var mdhd = full('mdhd', 0, 0, bytes([0, 0, 0, 0, 0, 0, 0, 0].concat(u32(P.ts)).concat(u32(durMedia)).concat(Array.from(P.lang)).concat([0, 0])));
        var mdia = caja('mdia', [mdhd, P.hdlr, minf]);
        // tkhd v0 con la duración; ancho/alto (últimos 8 bytes) del original
        var tk = P.tkhd, wh = u8.slice(tk.fin - 8, tk.fin);
        var matriz = [0, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 64, 0, 0, 0];
        var tkhd = full('tkhd', 0, 3, bytes([0, 0, 0, 0, 0, 0, 0, 0].concat(u32(id)).concat([0, 0, 0, 0]).concat(u32(durMovie))
          .concat([0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]).concat(P.video ? [0, 0] : [1, 0]).concat([0, 0]).concat(matriz).concat(Array.from(wh))));
        traks.push(caja('trak', [tkhd, mdia]));
      });
      var sigId = Math.max.apply(null, orden) + 1;
      var mvhdN = full('mvhd', 0, 0, bytes([0, 0, 0, 0, 0, 0, 0, 0].concat(u32(tsMovie)).concat(u32(durMovieMax))
        .concat([0, 1, 0, 0, 1, 0]).concat([0, 0, 0, 0, 0, 0, 0, 0, 0, 0])
        .concat([0, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 64, 0, 0, 0])
        .concat([0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]).concat(u32(sigId))));
      return { moov: caja('moov', [mvhdN].concat(traks)), trozos: trozosOrd };
    }

    var ftyp = caja('ftyp', [bytes(cc('isom').concat(u32(512)).concat(cc('isom')).concat(cc('iso2')).concat(cc('avc1')).concat(cc('mp41')))]);
    var r = armarMoov(0), r2 = armarMoov(ftyp.length + r.moov.length);
    var totalDatos = 0; r2.trozos.forEach(function (x) { totalDatos += x.t.tam; });
    var out = new Uint8Array(ftyp.length + r2.moov.length + 8 + totalDatos), p = 0;
    out.set(ftyp, p); p += ftyp.length; out.set(r2.moov, p); p += r2.moov.length;
    out.set(u32(8 + totalDatos), p); out.set(cc('mdat'), p + 4); p += 8;
    r2.trozos.forEach(function (x) { out.set(u8.subarray(x.t.off, x.t.off + x.t.tam), p); p += x.t.tam; });
    return out;
  }

  var api = { arreglar: function (buf) { try { return arreglar(buf); } catch (e) { return null; } }, _arreglar: arreglar };
  if (typeof module !== 'undefined' && module.exports) module.exports = api; else root.giro360Mp4 = api;
})(this);
