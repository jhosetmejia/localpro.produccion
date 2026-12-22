<?php
require 'vendor/autoload.php'; $app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\{Schema,Artisan,DB}; use Illuminate\Support\Carbon; use App\Models\{RedCuenta,RedPublicacion,Ajuste};
Schema::create('ajustes', fn($t)=>[$t->string('clave')->primary(),$t->text('valor')->nullable(),$t->timestamps()]);
Schema::create('tiendas', fn($t)=>[$t->id(),$t->string('nombre')->nullable(),$t->timestamps()]);
Schema::create('redes_cuentas', function($t){$t->id();$t->integer('tienda_id');foreach(['tipo','page_id','page_nombre','page_foto','page_token','ig_id','ig_usuario','ig_foto','conectado_por','error'] as $c)$t->text($c)->nullable();$t->string('estado')->default('activa');$t->timestamp('sincronizado_en')->nullable();$t->timestamps();});
Schema::create('redes_publicaciones', function($t){$t->id();$t->integer('tienda_id');foreach(['cuenta_id','user_id','producto_id','tipo','texto','imagen','fb_post_id','ig_media_id','error','video','portada','duracion','ancho','alto','peso'] as $c)$t->text($c)->nullable();$t->boolean('en_facebook')->default(1);$t->boolean('en_instagram')->default(0);$t->string('estado')->default('pendiente');$t->timestamp('programada_para')->nullable();$t->timestamp('publicada_en')->nullable();$t->timestamps();});
function corre(){Artisan::call('redes:cargar-localpro');echo trim(Artisan::output())," | ";foreach(RedPublicacion::withoutGlobalScopes()->orderBy('programada_para')->get() as $p)echo "\n  ",$p->programada_para," ",$p->imagen," t",$p->tienda_id," ",$p->tipo," reel=",(int)$p->es_reel_facebook," ",$p->video_url," ig=",(int)$p->en_instagram," ",Storage::disk('public')->size($p->imagen);echo "\n";}
class_alias(Illuminate\Support\Facades\Storage::class,'Storage');
Carbon::setTestNow('2026-12-21 23:00'); echo "SIN CONECTAR: "; corre();
App\Support\TiendaActual::set(1);
RedCuenta::create(['page_id'=>'318716124660602','page_nombre'=>'LocalPro','page_token'=>'x','ig_id'=>'9','estado'=>'activa']);
App\Support\TiendaActual::set(null);
echo "A TIEMPO: "; corre(); echo "SEGUNDA VEZ (no duplica): "; corre();
RedPublicacion::withoutGlobalScopes()->delete(); Ajuste::query()->delete();
Carbon::setTestNow('2026-12-23 15:00'); echo "TARDE 23 dic 3pm: "; corre();
