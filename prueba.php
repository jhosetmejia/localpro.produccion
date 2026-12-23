<?php
require __DIR__.'/vendor/autoload.php'; $app=require __DIR__.'/bootstrap/app.php'; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\{DB,Artisan,Mail,Crypt}; use App\Models\{Ajuste,Tienda,User,Plan,NegocioRol};
DB::statement('SET FOREIGN_KEY_CHECKS=0');
$mal=0; $ok=function($c,$t) use(&$mal){ echo ($c?'ok    ':'FALLA '),$t,"\n"; if(!$c) $mal++; };
// 1) Eventos
$e=Tienda::forceCreate(['nombre'=>'Ev','slug'=>'ev-prueba']);
$e->forceFill(['mod_eventos'=>true])->save();
$roles=fn()=>NegocioRol::withoutGlobalScopes()->where('tienda_id',$e->id)->pluck('nombre')->all();
echo implode(', ',$roles()),"\n"; $ok(count($roles())===5,'activar eventos crea 5 roles');
App\Support\RolesNegocio::crearEventosPorDefecto($e); $ok(count($roles())===5,'no se repiten');
// 2) Correo del plan
config(['mail.mailers.cap'=>['transport'=>'array'],'mail.default'=>'cap']);
$sa=User::forceCreate(['name'=>'Admin','email'=>'admin@example.com','password'=>'x','es_superadmin'=>1]);
Plan::query()->delete();
$pr=Plan::forceCreate(['nombre'=>'Prueba 1 mes','precio'=>0,'dias'=>30,'activo'=>1]);
Plan::forceCreate(['nombre'=>'Anual','precio'=>220000,'dias'=>365,'activo'=>1]);
$mk=function($n,$correo,$tipo,$ventas,$dias,$pais='CO') use($pr){
 $t=Tienda::forceCreate(['nombre'=>$n,'slug'=>\Str::slug($n),'email'=>$correo,'telefono'=>'3001112233','tipo_negocio'=>$tipo,'estado'=>'activa','plan_id'=>$pr->id,'plan_vence'=>today()->addDays($dias),'pais'=>$pais]);
 DB::table('tiendas')->where('id',$t->id)->update(['created_at'=>now()->subDays(20)]);
 for($i=0;$i<$ventas;$i++) DB::table('pos_ventas')->insert(['tienda_id'=>$t->id,'numero'=>'V'.$t->id.$i,'user_id'=>1,'caja_id'=>1,'subtotal'=>1,'total'=>1,'estado'=>'pagada','created_at'=>now(),'updated_at'=>now()]);
};
$mk('Lista','lista@example.com','moda',3,10); $mk('Vencida usada','usada@example.com','moda',2,-5);
$mk('Vencida evento','evento@example.com','eventos',0,-5); $mk('Sin ventas','nada@example.com','moda',0,10); $mk('Venezuela','ve@example.com','moda',4,10,'VE');
$cuenta=fn()=>Mail::mailer()->getSymfonyTransport()->messages();
Ajuste::guardar('prosp_smtp_usuario','buzon@example.com'); Ajuste::guardar('prosp_smtp_clave',Crypt::encryptString('x'));
Artisan::call('negocios:listos-plan',['--ver'=>true]); echo Artisan::output(); $ok(count($cuenta())===0,'--ver no envia');
foreach([1,2] as $_){ Artisan::call('negocios:listos-plan'); echo Artisan::output(); }
$a=[]; foreach($cuenta() as $x){$o=$x->getOriginalMessage(); $d=$o->getTo()[0]->getAddress(); $a[]=$d; echo $d,' | ',$o->getSubject(),' | resp ',($o->getReplyTo()[0]??null)?->getAddress(),"\n";}
sort($a); $ok($a===['admin@example.com','lista@example.com','usada@example.com'],'solo a los que usaron, una vez');
exit($mal?1:0);
