<?php
require __DIR__.'/vendor/autoload.php'; $app=require __DIR__.'/bootstrap/app.php'; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{User,Tienda}; use App\Support\TiendaActual; use Illuminate\Support\Facades\{Auth,Http,DB,Route}; use Illuminate\Http\Request;
try {
$f=0; $ok=function($n,$b) use(&$f){ echo $b?'ok ':'FALLA ',$n,"\n"; if(!$b)$f++; };
foreach(array_merge(...array_values(array_map(fn($x)=>[$x[0]],(new ReflectionClass(App\Support\MiaPantallas::class))->getConstant('PANTALLAS')))) as $r) if(!Route::has($r)) $ok("ruta $r",false);
$t=Tienda::forceCreate(['nombre'=>'Restaurante Prueba','slug'=>'r-prueba']); $u=User::forceCreate(['name'=>'Dueña','email'=>'d@example.com','password'=>'x','tienda_id'=>$t->id]);
config(['services.groq.key'=>'x','services.groq.max_dia'=>900]);
$mala="1. Abre **Egresos**.\n2. Usa los filtros **Desde** y **Hasta**.\n3. Pulsa **Ver**; aparecerá la lista.\n4. Haz clic en **Exportar a Excel**.";
$buena="Entra a **Egresos**, pon **Desde** y **Hasta**, toca **Filtrar** y luego **Imprimir**.";
$cola=[]; $vistos=[];
Http::fake(function($r) use(&$cola,&$vistos){ $vistos[]=$r->data(); return Http::response(['choices'=>[['message'=>['content'=>array_shift($cola)]]]]); });
$q=function($resp,$msg='como imprimo los egresos de nomina',$conTienda=true) use(&$cola,&$vistos,$app,$u,$t){ $cola=$resp; $vistos=[]; if($conTienda){Auth::login($u); TiendaActual::set($t->id);} else {Auth::logout(); TiendaActual::set(null);} $r=Request::create('/asistente','POST',['mensaje'=>$msg]); $r->setUserResolver(fn()=>$conTienda?$u:null); $app->instance('request',$r); return $app->make(App\Http\Controllers\AsistenteController::class)->responder($r)->getData(true)['texto']??'NADA'; };
$x=$q([$buena]); $ok('buena pasa directo',$x===$buena && count($vistos)===1); $ok('recibe botones reales',str_contains($vistos[0]['messages'][0]['content'],'BOTONES Y CAMPOS QUE DE VERDAD EXISTEN')); echo 'largo prompt ',mb_strlen($vistos[0]['messages'][0]['content']),"\n";
$x=$q([$mala,$buena]); $ok('mala se corrige',$x===$buena && count($vistos)===2);
$x=$q([$mala,$mala]); $ok('insiste: segura',str_contains($x,'No quiero darte pasos equivocados') && !str_contains($x,'SIN_DATO')); echo $x,"\n";
$ok('queda en pendientes',(int)DB::table('asistente_mensajes')->orderByDesc('id')->value('sin_respuesta')===1);
$x=$q([$mala."\n[REPORTE:falla] no imprime",$buena]); $ok('reporte no se pierde',App\Models\Opinion::count()===1 && !str_contains($x,'REPORTE'));
$x=$q(['Hola, crea tu cuenta y toca **Empezar gratis ya**.'],'hola',false); $ok('visitante no se toca',count($vistos)===1);
echo $f?"MAL\n":"TODO-OK\n";
} catch(\Throwable $e){ echo get_class($e),': ',substr($e->getMessage(),0,900),' ',$e->getFile(),':',$e->getLine(),"\n"; }
