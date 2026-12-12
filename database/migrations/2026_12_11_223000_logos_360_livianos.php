<?php

use App\Http\Controllers\giro360Controller;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

// 2026-12-11: los logos del 360 pesaban 2-5 MB (Judith & Jorge 1,9 MB, Erika 2,4 MB) y en los eventos con datos malos
// no alcanzaban a cargar: el video salía sin logo. Se pasan todos (generales y de cada negocio) a WebP de máx. 720 px.
return new class extends Migration
{
    public function up(): void
    {
        try {
            $d = Storage::disk('public');
            $indices = ['giro360/logos.json'];
            foreach ($d->directories('giro360') as $dir) {
                if (preg_match('#^giro360/t\d+$#', $dir) && $d->exists($dir . '/logos.json')) {
                    $indices[] = $dir . '/logos.json';
                }
            }
            foreach ($indices as $indice) {
                if (! $d->exists($indice)) {
                    continue;
                }
                $lista = json_decode($d->get($indice), true);
                if (! is_array($lista)) {
                    continue;
                }
                $cambio = false;
                foreach ($lista as &$x) {
                    if (empty($x['archivo']) || ! $d->exists($x['archivo'])) {
                        continue;
                    }
                    $nuevo = giro360Controller::logoLiviano($x['archivo'], 720, false); // el PNG viejo se deja: hay celulares con la página abierta en pleno evento
                    if ($nuevo !== $x['archivo']) {
                        $x['archivo'] = $nuevo;
                        $cambio = true;
                    }
                }
                unset($x);
                if ($cambio) {
                    $d->put($indice, json_encode($lista, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function down(): void
    {
    }
};
