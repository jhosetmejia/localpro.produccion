<?php

namespace App\Support;

use App\Models\Ajuste;
use App\Models\ContenidoMarca;
use App\Models\ContenidoPieza;
use App\Models\Producto;
use App\Models\RedPublicacion;
use App\Models\Tienda;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 2026-12-30 (Jhoset): "Contenido" en Mis redes. El negocio llena su marca, escoge productos y el sistema le arma las piezas,
 * los reels y los textos; los aprueba y salen por Mis redes. Piloto: solo Abril Store (ajuste t{id}_contenido).
 *
 * La IA (Groq gratis) SOLO escribe el texto. El logo, los colores, los nombres y los precios salen de la base de datos:
 * nunca de la IA. Las imágenes y los reels se arman en el navegador con las fotos reales (public/js/contenido.js).
 */
class Contenido
{
    public const TOPE_MES = 12;          // piezas que se pueden crear al mes
    public const MAX_PRODUCTOS = 5;      // por lote
    private const IA_DIA = 60;           // textos con IA al día por negocio (el cupo gratis es el mismo de Mía)

    public const OBJETIVOS = [
        'precio' => ['Producto con precio', 'Muestra la prenda y cuánto vale'],
        'promo' => ['Promoción', 'Solo productos con descuento activo'],
        'valor' => ['Contenido de valor', 'Consejos para que lo sigan, sin precio'],
    ];
    public const PLANTILLAS = ['franja', 'vitrina', 'limpia', 'marco'];

    public static function activo(?Tienda $t): bool
    {
        return $t && Ajuste::valor("t{$t->id}_contenido") === '1';
    }

    public static function usadasMes(): int
    {
        return ContenidoPieza::where('created_at', '>=', now()->startOfMonth())->count();
    }

    /** Por qué ese producto no se puede usar para ese objetivo (null = sí se puede) */
    public static function porQueNo(Producto $p, string $objetivo): ?string
    {
        if ((float) $p->precio_venta <= 0) return 'Está en ' . dinero(0) . '. Corrija el precio para usarlo.';
        if (!Producto::fotoExiste($p->img_path)) return 'No tiene foto';
        if (!$p->activo_venta) return 'Está desactivado';
        if ($objetivo === 'promo' && $p->descuento <= 0) return 'No tiene descuento activo';
        return null;
    }

    /** Con las unidades que quedan (null = no lleva inventario, siempre hay) */
    public static function conUnidades($q)
    {
        return $q->withSum(['variantes as unidades' => fn ($v) => $v->where('estado', 1)], 'stock');
    }

    public static function quedan(Producto $p): ?float
    {
        return $p->controla_inventario ? max(0, round((float) $p->unidades, 3)) : null;
    }

    /** Cómo está el producto ahora mismo: es lo que se dibuja en la pieza */
    public static function foto(Producto $p): array
    {
        return [
            'id' => $p->id, 'nombre' => $p->nombre, 'precio' => (float) $p->precio_venta,
            'antes' => $p->descuento > 0 ? (float) $p->precio_antes : null, 'img' => $p->img_path,
            'descripcion' => mb_substr(trim(strip_tags((string) $p->descripcion)), 0, 300),
        ];
    }

    /** Nombres de los productos de la pieza cuyo precio cambió, están en cero o ya no se venden */
    public static function cambiaron(ContenidoPieza $pieza): array
    {
        $ahora = Producto::withoutGlobalScopes()->where('tienda_id', $pieza->tienda_id)->whereIn('id', array_column($pieza->productos, 'id'))->get()->keyBy('id');
        $mal = [];
        foreach ($pieza->productos as $v) {
            $p = $ahora->get($v['id']);
            $antes = $p && $p->descuento > 0 ? (float) $p->precio_antes : null;
            if (!$p || !$p->activo_venta) $mal[] = $v['nombre'];
            elseif ($pieza->objetivo === 'valor') continue; // no muestra precio
            elseif ((float) $p->precio_venta <= 0 || abs((float) $p->precio_venta - (float) $v['precio']) > 0.009 || abs((float) $antes - (float) ($v['antes'] ?? 0)) > 0.009) $mal[] = $v['nombre'];
        }
        return $mal;
    }

    /**
     * Antes de publicar lo programado: si el precio cambió después de aprobar, esa publicación no sale y la pieza vuelve a revisión.
     * Lo llama redes:publicar-programadas (cada minuto).
     */
    public static function frenarPreciosViejos(): int
    {
        $n = 0;
        ContenidoPieza::withoutGlobalScopes()->whereNotNull('publicacion_id')
            ->whereHas('publicacion', fn ($q) => $q->withoutGlobalScopes()->where('estado', 'programada')->where('programada_para', '<=', now()))
            ->with(['publicacion' => fn ($q) => $q->withoutGlobalScopes()])->limit(40)->get()
            ->each(function (ContenidoPieza $x) use (&$n) {
                if (!$mal = self::cambiaron($x)) return;
                $x->publicacion->update(['estado' => 'error', 'error' => mb_substr('No se publicó: cambió el precio o ya no se vende: ' . implode(', ', $mal) . '. Revísela en Contenido.', 0, 500)]);
                $x->update(['estado' => 'revisar', 'publicacion_id' => null, 'aprobada_por' => null, 'aprobada_en' => null]);
                $n++;
            });
        return $n;
    }

    // ---------- Textos ----------

    /** ['texto','frase','ia' => bool] */
    public static function escribir(string $objetivo, array $productos, ContenidoMarca $m, Tienda $t, bool $reel = false, string $pedido = '', string $anterior = ''): array
    {
        $ia = self::conIa($objetivo, $productos, $m, $t, $reel, $pedido, $anterior);
        $cuerpo = $ia['texto'] ?? self::sinIa($objetivo, $productos, $m, $reel);
        return ['texto' => self::armar($objetivo, $productos, $cuerpo, $m, $t), 'frase' => $ia['frase'] ?? self::fraseSinIa($productos, $m), 'ia' => (bool) $ia];
    }

    /** El texto final: lo que se escribió + precios de la base + datos de contacto + etiquetas */
    private static function armar(string $objetivo, array $productos, string $cuerpo, ContenidoMarca $m, Tienda $t): string
    {
        $partes = [trim($cuerpo)];
        if ($objetivo !== 'valor') {
            $partes[] = implode("\n", array_map(fn ($p) => '🏷️ ' . $p['nombre'] . ': ' . ($objetivo === 'promo' && $p['antes'] ? 'antes ' . dinero($p['antes']) . ', ahora ' : '') . dinero($p['precio']), $productos));
        }
        $contacto = array_filter([$m->whatsapp ? '💬 WhatsApp: ' . $m->whatsapp : null, $m->direccion ? '📍 ' . $m->direccion . ($t->ciudad && !str_contains(mb_strtolower($m->direccion), mb_strtolower($t->ciudad)) ? ', ' . $t->ciudad : '') : null]);
        if ($contacto) $partes[] = implode("\n", $contacto);
        if ($m->hashtags) $partes[] = trim($m->hashtags);
        return mb_substr(implode("\n\n", array_filter($partes)), 0, 2200);
    }

    private static function sinIa(string $objetivo, array $productos, ContenidoMarca $m, bool $reel): string
    {
        $tu = $m->tono === 'tu';
        $que = count($productos) > 1 ? ($objetivo === 'promo' ? 'Estos productos están en promoción' : ($tu ? 'Mira lo que tenemos disponible' : 'Mire lo que tenemos disponible'))
            : ($objetivo === 'promo' ? $productos[0]['nombre'] . ' está en promoción' : $productos[0]['nombre'] . ' está disponible');
        return $objetivo === 'valor'
            ? ($tu ? "¿Qué te parece?\nCuéntanos en los comentarios." : "¿Qué le parece?\nCuéntenos en los comentarios.")
            : $que . '. ' . ($tu ? 'Escríbenos y te damos toda la información.' : 'Escríbanos y le damos toda la información.');
    }

    private static function fraseSinIa(array $productos, ContenidoMarca $m): string
    {
        return $m->tono === 'tu' ? '¿Qué te parece?' : '¿Qué le parece?';
    }

    private static function conIa(string $objetivo, array $productos, ContenidoMarca $m, Tienda $t, bool $reel, string $pedido, string $anterior): ?array
    {
        $key = (string) config('services.groq.key');
        $cupo = 'contenido_ia:' . $t->id . ':' . now()->toDateString();
        if ($key === '' || (int) Cache::get($cupo, 0) >= self::IA_DIA) return null;
        Cache::put($cupo, (int) Cache::get($cupo, 0) + 1, now()->addDay());

        $datos = 'NEGOCIO: ' . $t->nombre . ($t->ciudad ? ' (' . $t->ciudad . ')' : '') . "\nQUÉ VENDE: " . ($m->vende ?: $t->tipo_nombre)
            . ($m->historia ? "\nSOBRE LA MARCA: " . $m->historia : '') . ($m->desde_anio ? "\nDESDE EL AÑO: " . $m->desde_anio : '')
            . "\nPARA: " . ($reel ? 'un reel con estos productos' : 'una publicación') . ' · ' . self::OBJETIVOS[$objetivo][0]
            . "\nPRODUCTOS:\n" . implode("\n", array_map(fn ($p) => '- ' . $p['nombre'] . (!empty($p['descripcion']) ? ': ' . $p['descripcion'] : ' (sin descripción)'), $productos))
            . ($m->evitar ? "\nPALABRAS PROHIBIDAS: " . $m->evitar : '')
            . ($anterior !== '' ? "\n\nTEXTO ANTERIOR (escriba uno distinto):\n" . mb_substr($anterior, 0, 900) : '')
            . ($pedido !== '' ? "\n\nCAMBIO QUE PIDE EL DUEÑO: " . mb_substr($pedido, 0, 300) : '');
        $trato = ['usted' => 'Trate al cliente de usted, cercano.', 'tu' => 'Trata al cliente de tú, juvenil.', 'formal' => 'Trate al cliente de usted, formal y sobrio, sin emojis.'][$m->tono] ?? '';
        $mensajes = [
            ['role' => 'system', 'content' => 'Escribes publicaciones de Instagram y Facebook para negocios de Colombia. Español natural, frases cortas, máximo 2 emojis. ' . $trato
                . ' "texto": de 120 a 350 letras; la primera línea engancha. "frase": máximo 45 letras, es lo que va escrito sobre la imagen, sin emojis.'
                . ' PROHIBIDO inventar: use solo lo que dicen los datos. Si un producto no tiene descripción, no diga su material, tallas, marca, garantía ni si es impermeable.'
                . ' NO escriba precios, descuentos, porcentajes, teléfonos, direcciones, enlaces, @usuarios ni hashtags: el sistema los agrega. No prometa envíos, cuotas ni cambios.'
                . ($objetivo === 'valor' ? ' Es un consejo útil para usar o combinar el producto, no una venta.' : '')
                . ' Responda SOLO JSON: {"texto":"...","frase":"..."}'],
            ['role' => 'user', 'content' => $datos],
        ];
        foreach (array_unique(array_filter([config('services.groq.model'), config('services.groq.model_respaldo')])) as $modelo) {
            try {
                $r = Http::timeout(25)->withToken($key)->acceptJson()->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model' => $modelo, 'messages' => $mensajes, 'temperature' => 0.8, 'max_tokens' => 900, 'reasoning_effort' => 'low', 'response_format' => ['type' => 'json_object'],
                ]);
                $j = json_decode((string) $r->json('choices.0.message.content'), true);
                $texto = self::limpiar((string) ($j['texto'] ?? ''), $m);
                if ($texto !== null && mb_strlen($texto) >= 40) {
                    $frase = self::limpiar((string) ($j['frase'] ?? ''), $m);
                    return ['texto' => mb_substr($texto, 0, 900)] + ($frase && mb_strlen($frase) <= 60 ? ['frase' => $frase] : []);
                }
                if (!$r->successful()) Log::warning('Contenido IA (' . $modelo . '): http ' . $r->status());
            } catch (\Throwable $e) {
                Log::warning('Contenido IA (' . $modelo . '): ' . $e->getMessage());
            }
        }
        return null;
    }

    /** Quita lo que la IA no debe poner. null si trae plata, porcentajes o palabras prohibidas (se usa el texto del sistema) */
    public static function limpiar(string $s, ContenidoMarca $m): ?string
    {
        if (preg_match('/\$\s*\d|\d+\s*%|\d[\d.,]*\s*(mil|pesos|cop)\b/iu', $s)) return null;
        foreach (array_filter(array_map('trim', preg_split('/[,;\n]/', (string) $m->evitar))) as $no) {
            if (preg_match('/(?<!\p{L})' . preg_quote($no, '/') . '(?!\p{L})/iu', $s)) return null;
        }
        $s = preg_replace(['/(?<!\w)#[\p{L}\p{N}_]+/u', '/(?<!\w)@[\w.]+/u', '#https?://\S+#i', '/\+?\d[\d\s-]{6,}\d/'], '', $s);
        return trim(preg_replace("/[ \t]+\n/", "\n", preg_replace('/[ \t]{2,}/', ' ', $s)));
    }
}
