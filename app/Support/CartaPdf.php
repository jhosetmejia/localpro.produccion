<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Carta que el negocio ya tiene hecha, en PDF o en fotos (2026-12-27, Jhoset). El navegador del dueño convierte cada
 * página en imagen antes de subirla: así abre de una en iPhone y Android (en muchos Android un PDF se descarga en vez
 * de verse) y no carga el servidor. Si no se pudo convertir, queda solo el PDF con un botón para abrirlo.
 */
class CartaPdf
{
    public const MAX_PAGINAS = 15;

    public static function leer(int $tiendaId): ?object
    {
        $c = DB::table('cartas_pdf')->where('tienda_id', $tiendaId)->first();
        if (!$c) return null;
        $disco = Storage::disk('public');
        $c->paginas = array_map(fn ($p) => ['url' => $disco->url($p[0]), 'ancho' => $p[1], 'alto' => $p[2]], json_decode((string) $c->paginas, true) ?: []);
        $c->pdf_url = $c->pdf ? $disco->url($c->pdf) : null;
        $c->en_qr = (bool) $c->en_qr;
        $c->fecha = \Illuminate\Support\Carbon::parse($c->updated_at);
        return $c;
    }

    // Guarda la carta nueva y borra los archivos de la anterior. El enlace y el QR no cambian.
    public static function guardar(int $tiendaId, ?UploadedFile $pdf, array $imagenes): void
    {
        $disco = Storage::disk('public');
        $carpeta = 'cartas-pdf/' . $tiendaId . '/' . Str::lower(Str::random(16));
        $anterior = DB::table('cartas_pdf')->where('tienda_id', $tiendaId)->value('carpeta');
        try {
            $paginas = [];
            foreach (array_values($imagenes) as $i => $img) {
                [$ancho, $alto] = @getimagesize($img->getRealPath()) ?: [0, 0];
                $ruta = $disco->putFileAs($carpeta, $img, 'pagina-' . ($i + 1) . '.' . ($img->guessExtension() ?: 'jpg'));
                if (!$ruta) throw new \RuntimeException('No se pudo guardar la página ' . ($i + 1) . ' de la carta.');
                $paginas[] = [$ruta, $ancho, $alto];
            }
            $rutaPdf = null;
            if ($pdf && !($rutaPdf = $disco->putFileAs($carpeta, $pdf, 'carta.pdf'))) throw new \RuntimeException('No se pudo guardar el PDF de la carta.');
            DB::table('cartas_pdf')->updateOrInsert(['tienda_id' => $tiendaId], [
                'carpeta' => $carpeta, 'pdf' => $rutaPdf, 'paginas' => json_encode($paginas), 'en_qr' => true,
                'updated_at' => now(), 'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $disco->deleteDirectory($carpeta);
            throw $e;
        }
        if ($anterior) $disco->deleteDirectory($anterior);
    }

    public static function usarEnQr(int $tiendaId, bool $si): void
    {
        DB::table('cartas_pdf')->where('tienda_id', $tiendaId)->update(['en_qr' => $si]);
    }

    public static function borrar(int $tiendaId): void
    {
        $carpeta = DB::table('cartas_pdf')->where('tienda_id', $tiendaId)->value('carpeta');
        DB::table('cartas_pdf')->where('tienda_id', $tiendaId)->delete();
        if ($carpeta) Storage::disk('public')->deleteDirectory($carpeta);
    }
}
