<?php
require __DIR__.'/vendor/autoload.php'; $app=require __DIR__.'/bootstrap/app.php'; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\{DB,Artisan,Mail}; use App\Models\{Tienda,User,Plan};
DB::statement('SET FOREIGN_KEY_CHECKS=0'); $mal=0; $ok=function($c,$t) use(&$mal){ echo ($c?'ok    ':'FALLA '),$t,"\n"; if(!$c) $mal++; };
config(['mail.mailers.cap'=>['transport'=>'array'],'mail.default'=>'cap']);
User::forceCreate(['name'=>'Admin','email'=>'admin@example.com','password'=>'x','es_superadmin'=>1]);
Plan::query()->delete(); $pr=Plan::forceCreate(['nombre'=>'Prueba 1 mes','precio'=>0,'dias'=>30,'activo'=>1]);
$mk=function($n,$correo,$tipo,$prod,$ventas,$dias) use($pr){
 $t=Tienda::forceCreate(['nombre'=>$n,'slug'=>\Str::slug($n),'email'=>$correo,'telefono'=>'3001112233','tipo_negocio'=>$tipo,'estado'=>'activa','plan_id'=>$pr->id,'plan_vence'=>today()->addDays($dias),'pais'=>'CO']);
 DB::table('tiendas')->where('id',$t->id)->update(['created_at'=>now()->subDays(20)]);
 DB::statement("SET sql_mode=''");
 for($i=0;$i<$prod;$i++) DB::table('productos')->insert(['tienda_id'=>$t->id,'codigo'=>'P'.$t->id.$i,'nombre'=>'x']);
 for($i=0;$i<$ventas;$i++) DB::table('pos_ventas')->insert(['tienda_id'=>$t->id,'numero'=>'V'.$t->id.$i,'user_id'=>1,'caja_id'=>1,'subtotal'=>1,'total'=>1,'estado'=>'pagada']);
};
$mk('Vacia','vacia@example.com','moda',0,0,10); $mk('Vacia dos','vacia@example.com','moda',0,0,10); $mk('Sin venta','sinventa@example.com','moda',2,0,10);
$mk('Con venta','venta@example.com','moda',2,3,10); $mk('Vencida','vencida@example.com','moda',0,0,-5); $mk('Evento','evento@example.com','eventos',0,0,20);
Artisan::call('negocios:activar',['--ver'=>true]); echo Artisan::output(); $ms=fn()=>Mail::mailer()->getSymfonyTransport()->messages(); $ok(count($ms())===0,'--ver no envia');
foreach([1,2] as $_){ Artisan::call('negocios:activar'); echo Artisan::output(); }
$a=[]; foreach($ms() as $x){$o=$x->getOriginalMessage(); $d=$o->getTo()[0]->getAddress(); $a[]=$d; echo $d,' | ',$o->getSubject(),' | ',trim(strip_tags($o->getHtmlBody())),"\n";}
sort($a); $ok($a===['admin@example.com','sinventa@example.com','vacia@example.com'],'una vez y solo a quienes toca'); exit($mal?1:0);
