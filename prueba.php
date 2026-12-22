<?php
require 'vendor/autoload.php'; $app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\{Schema,DB,Http,Mail}; use Illuminate\Http\Request;
if(!Schema::hasTable('ajustes')){
Schema::create('ajustes', fn($t)=>[$t->string('clave')->primary(),$t->text('valor')->nullable(),$t->timestamps()]);
Schema::create('planes', function($t){$t->id();$t->string('nombre');$t->decimal('precio')->default(0);$t->integer('dias')->nullable();$t->integer('orden')->default(0);$t->boolean('activo')->default(1);$t->timestamps();});
Schema::create('users', function($t){$t->id();$t->string('name');$t->string('email');$t->string('password')->nullable();$t->boolean('es_superadmin')->default(0);$t->timestamps();});
Schema::create('asistente_mensajes', function($t){$t->id();foreach(['sesion','pregunta','respuesta','pagina'] as $c)$t->text($c)->nullable();$t->boolean('sin_respuesta')->default(0);$t->boolean('resuelta')->default(0);$t->timestamps();});
Schema::create('asistente_conocimiento', function($t){$t->id();$t->text('pregunta');$t->text('respuesta');$t->boolean('activo')->default(1);$t->timestamps();});
Schema::create('prospectos', function($t){$t->id();foreach(['empresa','nombre','correo','telefono','ciudad','web','fuente','segmento','estado','token','notas'] as $c)$t->text($c)->nullable();$t->timestamps();});
DB::table('users')->insert(['name'=>'Admin','email'=>'a@a.co','es_superadmin'=>1]);}
if(($argv[1]??'')==='bd') exit;
config(['services.groq.key'=>'x','services.groq.max_dia'=>900]);
$resp='';$visto=null; Http::fake(function($r)use(&$resp,&$visto){$visto=$r->data();return Http::response(['choices'=>[['message'=>['content'=>$resp]]]]);});
$c=app(App\Http\Controllers\AsistenteController::class);
function pide($c,$m,$h=[],$tema='trabajo'){$r=Request::create('/asistente/ia','POST',['mensaje'=>$m,'historial'=>$h,'sesion'=>'s','tema'=>$tema]);$r->setUserResolver(fn()=>null);app()->instance('request',$r);return $c->responder($r)->getData(true);}
$ok=function($n,$b){echo ($b?'OK   ':'FALLA '),$n,"\n";if(!$b)$GLOBALS['mal']=1;};
$resp='Hola'; $r=pide($c,'hola'); $s=$visto['messages'][0]['content'];
$ok('responde',$r['ok']); $ok('sabe de la vacante',str_contains($s,'unete/LOCALPRO')&&str_contains($s,'100.000')&&str_contains($s,'ENTRÓ POR LA VACANTE'));
$ok('no manda a WhatsApp',!str_contains($s,'por WhatsApp: ')&&str_contains($s,'AHORA NO HAY WHATSAPP'));
echo substr($s,strpos($s,'- TRABAJO / VACANTE'),900),"\n";
pide($c,'hola',[],''); $ok('sin tema no fuerza vacante',!str_contains($visto['messages'][0]['content'],'ENTRÓ POR LA VACANTE'));
$resp="¡Listo Ana! Te escribimos.\n[CONTACTO: Ana Ruiz | 300 123 4567 | quiere trabajar]"; $r=pide($c,'soy Ana Ruiz, 3001234567');
$ok('quita la marca',$r['texto']==='¡Listo Ana! Te escribimos.'); $p=DB::table('prospectos')->first(); $ok('guarda prospecto',$p&&$p->telefono==='3001234567'&&$p->estado==='respondio'&&$p->segmento==='mia');
$ok('manda correo',count(app('mailer')->getSymfonyTransport()->messages())===1);
pide($c,'soy Ana Ruiz, 3001234567'); $ok('no repite',DB::table('prospectos')->count()===1&&count(app('mailer')->getSymfonyTransport()->messages())===1);
$resp="Ok\n[CONTACTO: Luis | 3119998888 | x]"; pide($c,'llámenme'); $ok('no acepta celular inventado',DB::table('prospectos')->count()===1);
exit($mal??0);
