<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\RedCuenta;
use App\Models\WaAutorizacion;
use App\Models\WaCampana;
use App\Models\WaEnvio;
use App\Models\WaPlantilla;
use App\Support\Meta;
use App\Support\TiendaActual;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

// Mis redes → WhatsApp: conectar el número, plantillas, personas autorizadas y campañas masivas (API oficial de Meta)
class whatsappController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:editar-negocio');
        $this->middleware(function ($r, $next) {
            abort_unless(TiendaActual::id(), 403);
            return $next($r);
        });
    }

    private function base(string $tab): array
    {
        return ['tab' => $tab, 'cuenta' => WhatsApp::cuenta(), 'esAdmin' => (bool) Auth::user()->es_superadmin, 'puede' => WhatsApp::puedeConectar(TiendaActual::tienda())];
    }

    private function cuentaActiva(): RedCuenta
    {
        $c = WhatsApp::cuenta();
        abort_unless($c && $c->estado === 'activa', 422, 'Primero conecte su número de WhatsApp.');
        return $c;
    }

    // ---------- Campañas ----------
    public function index()
    {
        return view('whatsapp.index', $this->base('campanas') + [
            'campanas' => WaCampana::with('plantilla:id,titulo')->latest('id')->limit(50)->get(),
            'autorizados' => WaAutorizacion::where('acepta', true)->count(),
            'aprobadas' => WaPlantilla::where('estado', 'APPROVED')->count(),
        ]);
    }

    public function campanaNueva()
    {
        $b = $this->base('campanas');
        if (!$b['cuenta']) return redirect()->route('whatsapp.index');
        return view('whatsapp.campana-nueva', $b + [
            'plantillas' => WaPlantilla::where('cuenta_id', $b['cuenta']->id)->where('estado', 'APPROVED')->latest('id')->get(),
            'listas' => $this->listas(), 'autorizados' => WaAutorizacion::where('acepta', true)->count(),
        ]);
    }

    private function listas()
    {
        return WaAutorizacion::where('acepta', true)->whereNotNull('lista')->selectRaw('lista, COUNT(*) n')->groupBy('lista')->orderBy('lista')->pluck('n', 'lista');
    }

    // Queda en borrador con la lista de personas; se envía solo al confirmar en la siguiente pantalla
    public function campanaGuardar(Request $request)
    {
        $c = $this->cuentaActiva();
        $d = $request->validate(['nombre' => 'required|string|max:100', 'plantilla_id' => 'required|integer', 'lista' => 'nullable|string|max:60'],
            ['nombre.required' => 'Póngale un nombre a la campaña.', 'plantilla_id.required' => 'Elija una plantilla.']);
        $p = WaPlantilla::where('cuenta_id', $c->id)->where('estado', 'APPROVED')->find($d['plantilla_id']);
        if (!$p) return back()->withInput()->withErrors('Elija una plantilla aprobada.');
        $q = WaAutorizacion::where('acepta', true)->when($d['lista'] ?? null, fn ($w, $l) => $w->where('lista', $l));
        if (!$q->exists()) return back()->withInput()->withErrors('No hay personas autorizadas en esa lista.');
        $k = DB::transaction(function () use ($d, $c, $p, $q) {
            $k = WaCampana::create(['cuenta_id' => $c->id, 'plantilla_id' => $p->id, 'user_id' => Auth::id(), 'nombre' => $d['nombre'], 'lista' => $d['lista'] ?? null]);
            $q->select('id', 'telefono', 'nombre')->chunkById(1000, function ($l) use ($k) {
                WaEnvio::insert($l->map(fn ($a) => ['tienda_id' => $k->tienda_id, 'campana_id' => $k->id, 'telefono' => $a->telefono, 'nombre' => $a->nombre, 'estado' => 'pendiente', 'created_at' => now(), 'updated_at' => now()])->all());
            });
            return $k;
        });
        return redirect()->route('whatsapp.campana', $k);
    }

    public function campana(Request $request, WaCampana $campana)
    {
        $ver = $request->get('ver');
        $p = $campana->plantilla;
        $r = $campana->resumen();
        return view('whatsapp.campana', $this->base('campanas') + ['k' => $campana, 'p' => $p, 'r' => $r, 'ver' => $ver,
            'costo' => WhatsApp::costoCop($campana->estado === 'borrador' ? $r['total'] : $r['entregados'], $p->categoria),
            'horario' => WhatsApp::enHorario(), 'proximo' => WhatsApp::proximoHorario(),
            'envios' => $campana->envios()->when($ver === 'respondieron', fn ($q) => $q->whereNotNull('respondio_en'))
                ->when(isset(WaEnvio::ESTADOS[$ver]), fn ($q) => $q->where('estado', $ver))->orderBy('id')->paginate(50)->withQueryString()]);
    }

    public function campanaEnviar(Request $request, WaCampana $campana)
    {
        $this->cuentaActiva();
        $d = $request->validate(['cuando' => 'required|in:ahora,programar', 'programada_para' => 'nullable|required_if:cuando,programar|date'], ['programada_para.required_if' => 'Elija la fecha y la hora.']);
        $f = null;
        if ($d['cuando'] === 'programar') {
            $f = Carbon::parse($d['programada_para']);
            if ($f->isPast()) return back()->withErrors('La fecha programada debe ser en el futuro.');
            if (!WhatsApp::enHorario($f)) return back()->withErrors('La ley solo permite enviar publicidad de lunes a viernes de 7 a. m. a 7 p. m. y sábados de 8 a. m. a 3 p. m., sin domingos ni festivos. Elija otra hora.');
        }
        // Un solo cambio de estado aunque toquen dos veces el botón
        $ok = WaCampana::whereKey($campana->id)->whereIn('estado', ['borrador', 'pausada'])->update(['estado' => 'enviando', 'programada_para' => $f, 'error' => null]);
        if (!$ok) return back()->withErrors('Esta campaña ya se estaba enviando.');
        return back()->with('success', $f ? 'Campaña programada para el ' . $f->locale('es')->isoFormat('dddd D [de] MMMM [a las] h:mm a') . '.'
            : (WhatsApp::enHorario() ? '¡Listo! Empieza a salir en menos de un minuto. Puede cerrar esta página.' : 'Listo. Empieza a salir el ' . WhatsApp::proximoHorario()->locale('es')->isoFormat('dddd D [de] MMMM [a las] h:mm a') . ', que es cuando la ley lo permite.'));
    }

    public function campanaPausar(WaCampana $campana)
    {
        WaCampana::whereKey($campana->id)->where('estado', 'enviando')->update(['estado' => 'pausada', 'error' => null]);
        return back()->with('success', 'Campaña pausada. Los que ya salieron no se pueden devolver.');
    }

    public function campanaCancelar(WaCampana $campana)
    {
        if ($campana->estado === 'borrador') {
            $campana->delete();
            return redirect()->route('whatsapp.index')->with('success', 'Borrador eliminado.');
        }
        if (WaCampana::whereKey($campana->id)->whereIn('estado', ['enviando', 'pausada'])->update(['estado' => 'cancelada', 'terminada_en' => now(), 'error' => null])) {
            $campana->envios()->where('estado', 'pendiente')->update(['estado' => 'omitido', 'error' => 'Campaña cancelada.']);
        }
        return back()->with('success', 'Campaña cancelada: no sale ningún mensaje más.');
    }

    public function campanaProbar(Request $request, WaCampana $campana)
    {
        $this->cuentaActiva();
        $tel = WhatsApp::telefono($request->input('telefono'));
        if (!$tel) return back()->withErrors('Escriba un celular válido, por ejemplo 3001234567.');
        try {
            WhatsApp::probar($campana->plantilla, $tel, Auth::user()->name);
        } catch (Throwable $e) {
            return back()->withErrors('No salió la prueba: ' . $e->getMessage());
        }
        return back()->with('success', 'Prueba enviada al +' . $tel . '. Revise cómo le llegó antes de enviar a todos.');
    }

    // ---------- Plantillas ----------
    public function plantillas()
    {
        $b = $this->base('plantillas');
        if (!$b['cuenta']) return redirect()->route('whatsapp.index');
        return view('whatsapp.plantillas', $b + ['plantillas' => WaPlantilla::where('cuenta_id', $b['cuenta']->id)->latest('id')->get(), 'tienda' => TiendaActual::tienda()]);
    }

    public function plantillaGuardar(Request $request)
    {
        $c = $this->cuentaActiva();
        $d = $request->validate([
            'titulo' => 'required|string|max:80', 'categoria' => 'required|in:MARKETING,UTILITY', 'cuerpo' => 'required|string|min:10|max:1000',
            'imagen' => 'nullable|image|max:8192', 'boton_texto' => 'nullable|required_with:boton_url|string|max:25', 'boton_url' => 'nullable|url:https|max:500',
        ], ['titulo.required' => 'Póngale un nombre a la plantilla.', 'cuerpo.required' => 'Escriba el mensaje.', 'cuerpo.min' => 'El mensaje es muy corto.', 'cuerpo.max' => 'El mensaje puede tener máximo 1.000 letras.',
            'boton_url.url' => 'El enlace del botón debe empezar por https://', 'boton_texto.required_with' => 'Escriba el texto del botón.', 'imagen.image' => 'El archivo debe ser una foto (JPG o PNG).', 'imagen.max' => 'La foto pesa más de 8 MB.']);
        $cuerpo = trim(preg_replace("/\n{3,}/", "\n\n", str_replace("\r", '', $d['cuerpo'])));
        // Reglas de Meta: así no se pierde un día esperando un rechazo
        if (preg_match('/\{\{|\}\}/', $cuerpo) || preg_match('/\{(?!nombre\})/', $cuerpo)) return back()->withInput()->withErrors('El único dato automático es {nombre}. Quite las otras llaves { }.');
        if (substr_count($cuerpo, '{nombre}') > 1) return back()->withInput()->withErrors('Use {nombre} una sola vez.');
        if (str_starts_with($cuerpo, '{nombre}') || str_ends_with($cuerpo, '{nombre}')) return back()->withInput()->withErrors('Meta no acepta que el mensaje empiece o termine con {nombre}. Escriba, por ejemplo: "Hola {nombre}, …"');

        $imagen = null;
        try {
            if ($request->hasFile('imagen')) $imagen = $this->guardarJpg($request->file('imagen')->getRealPath());
            $p = new WaPlantilla(['cuenta_id' => $c->id, 'titulo' => $d['titulo'], 'nombre' => trim(mb_substr(Str::slug($d['titulo'], '_'), 0, 60), '_') . '_' . strtolower(Str::random(6)),
                'categoria' => $d['categoria'], 'cuerpo' => $cuerpo, 'imagen' => $imagen, 'boton_texto' => $d['boton_texto'] ?? null, 'boton_url' => $d['boton_url'] ?? null]);
            WhatsApp::crearPlantilla($p); // se guarda solo si Meta la recibió
        } catch (Throwable $e) {
            if ($imagen) Storage::disk('public')->delete($imagen);
            return back()->withInput()->withErrors('Meta no recibió la plantilla: ' . $e->getMessage());
        }
        return redirect()->route('whatsapp.plantillas')->with('success', $p->estado === 'APPROVED' ? '¡Aprobada! Ya puede usarla en una campaña.' : 'Plantilla enviada a Meta. Casi siempre la revisan en minutos, pero puede tardar hasta 24 horas.');
    }

    public function plantillasActualizar()
    {
        try {
            WhatsApp::actualizarPlantillas($this->cuentaActiva());
        } catch (Throwable $e) {
            return back()->withErrors($e->getMessage());
        }
        return back()->with('success', 'Estado actualizado.');
    }

    public function plantillaBorrar(WaPlantilla $plantilla)
    {
        if (WaCampana::where('plantilla_id', $plantilla->id)->exists()) return back()->withErrors('Esa plantilla ya se usó en una campaña y no se puede borrar, para conservar el reporte.');
        try {
            WhatsApp::borrarPlantilla($plantilla);
        } catch (Throwable $e) {
            return back()->withErrors('Meta no dejó borrarla: ' . $e->getMessage());
        }
        if ($plantilla->imagen) Storage::disk('public')->delete($plantilla->imagen);
        $plantilla->delete();
        return back()->with('success', 'Plantilla borrada.');
    }

    // ---------- Personas autorizadas ----------
    public function personas(Request $request)
    {
        $q = trim((string) $request->get('q'));
        $ver = $request->get('ver') === 'bajas' ? 'bajas' : 'autorizados';
        return view('whatsapp.personas', $this->base('personas') + ['q' => $q, 'ver' => $ver, 'listas' => $this->listas(),
            'personas' => WaAutorizacion::where('acepta', $ver === 'autorizados')->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nombre', 'like', "%$q%")->orWhere('telefono', 'like', "%$q%")->orWhere('lista', 'like', "%$q%")))->latest('id')->paginate(50)->withQueryString(),
            'nSi' => WaAutorizacion::where('acepta', true)->count(), 'nNo' => WaAutorizacion::where('acepta', false)->count(),
            'clientes' => Cliente::with('persona:id,razon_social,telefono')->whereHas('persona', fn ($w) => $w->whereNotNull('telefono')->where('telefono', '<>', ''))->latest('id')->limit(500)->get()
                ->map(fn ($c) => ['id' => $c->id, 'nombre' => $c->persona->razon_social, 'tel' => WhatsApp::telefono($c->persona->telefono)])->filter(fn ($c) => $c['tel'])
                ->reject(fn ($c) => isset($this->yaEstan()[$c['tel']]))->unique('tel')->values()]);
    }

    private ?array $ya = null;
    private function yaEstan(): array
    {
        return $this->ya ??= WaAutorizacion::pluck('telefono')->flip()->all();
    }

    public function personasGuardar(Request $request)
    {
        $d = $request->validate(['origen' => 'required|string|min:5|max:200', 'declara' => 'accepted', 'lista' => 'nullable|string|max:60', 'texto' => 'nullable|string|max:400000', 'clientes' => 'nullable|array|max:500', 'clientes.*' => 'integer'],
            ['origen.required' => 'Escriba cómo le autorizaron (por ejemplo: "Lo aceptaron al comprar en la tienda").', 'origen.min' => 'Explique un poco más cómo le autorizaron.', 'declara.accepted' => 'Marque la casilla: solo puede agregar a quien le autorizó.']);
        $filas = [];
        foreach (preg_split('/\R/', (string) ($d['texto'] ?? '')) as $l) {
            if (trim($l) === '') continue;
            [$tel, $nombre] = self::leerLinea($l);
            $filas[] = [$tel, $nombre];
        }
        foreach (Cliente::with('persona')->whereIn('id', $d['clientes'] ?? [])->get() as $c) $filas[] = [WhatsApp::telefono($c->persona?->telefono), $c->persona?->razon_social];
        if (!$filas) return back()->withInput()->withErrors('Pegue los números o marque sus clientes.');
        if (count($filas) > 5000) return back()->withInput()->withErrors('Agregue máximo 5.000 personas a la vez.');
        $ok = $malos = $bajas = 0;
        $lista = trim((string) ($d['lista'] ?? '')) ?: null;
        DB::transaction(function () use ($filas, $d, $lista, &$ok, &$malos, &$bajas) {
            foreach ($filas as [$tel, $nombre]) {
                if (!$tel) $malos++;
                elseif (WaAutorizacion::autorizar($tel, $nombre, $d['origen'], $lista, Auth::id())) $ok++;
                else $bajas++;
            }
        });
        return redirect()->route('whatsapp.personas')->with('success', "$ok personas autorizadas." . ($malos ? " $malos líneas sin un celular válido no se agregaron." : '') . ($bajas ? " $bajas habían pedido no recibir más y siguen por fuera." : ''));
    }

    /** "María Pérez, 300 123 4567" o pegado de Excel → [573001234567, 'María Pérez'] */
    public static function leerLinea(string $l): array
    {
        $tel = null;
        $nombre = [];
        foreach (preg_split('/[\t;,|]+/', $l) as $parte) {
            $parte = trim($parte);
            if (!$tel && preg_match('/\+?\d[\d\s().\-]{8,}\d/', $parte, $m) && ($t = WhatsApp::telefono(trim($m[0])))) {
                $tel = $t;
                $parte = trim(str_replace($m[0], '', $parte), " \t-:.");
            }
            if ($parte !== '' && preg_match('/\p{L}/u', $parte) && !str_contains($parte, '@')) $nombre[] = $parte;
        }
        return [$tel, mb_substr($nombre[0] ?? '', 0, 120) ?: null];
    }

    public function personaBaja(WaAutorizacion $persona)
    {
        WaAutorizacion::darDeBaja($persona->telefono, 'La quitó el negocio');
        return back()->with('success', 'Listo: no se le envían más campañas.');
    }

    // ---------- Número ----------
    // Registro integrado de Meta: el navegador manda el código y la cuenta; el acceso lo pide el servidor
    public function conectar(Request $request)
    {
        abort_unless(WhatsApp::puedeConectar(TiendaActual::tienda()), 403);
        $d = $request->validate(['code' => 'required|string|max:2000', 'waba_id' => 'required|regex:/^\d{5,40}$/', 'phone_number_id' => 'nullable|regex:/^\d{5,40}$/']);
        try {
            WhatsApp::conectarConCodigo($d['code'], $d['waba_id'], $d['phone_number_id'] ?? null, Auth::id());
        } catch (Throwable $e) {
            Meta::anotarError('WhatsApp (' . (TiendaActual::tienda()->codigo ?? '') . ')', $e->getMessage());
            return response()->json(['message' => $e->getMessage()], 422);
        }
        session()->flash('success', '¡Listo! Su WhatsApp quedó conectado. Ahora agregue el medio de pago en Meta y cree su primera plantilla.');
        return response()->json(['ok' => true]);
    }

    // Conexión con los datos de Meta (solo administrador de LocalPro): sirve antes de que Meta apruebe el registro integrado
    public function conectarManual(Request $request)
    {
        abort_unless(Auth::user()->es_superadmin, 403);
        $d = $request->validate(['waba_id' => 'required|regex:/^\d{5,40}$/', 'phone_number_id' => 'required|regex:/^\d{5,40}$/', 'token' => 'required|string|min:20|max:2000'],
            ['waba_id.*' => 'El ID de la cuenta de WhatsApp son solo números.', 'phone_number_id.*' => 'El ID del número son solo números (no es el celular).', 'token.*' => 'Pegue el token completo.']);
        try {
            $c = WhatsApp::conectar(trim($d['token']), $d['waba_id'], $d['phone_number_id'], Auth::id());
        } catch (Throwable $e) {
            return back()->withInput($request->except('token'))->withErrors('No se conectó: ' . $e->getMessage());
        }
        return redirect()->route('whatsapp.index')->with('success', 'Conectado: ' . $c->page_nombre . '.');
    }

    // Foto en JPG de máximo 1200 px para que cargue rápido en el celular
    private function guardarJpg(string $origen): string
    {
        $img = @imagecreatefromstring((string) file_get_contents($origen));
        if (!$img) throw new \RuntimeException('no se pudo leer la foto; use JPG o PNG.');
        [$w, $h] = [imagesx($img), imagesy($img)];
        $e = min(1, 1200 / max($w, $h));
        [$nw, $nh] = [max(1, (int) round($w * $e)), max(1, (int) round($h * $e))];
        $l = imagecreatetruecolor($nw, $nh);
        imagefill($l, 0, 0, imagecolorallocate($l, 255, 255, 255));
        imagecopyresampled($l, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        ob_start(); imagejpeg($l, null, 85); $bin = ob_get_clean();
        $ruta = 'redes/' . TiendaActual::id() . '/wa-plantilla-' . Str::random(16) . '.jpg';
        Storage::disk('public')->put($ruta, $bin);
        return $ruta;
    }
}
