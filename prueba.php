<?php
require 'vendor/autoload.php'; $app=require 'bootstrap/app.php'; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\{Schema,Storage,DB,Route}; use Illuminate\Http\{Request,UploadedFile}; use App\Support\{CartaPdf,TiendaActual};
error_reporting(E_ALL);
function ok($n,$c){ echo ($c?'OK   ':'MAL  ').$n."\n"; if(!$c){echo "::error::$n\n"; $GLOBALS['m']=1;} }
Schema::create('tiendas',function($t){$t->id();$t->string('nombre');$t->string('slug');});
Schema::create('cartas_ia',function($t){$t->id();$t->integer('tienda_id');$t->boolean('en_qr')->default(0);});
(require 'database/migrations/2026_12_27_150000_cartas_pdf.php')->up();
DB::table('tiendas')->insert(['id'=>5,'nombre'=>'El Laguito','slug'=>'el-laguito']);
DB::table('cartas_ia')->insert(['tienda_id'=>5,'en_qr'=>0]);
Storage::fake('public'); TiendaActual::set(5); $d=Storage::disk('public');
app('request')->setLaravelSession(app('session')->driver());
$cl=App\Http\Controllers\miCartaController::class; $c=(new ReflectionClass($cl))->newInstanceWithoutConstructor();
$img=fn($n)=>UploadedFile::fake()->image($n,800,1100);
$tmp=tempnam('/tmp','p'); file_put_contents($tmp,"%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF"); $pdf=fn()=>new UploadedFile($tmp,'carta.pdf','application/pdf',null,true);
$req=function($files){$r=Request::create('/mi-carta/pdf','POST',[],[],$files,['HTTP_ACCEPT'=>'application/json']);$r->setLaravelSession(app('session')->driver());return $r;};
$r=$c->guardarPdf($req(['paginas'=>[$img('a.jpg'),$img('b.jpg')],'pdf'=>$pdf()]));
$x=CartaPdf::leer(5); ok('guarda 2 paginas y pdf',$r->getData()->ok && count($x->paginas)==2 && $x->paginas[0]['alto']==1100 && $x->pdf_url && $x->en_qr); $vieja=$x->carpeta;
$t=App\Models\Tienda::find(5); $t->ciudad='Pasto';
$h=view('catalogo.carta-pdf',['tienda'=>$t,'carta'=>$x])->render(); ok('pagina publica',substr_count($h,'<img ')==2 && str_contains($h,'Descargar en PDF') && !str_contains($h,'@if'));
$h=view('negocio._carta-pdf',['tienda'=>$t,'cartaPdf'=>$x,'listo'=>true])->render(); ok('panel con carta',str_contains($h,'Cambiar mi carta')&&str_contains($h,'2 páginas'));
$h=view('negocio._carta-pdf',['tienda'=>$t,'cartaPdf'=>null,'listo'=>true])->render(); ok('panel vacio',str_contains($h,'Subir PDF'));
$c->guardarPdf($req(['pdf'=>$pdf()])); $x=CartaPdf::leer(5); ok('solo pdf y borra la anterior',!$x->paginas && $x->pdf_url && !$d->exists($vieja));
$h=view('catalogo.carta-pdf',['tienda'=>$t,'carta'=>$x])->render(); ok('boton abrir',str_contains($h,'Abrir la carta'));
$real=function($n,$t){$f=tempnam('/tmp','r');file_put_contents($f,$t);return new UploadedFile($f,$n,str_ends_with($n,'pdf')?'application/pdf':'image/jpeg',null,true);};
foreach(['vacio'=>[],'html disfrazado'=>['paginas'=>[$real('a.jpg','<script>1</script>')]],'pdf falso'=>['pdf'=>$real('c.pdf','<html>hola')],'16 paginas'=>['paginas'=>array_map(fn($i)=>$img("$i.jpg"),range(1,16))]] as $n=>$f){ try{$c->guardarPdf($req($f));ok("rechaza $n",false);}catch(Illuminate\Validation\ValidationException $e){ok("rechaza $n: ".collect($e->errors())->flatten()->first(),true);} }
$q=fn($v)=>Request::create('/x','POST',['en_qr'=>$v]);
$c->qrPdf($q(0)); ok('apaga qr',!CartaPdf::leer(5)->en_qr); $c->qrPdf($q(1)); $c->qrIa($q(1)); ok('IA en qr apaga pdf',!CartaPdf::leer(5)->en_qr);
$c->borrarPdf(); ok('borra',!CartaPdf::leer(5) && !$d->allFiles());
exit($GLOBALS['m']??0);
