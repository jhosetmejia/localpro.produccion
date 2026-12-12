<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

// 2026-12-11 (Jhoset): logo "Matrimonio de Judith & Jorge" en los logos generales de LocalPro 360 (/360),
// igual que si lo subiera el súper administrador. No se repite si ya está.
return new class extends Migration
{
    public function up(): void
    {
        try {
            $origen = resource_path('giro360/matrimonio-judith-jorge.png');
            if (! is_file($origen)) {
                return;
            }
            $d = Storage::disk('public');
            $id = 'judithjorg'; // 10 letras: así se puede borrar desde /360/avanzado
            $indice = 'giro360/logos.json';
            $lista = $d->exists($indice) ? (json_decode($d->get($indice), true) ?: []) : [];
            foreach ($lista as $x) {
                if (($x['id'] ?? '') === $id) {
                    return;
                }
            }
            $archivo = 'giro360/logos/matrimonio-judith-jorge-'.$id.'.png';
            $d->put($archivo, file_get_contents($origen));
            array_unshift($lista, ['id' => $id, 'nombre' => 'Matrimonio de Judith & Jorge', 'archivo' => $archivo, 'creado' => now()->toDateTimeString()]);
            $d->put($indice, json_encode($lista, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function down(): void
    {
    }
};
