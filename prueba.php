<?php
require 'vendor/autoload.php'; $app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\{DB,Http,Artisan}; use App\Models\{Asesor,LpchatUsuario as U}; use App\Support\{LpChat,LpChatVendedora,CursoAsesor};
$ok=function($n,$b){echo ($b?'OK   ':'FALLA '),$n,"\n";if(!$b)$GLOBALS['mal']=1;};
config(['services.groq.key'=>'x','services.groq.max_dia'=>900]); $visto=null;
Http::fake(function($r)use(&$visto){$visto=$r->data();return Http::response(['choices'=>[['message'=>['content'=>'¡Dale, tú puedes!']]]]);});
$mk=function($n,$m,$dias,$est='capacitacion'){$id=DB::table('users')->insertGetId(['name'=>$n,'email'=>strtolower(strtok($n,' ')).'@x.co','password'=>'x']);$a=Asesor::create(['user_id'=>$id,'cargo'=>'asesor','pais'=>'CO','codigo'=>'LCP-T'.$id,'activo'=>false,'estado'=>$est,'curso_modulos'=>$m]);DB::table('asesores')->where('id',$a->id)->update(['created_at'=>now()->subDays($dias)]);return $id;};
$todas=array_keys(CursoAsesor::lecciones()); echo 'lecciones: ',count($todas),"\n";
$a=$mk('Ana Ruiz',array_merge($todas,[90,91]),30); $b=$mk('Beto Gil',[],30); $c=$mk('Nuevo Hoy',[],0); $d=$mk('Rosa Baja',[],30,'rechazado');
Artisan::call('asesores:retomar-curso'); echo Artisan::output(); $T=app('mailer')->getSymfonyTransport()->messages();
$ok('solo dos correos',count($T)===2); foreach($T as $m) echo '  ',$m->getOriginalMessage()->getSubject(),"\n";
$bot=LpChatVendedora::bot(); $msg=fn($id)=>($u=U::where('user_id',$id)->first())&&($h=LpChat::directo($bot->id,$u->id))?LpChat::leer(DB::table('lpchat_mensajes')->where('chat_id',$h->id)->orderByDesc('id')->value('texto')):null;
$ok('a quien vio todo: solo la prueba',str_contains((string)$msg($a),'solo te falta la prueba')); $ok('a quien no vio nada',str_contains((string)$msg($b),'faltan '.count($todas).' lecciones')); $ok('nuevo y rechazado no',$msg($c)===null&&$msg($d)===null); echo $msg($a),"\n";
Artisan::call('asesores:retomar-curso'); $ok('no repite',count(app('mailer')->getSymfonyTransport()->messages())===2);
$p0=DB::table('prospectos')->count(); $ua=U::where('user_id',$a)->first();$h=LpChat::directo($bot->id,$ua->id); DB::table('lpchat_mensajes')->insert(['chat_id'=>$h->id,'usuario_id'=>$ua->id,'texto'=>'me dio miedo la prueba','created_at'=>now(),'updated_at'=>now()]);
LpChatVendedora::responder($h->id,$ua,$bot); $s=$visto['messages'][0]['content']; $ok('lo acompaña, no le vende',str_contains($s,'SOLO le falta presentar la prueba')&&!str_contains($s,'CICLO DE VENTA')); $ok('no es prospecto',DB::table('prospectos')->count()===$p0);
exit($mal??0);
