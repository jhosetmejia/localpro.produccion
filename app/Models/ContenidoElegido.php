<?php

namespace App\Models;

use App\Models\Concerns\PerteneceATienda;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

// Lo que el negocio escogió para publicitar en el mes: categorías completas o productos sueltos
class ContenidoElegido extends Model
{
    use PerteneceATienda;

    public const MAX = 100;

    protected $table = 'contenido_elegidos';

    protected $fillable = ['mes', 'tipo', 'ref_id'];

    public static function mes(): string
    {
        return now()->format('Y-m');
    }

    /** Productos que sí se pueden usar en una pieza (igual que Contenido::porQueNo, sin mirar el archivo de la foto) */
    public static function usables(): Builder
    {
        return Producto::where('productos.estado', 1)->where(fn ($q) => $q->whereNull('productos.disponible')->orWhere('productos.disponible', 1))
            ->where('productos.precio_venta', '>', 0)->whereNotNull('productos.img_path')->where('productos.img_path', '<>', '');
    }

    /** Deja en la consulta solo los productos escogidos para este mes */
    public static function filtrar(Builder $q): Builder
    {
        $e = self::where('mes', self::mes())->get(['tipo', 'ref_id'])->groupBy('tipo');
        return $q->where(fn ($w) => $w->whereIn('productos.id', $e->get('producto', collect())->pluck('ref_id'))
            ->orWhereHas('categorias', fn ($c) => $c->whereIn('categorias.id', $e->get('categoria', collect())->pluck('ref_id'))));
    }

    /** Categorías del negocio con productos para publicar: id, nombre, n */
    public static function categorias(string $q = '', ?array $ids = null)
    {
        return Categoria::join('caracteristicas as c', 'categorias.caracteristica_id', '=', 'c.id')
            ->when($q !== '', fn ($w) => $w->where('c.nombre', 'like', "%$q%"))
            ->when($ids !== null, fn ($w) => $w->whereIn('categorias.id', $ids))
            ->select('categorias.id as id', 'c.nombre as nombre')
            ->selectSub(self::usables()->join('categoria_producto as cp', 'cp.producto_id', '=', 'productos.id')->whereColumn('cp.categoria_id', 'categorias.id')->selectRaw('count(distinct productos.id)'), 'n')
            ->orderBy('c.nombre')->get();
    }

    /** Todo lo que necesita la pantalla */
    public static function resumen(): array
    {
        $e = self::where('mes', self::mes())->orderBy('id')->get();
        $cats = self::categorias('', $e->where('tipo', 'categoria')->pluck('ref_id')->all())->keyBy('id');
        $prods = Producto::whereIn('id', $e->where('tipo', 'producto')->pluck('ref_id'))->get()->keyBy('id');
        $lista = $e->map(function ($x) use ($cats, $prods) {
            $r = ($x->tipo === 'categoria' ? $cats : $prods)->get($x->ref_id);
            if (!$r) return null; // lo borraron
            return ['tipo' => $x->tipo, 'id' => (int) $x->ref_id, 'nombre' => $r->nombre] + ($x->tipo === 'categoria'
                ? ['n' => (int) $r->n, 'no' => $r->n ? null : 'Sin productos listos'] : ['n' => 1, 'no' => \App\Support\Contenido::porQueNo($r, 'precio')]);
        })->filter()->values();
        $ant = $lista->isEmpty() ? self::where('mes', '<', self::mes())->max('mes') : null;
        return ['lista' => $lista, 'total' => $lista->isEmpty() ? 0 : self::filtrar(self::usables())->count(),
            'mes' => now()->locale('es')->isoFormat('MMMM'), 'anterior' => $ant ? \Illuminate\Support\Carbon::parse($ant . '-01')->locale('es')->isoFormat('MMMM') : null];
    }
}
