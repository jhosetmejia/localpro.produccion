<?php
require __DIR__.'/vendor/autoload.php'; $app=require __DIR__.'/bootstrap/app.php'; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\{DB,Schema,Artisan,Mail,Storage}; use App\Models\{RedCuenta,RedPublicacion,Ajuste};
if(!Schema::hasTable('ajustes')||!Schema::hasTable('asesores')){ echo "sin tablas\n"; }
foreach([['Ana Prueba','ana@example.com',1,'activo'],['Luis Prueba','luis@example.com',0,'capacitacion']] as $i=>$x){
 $u=App\Models\User::forceCreate(['name'=>$x[0],'email'=>$x[1],'password'=>'x']);
 App\Models\Asesor::forceCreate(['user_id'=>$u->id,'cargo'=>array_key_first(App\Models\Asesor::CARGOS),'codigo'=>'PRUEBA'.$i,'activo'=>$x[2],'estado'=>$x[3]]);
}
foreach([1,2] as $_){ Artisan::call('asesores:primer-negocio'); echo Artisan::output(); }
$m=Mail::getSymfonyTransport()->messages(); echo count($m)," correos\n";
foreach($m as $x){$o=$x->getOriginalMessage(); echo $o->getTo()[0]->getAddress(),' | ',$o->getSubject(),"\n"; file_put_contents('/tmp/mail.html','<meta charset=utf8><body style="padding:20px">'.$o->getHtmlBody());}
echo str_contains(App\Http\Controllers\AsistenteController::baseConocimiento(),'SÍGUENOS EN FACEBOOK')?"mia ok\n":"mia falla\n";

echo strip_tags(str_replace('</p>',"\n",file_get_contents('/tmp/mail.html'))),"\n";
if(count($m)!==1) exit(1);
// Corrección de una publicación ya programada: texto e imagen
Storage::fake('public');
$t=App\Models\Tienda::forceCreate(['nombre'=>'T','slug'=>'t-prueba']);
$c=RedCuenta::withoutGlobalScopes()->forceCreate(['tienda_id'=>$t->id,'page_id'=>'318716124660602','estado'=>'activa','page_nombre'=>'x','page_token'=>'x']);
Storage::disk('public')->put('redes/'.$t->id.'/lp-vacante-comision.jpg','vieja');
$r=RedPublicacion::withoutGlobalScopes()->forceCreate(['tienda_id'=>$t->id,'cuenta_id'=>$c->id,'texto'=>'viejo','imagen'=>'redes/'.$t->id.'/lp-vacante-comision.jpg','estado'=>'programada','programada_para'=>now()->addDay()]);
Ajuste::guardar('redes_lp:2026-12-vacante-comision',(string)$r->id);
Artisan::call('redes:cargar-localpro'); echo Artisan::output();
$ok=md5(Storage::disk('public')->get($r->imagen))===md5_file(resource_path('publicaciones/localpro/vacante-comision.jpg'));
echo $ok?"imagen ok\n":"imagen FALLA\n"; $n=RedPublicacion::withoutGlobalScopes()->find($r->id); echo $n->texto,"\n"; exit($ok&&$n->texto!=='viejo'?0:1);
