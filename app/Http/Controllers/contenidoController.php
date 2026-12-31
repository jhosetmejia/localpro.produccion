<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\ContenidoElegido;
use App\Models\ContenidoMarca;
use App\Models\ContenidoPieza;
use App\Models\Producto;
use App\Models\RedCuenta;
use App\Models\RedPublicacion;
use App\Support\Contenido;
use App\Support\Meta;
use App\Support\TiendaActual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

// "Contenido" en Mis redes: mi marca → crear → revisar → programar
class contenidoController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:publicar-redes|editar-negocio');
        // Piloto: para los demás negocios esta página no existe
        $this->middleware(function ($request, $next) {
            abort_unless(Contenido::activo(TiendaActual::tienda()), 404);
            return $next($request);
        });
    }

    public function index()
    {
        $t = TiendaActual::tienda();
        $marca = ContenidoMarca::de($t);
        return view('redes.contenido', [
            'tienda' => $t, 'marca' => $marca, 'logo' => $marca->logoUrl($t),
            'cuentas' => $this->cuentas(),
            'piezas' => ContenidoPieza::with('publicacion')->where('estado', '<>', 'rechazada')->latest('id')->limit(36)->get()->map(fn ($p) => $this->json($p))->values(),
            'usadas' => Contenido::usadasMes(),
            'parteMb' => 4,
            'mes' => ContenidoElegido::resumen(),
        ]);
    }

    // Solo la red del negocio con la que ya habla con sus clientes (página de Facebook y su Instagram)
    private function cuentas()
    {
        return RedCuenta::meta()->where('estado', '<>', 'desconectada')->orderBy('id')->get();
    }

    private function json(ContenidoPieza $p): array
    {
        $url = fn ($r) => $r ? Storage::disk('public')->url($r) : null;
        $pub = $p->publicacion;
        return [
            'id' => $p->id, 'tipo' => $p->tipo, 'objetivo' => $p->objetivo, 'plantilla' => $p->plantilla, 'frase' => $p->frase, 'texto' => $p->texto,
            'imagen' => $url($p->imagen), 'video' => $url($p->video), 'lista' => $p->lista, 'estado' => $p->estado,
            'productos' => array_map(fn ($v) => ['nombre' => $v['nombre'], 'precio' => dinero($v['precio']), 'antes' => !empty($v['antes']) ? dinero($v['antes']) : null,
                'descuento' => !empty($v['antes']) ? (int) round((1 - $v['precio'] / $v['antes']) * 100) : 0, 'img' => Producto::urlFoto($v['img'])], $p->productos),
            'cambio' => $pub ? [] : Contenido::cambiaron($p),
            'pub' => $pub ? ['estado' => $pub->estado, 'error' => $pub->error, 'redes' => $pub->redes_texto, 'fb' => $pub->fb_url, 'ig' => $pub->ig_url,
                'cuando' => ($pub->publicada_en ?? $pub->programada_para)?->locale('es')->isoFormat('D [de] MMMM, h:mm a')] : null,
        ];
    }

    private function ok(ContenidoPieza $p, array $mas = []): JsonResponse
    {
        return response()->json(['ok' => true, 'pieza' => $this->json($p->fresh('publicacion'))] + $mas);
    }

    private function no(string $msg, int $http = 422): JsonResponse
    {
        return response()->json(['ok' => false, 'msg' => $msg], $http);
    }

    // Lo que ya está programado o publicado no se cambia: primero hay que cancelarlo
    private function editable(ContenidoPieza $p): bool
    {
        return !$p->publicacion || $p->publicacion->estado === 'error';
    }

    // ---------- Mi marca ----------
    public function marca(Request $request)
    {
        $d = $request->validate([
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'color' => 'required|regex:/^#[0-9a-fA-F]{6}$/', 'acento' => 'required|regex:/^#[0-9a-fA-F]{6}$/',
            'vende' => 'nullable|string|max:160', 'direccion' => 'nullable|string|max:160', 'whatsapp' => ['nullable', 'string', 'max:20', 'regex:/^[\d\s+()-]+$/'],
            'desde_anio' => 'nullable|integer|min:1900|max:' . now()->year, 'tono' => ['required', Rule::in(array_keys(ContenidoMarca::TONOS))],
            'historia' => 'nullable|string|max:600', 'evitar' => 'nullable|string|max:300', 'hashtags' => 'nullable|string|max:200',
        ], ['logo.image' => 'El logo debe ser una imagen JPG, PNG o WEBP.', 'logo.max' => 'El logo pesa más de 4 MB.', 'whatsapp.regex' => 'El WhatsApp solo lleva números.',
            'desde_anio.*' => 'Escriba un año válido, por ejemplo 2015.']);
        unset($d['logo']);
        $m = ContenidoMarca::first() ?? new ContenidoMarca;
        if ($request->hasFile('logo')) {
            if ($m->logo) Storage::disk('public')->delete($m->logo);
            $d['logo'] = $request->file('logo')->store('contenido/' . TiendaActual::id() . '/marca', 'public');
        }
        $m->fill($d)->save();
        $falta = ContenidoElegido::where('mes', ContenidoElegido::mes())->doesntExist();
        return redirect()->to(route('contenido.index') . ($falta ? '#mes' : '#crear'))->with('success', 'Su marca quedó guardada. ' . ($falta ? 'Ahora escoja los productos que quiere publicitar este mes.' : 'Ahora escoja qué quiere publicar.'));
    }

    // ---------- Lo que se publicita este mes ----------
    public function mesBuscar(Request $request): JsonResponse
    {
        $q = trim((string) ($request->validate(['q' => 'nullable|string|max:80'])['q'] ?? ''));
        $prods = $q === '' ? collect() : Contenido::conUnidades(Producto::with('categorias:id'))->where('estado', 1)->where(fn ($x) => $x->where('nombre', 'like', "%$q%")->orWhere('codigo', 'like', "%$q%"))
            ->orderByRaw('codigo = ? desc', [$q])->orderBy('nombre')->limit(30)->get();
        return response()->json([
            'categorias' => ContenidoElegido::categorias($q)->where('n', '>', 0)->map(fn ($c) => ['id' => $c->id, 'nombre' => $c->nombre, 'n' => (int) $c->n])->values(),
            'productos' => $prods->map(fn ($p) => ['id' => $p->id, 'nombre' => $p->nombre, 'codigo' => $p->codigo, 'precio' => dinero($p->precio_venta),
                'quedan' => Contenido::quedan($p), 'cats' => $p->categorias->pluck('id'), 'img' => $p->img_path ? Producto::urlFoto($p->img_path) : null, 'no' => Contenido::porQueNo($p, 'precio')])->values(),
        ]);
    }

    public function mesGuardar(Request $request): JsonResponse
    {
        $d = $request->validate(['accion' => 'required|in:agregar,quitar,copiar', 'tipo' => 'required_unless:accion,copiar|in:categoria,producto', 'id' => 'required_unless:accion,copiar|integer']);
        $mes = ContenidoElegido::mes();
        if ($d['accion'] === 'copiar') {
            $ant = ContenidoElegido::where('mes', '<', $mes)->max('mes');
            foreach (ContenidoElegido::where('mes', $ant)->orderBy('id')->get() as $x) ContenidoElegido::firstOrCreate(['mes' => $mes, 'tipo' => $x->tipo, 'ref_id' => $x->ref_id]);
        } elseif ($d['accion'] === 'quitar') {
            ContenidoElegido::where(['mes' => $mes, 'tipo' => $d['tipo'], 'ref_id' => $d['id']])->delete();
        } else {
            if ($d['tipo'] === 'categoria' ? !Categoria::whereKey($d['id'])->exists() : !($p = Producto::find($d['id']))) return $this->no('Eso ya no existe. Actualice la página.');
            if (isset($p) && $no = Contenido::porQueNo($p, 'precio')) return $this->no($p->nombre . ': ' . $no);
            if (ContenidoElegido::where('mes', $mes)->count() >= ContenidoElegido::MAX) return $this->no('Ya escogió ' . ContenidoElegido::MAX . '. Agregue la categoría completa en vez de uno por uno.');
            ContenidoElegido::firstOrCreate(['mes' => $mes, 'tipo' => $d['tipo'], 'ref_id' => $d['id']]);
        }
        return response()->json(['ok' => true, 'mes' => ContenidoElegido::resumen()]);
    }

    // ---------- Crear ----------
    public function productos(Request $request): JsonResponse
    {
        $d = $request->validate(['objetivo' => ['required', Rule::in(array_keys(Contenido::OBJETIVOS))], 'q' => 'nullable|string|max:80', 'mes' => 'nullable|boolean', 'hay' => 'nullable|boolean']);
        $q = trim((string) ($d['q'] ?? ''));
        $lista = Contenido::conUnidades(Producto::query())->where('estado', 1)->whereNotNull('img_path')->where('img_path', '<>', '')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nombre', 'like', "%$q%")->orWhere('codigo', 'like', "%$q%")))
            ->when($d['objetivo'] === 'promo', fn ($w) => $w->whereColumn('precio_antes', '>', 'precio_venta'))
            ->when($d['mes'] ?? false, fn ($w) => ContenidoElegido::filtrar($w))
            ->when($d['hay'] ?? false, fn ($w) => $w->where(fn ($x) => $x->where('controla_inventario', 0)->orWhereHas('variantes', fn ($v) => $v->where('estado', 1)->where('stock', '>', 0))))
            ->latest()->limit(($d['mes'] ?? false) ? 120 : 30)->get();
        return response()->json($lista->map(fn ($p) => ['id' => $p->id, 'nombre' => $p->nombre, 'precio' => dinero($p->precio_venta), 'antes' => $p->descuento > 0 ? dinero($p->precio_antes) : null,
            'img' => Producto::urlFoto($p->img_path), 'quedan' => Contenido::quedan($p), 'no' => Contenido::porQueNo($p, $d['objetivo'])])->values());
    }

    public function crear(Request $request): JsonResponse
    {
        $d = $request->validate(['objetivo' => ['required', Rule::in(array_keys(Contenido::OBJETIVOS))], 'productos' => 'required|array|min:1|max:' . Contenido::MAX_PRODUCTOS,
            'productos.*' => 'integer|distinct', 'reel' => 'nullable|boolean'], ['productos.required' => 'Escoja al menos un producto.', 'productos.max' => 'Escoja máximo ' . Contenido::MAX_PRODUCTOS . ' productos.']);
        $t = TiendaActual::tienda();
        $prods = Producto::whereIn('id', $d['productos'])->get()->sortBy(fn ($p) => array_search($p->id, $d['productos']))->values();
        if ($prods->count() !== count($d['productos'])) return $this->no('Uno de los productos ya no existe. Actualice la página.');
        foreach ($prods as $p) if ($no = Contenido::porQueNo($p, $d['objetivo'])) return $this->no($p->nombre . ': ' . $no);
        $reel = ($d['reel'] ?? false) && $prods->count() > 1;
        $quedan = Contenido::TOPE_MES - Contenido::usadasMes();
        $van = $prods->count() + ($reel ? 1 : 0);
        if ($van > $quedan) return $this->no($quedan > 0 ? "Este mes le quedan $quedan piezas y está pidiendo $van. Quite algún producto." : 'Ya usó las ' . Contenido::TOPE_MES . ' piezas de este mes. El primer día del otro mes se renuevan.');

        $m = ContenidoMarca::de($t);
        $fotos = $prods->map(fn ($p) => Contenido::foto($p))->all();
        $lotes = array_map(fn ($f) => ['foto', [$f]], $fotos);
        if ($reel) $lotes[] = ['reel', $fotos];
        $base = ContenidoPieza::count();
        $nuevas = [];
        foreach ($lotes as $i => [$tipo, $ps]) {
            $e = Contenido::escribir($d['objetivo'], $ps, $m, $t, $tipo === 'reel');
            $nuevas[] = ContenidoPieza::create(['user_id' => Auth::id(), 'tipo' => $tipo, 'objetivo' => $d['objetivo'], 'productos' => $ps,
                'plantilla' => Contenido::PLANTILLAS[($base + $i) % count(Contenido::PLANTILLAS)], 'texto' => $e['texto'], 'frase' => $e['frase']]);
        }
        return response()->json(['ok' => true, 'usadas' => Contenido::usadasMes(), 'piezas' => array_map(fn ($p) => $this->json($p->load('publicacion')), $nuevas)]);
    }

    // La imagen (y el video del reel, que ya subió por partes) que armó el navegador
    public function archivo(Request $request, ContenidoPieza $pieza): JsonResponse
    {
        $d = $request->validate(['imagen' => 'required|file|mimetypes:image/jpeg|max:4096', 'plantilla' => ['required', Rule::in(Contenido::PLANTILLAS)],
            'subida' => 'nullable|string|regex:/^[A-Za-z0-9]{24,40}$/', 'duracion' => 'nullable|numeric|min:3|max:90']);
        if (!$this->editable($pieza)) return $this->no('Esta pieza ya está programada. Cancélela para cambiarla.', 409);
        if ($pieza->plantilla !== $d['plantilla']) return $this->no('El diseño cambió mientras se armaba la imagen.', 409);
        $tam = @getimagesize($request->file('imagen')->getRealPath());
        if (!$tam || $tam[2] !== IMAGETYPE_JPEG || $tam[0] !== 1080 || $tam[1] !== ($pieza->es_reel ? 1920 : 1350)) return $this->no('La imagen no llegó bien. Intente de nuevo.');
        $tid = (int) TiendaActual::id();
        $video = null;
        if ($pieza->es_reel) {
            $video = !empty($d['subida']) ? Cache::pull('redvid:' . $tid . ':' . $d['subida']) : null;
            if (!$video || !Storage::disk('public')->exists($video)) return $this->no('El video no llegó completo. Intente de nuevo.');
        }
        $viejos = array_filter([$pieza->imagen, $pieza->video]);
        $img = $request->file('imagen')->storeAs('contenido/' . $tid, $pieza->id . '-' . Str::random(10) . '.jpg', 'public');
        $pieza->update(['imagen' => $img, 'video' => $video, 'duracion' => $pieza->es_reel ? ($d['duracion'] ?? null) : null, 'estado' => 'revisar', 'aprobada_por' => null, 'aprobada_en' => null]);
        foreach ($viejos as $v) Storage::disk('public')->delete($v);
        return $this->ok($pieza);
    }

    // ---------- Revisar ----------
    public function texto(Request $request, ContenidoPieza $pieza): JsonResponse
    {
        $d = $request->validate(['accion' => 'required|in:guardar,otro', 'texto' => 'required_if:accion,guardar|nullable|string|max:2200', 'pedido' => 'nullable|string|max:300'],
            ['texto.max' => 'El texto es muy largo (máximo 2.200 letras).', 'texto.required_if' => 'Escriba el texto de la publicación.']);
        if (!$this->editable($pieza)) return $this->no('Esta pieza ya está programada. Cancélela para cambiarla.', 409);
        if ($d['accion'] === 'guardar') {
            $pieza->update(['texto' => trim($d['texto']), 'estado' => 'revisar', 'aprobada_por' => null, 'aprobada_en' => null]);
            return $this->ok($pieza);
        }
        $t = TiendaActual::tienda();
        $e = Contenido::escribir($pieza->objetivo, $pieza->productos, ContenidoMarca::de($t), $t, $pieza->es_reel, trim((string) ($d['pedido'] ?? '')), (string) $pieza->texto);
        if (!$e['ia']) return $this->no('La IA no respondió en este momento. Puede escribir el texto a mano o intentar más tarde.', 503);
        // La frase que va sobre la imagen no se toca: así no hay que volver a armarla
        $pieza->update(['texto' => $e['texto'], 'estado' => 'revisar', 'aprobada_por' => null, 'aprobada_en' => null]);
        return $this->ok($pieza);
    }

    public function plantilla(ContenidoPieza $pieza): JsonResponse
    {
        if (!$this->editable($pieza)) return $this->no('Esta pieza ya está programada. Cancélela para cambiarla.', 409);
        $i = (int) array_search($pieza->plantilla, Contenido::PLANTILLAS, true);
        $viejos = array_filter([$pieza->imagen, $pieza->video]);
        $pieza->update(['plantilla' => Contenido::PLANTILLAS[($i + 1) % count(Contenido::PLANTILLAS)], 'imagen' => null, 'video' => null, 'estado' => 'revisar', 'aprobada_por' => null, 'aprobada_en' => null]);
        foreach ($viejos as $v) Storage::disk('public')->delete($v);
        return $this->ok($pieza);
    }

    // Cambió el precio (o el nombre): se rehace con los datos de hoy
    public function actualizar(ContenidoPieza $pieza): JsonResponse
    {
        if (!$this->editable($pieza)) return $this->no('Esta pieza ya está programada. Cancélela para cambiarla.', 409);
        $t = TiendaActual::tienda();
        $prods = Producto::whereIn('id', array_column($pieza->productos, 'id'))->get()->keyBy('id');
        $fotos = [];
        foreach ($pieza->productos as $v) {
            $p = $prods->get($v['id']);
            if (!$p) return $this->no($v['nombre'] . ' ya no existe. Rechace esta pieza y cree otra.');
            if ($no = Contenido::porQueNo($p, $pieza->objetivo)) return $this->no($p->nombre . ': ' . $no);
            $fotos[] = Contenido::foto($p);
        }
        $e = Contenido::escribir($pieza->objetivo, $fotos, ContenidoMarca::de($t), $t, $pieza->es_reel);
        $viejos = array_filter([$pieza->imagen, $pieza->video]);
        $pieza->update(['productos' => $fotos, 'texto' => $e['texto'], 'imagen' => null, 'video' => null, 'estado' => 'revisar', 'aprobada_por' => null, 'aprobada_en' => null, 'publicacion_id' => null]);
        foreach ($viejos as $v) Storage::disk('public')->delete($v);
        return $this->ok($pieza);
    }

    public function estado(Request $request, ContenidoPieza $pieza): JsonResponse
    {
        $d = $request->validate(['estado' => 'required|in:aprobada,rechazada,revisar']);
        if (!$this->editable($pieza)) return $this->no('Esta pieza ya está programada. Cancélela para cambiarla.', 409);
        if ($d['estado'] === 'aprobada') {
            if (!$pieza->lista) return $this->no('Espere a que termine de armarse la imagen.');
            if (trim((string) $pieza->texto) === '') return $this->no('Escriba el texto de la publicación.');
            if ($mal = Contenido::cambiaron($pieza)) return $this->no('Cambió el precio o ya no se vende: ' . implode(', ', $mal) . '. Toque "Actualizar con los datos de hoy".');
        }
        $si = $d['estado'] === 'aprobada';
        $pieza->update(['estado' => $d['estado'], 'aprobada_por' => $si ? Auth::id() : null, 'aprobada_en' => $si ? now() : null]);
        return $this->ok($pieza);
    }

    // ---------- Programar o publicar ----------
    public function publicar(Request $request, ContenidoPieza $pieza): JsonResponse
    {
        $d = $request->validate(['cuando' => 'required|in:ahora,programar', 'programada_para' => 'required_if:cuando,programar|nullable|date', 'cuenta_id' => 'required|integer',
            'en_facebook' => 'nullable|boolean', 'en_instagram' => 'nullable|boolean'], ['programada_para.required_if' => 'Escoja el día y la hora.', 'cuenta_id.required' => 'Conecte primero su página en Cuentas.']);
        $cuenta = $this->cuentas()->firstWhere('id', (int) $d['cuenta_id']);
        if (!$cuenta) return $this->no('Esa página ya no está conectada.');
        $fb = (bool) ($d['en_facebook'] ?? false);
        $ig = ($d['en_instagram'] ?? false) && $cuenta->tiene_instagram;
        if (!$fb && !$ig) return $this->no('Escoja Facebook, Instagram o los dos.');
        $cuando = $d['cuando'] === 'programar' ? Carbon::parse($d['programada_para']) : null;
        if ($cuando && $cuando->lt(now()->addMinutes(2))) return $this->no('La fecha debe ser en el futuro.');
        if ($cuando && $cuando->gt(now()->addMonths(3))) return $this->no('Programe máximo a 3 meses.');

        $res = DB::transaction(function () use ($pieza, $cuenta, $fb, $ig, $cuando) {
            $x = ContenidoPieza::lockForUpdate()->find($pieza->id);
            if ($x->publicacion && $x->publicacion->estado !== 'error') return 'Esta pieza ya está programada o publicada.';
            if ($x->estado !== 'aprobada' || !$x->lista) return 'Primero apruebe la pieza.';
            if ($mal = Contenido::cambiaron($x)) return 'Cambió el precio o ya no se vende: ' . implode(', ', $mal) . '. Vuelva a Revisar y actualícela.';
            // Copia propia para Mis redes: allá los archivos se borran con la publicación
            $disco = Storage::disk('public');
            $copia = function (?string $r, string $ext) use ($disco) {
                if (!$r) return null;
                $n = 'redes/' . TiendaActual::id() . '/contenido-' . now()->format('Ymd-His') . '-' . Str::random(8) . '.' . $ext;
                return $disco->copy($r, $n) ? $n : throw new \RuntimeException('No se pudo preparar el archivo.');
            };
            $reel = $x->es_reel;
            $video = $copia($x->video, 'mp4');
            $img = $copia($x->imagen, 'jpg');
            $p = RedPublicacion::create([
                'cuenta_id' => $cuenta->id, 'user_id' => Auth::id(), 'producto_id' => count($x->productos) === 1 && Producto::whereKey($x->productos[0]['id'])->exists() ? $x->productos[0]['id'] : null,
                'tipo' => $reel ? 'video' : 'foto', 'texto' => $x->texto, 'en_facebook' => $fb, 'en_instagram' => $ig,
                'estado' => $cuando ? 'programada' : 'pendiente', 'programada_para' => $cuando ?? ($reel ? now() : null),
            ] + ($reel ? ['video' => $video, 'portada' => $img, 'duracion' => $x->duracion, 'ancho' => 1080, 'alto' => 1920, 'peso' => $disco->size($video)] : ['imagen' => $img]));
            $x->update(['publicacion_id' => $p->id]);
            return $p;
        });
        if (is_string($res)) return $this->no($res, 409);
        if ($cuando) return $this->ok($pieza, ['msg' => 'Programada para el ' . $cuando->locale('es')->isoFormat('D [de] MMMM [a las] h:mm a')]);
        if ($pieza->es_reel) return $this->ok($pieza, ['msg' => 'El reel empieza a subir en menos de un minuto.']);
        Meta::publicar($res);
        return $res->estado === 'error' ? $this->no('No se pudo publicar: ' . $res->error) : $this->ok($pieza, ['msg' => $res->estado === 'publicada' ? 'Publicada en ' . $res->redes_texto . '.' : 'Salió solo en una red: ' . $res->error]);
    }

    public function cancelar(ContenidoPieza $pieza): JsonResponse
    {
        return DB::transaction(function () use ($pieza) {
            $p = $pieza->publicacion_id ? RedPublicacion::lockForUpdate()->find($pieza->publicacion_id) : null;
            if (!$p || $p->estado !== 'programada') return $this->no('Esta pieza ya no está esperando para publicarse.', 409);
            $p->borrarArchivos();
            $p->delete();
            $pieza->update(['publicacion_id' => null]);
            return $this->ok($pieza, ['msg' => 'Se canceló. La pieza sigue aprobada.']);
        });
    }
}
