<?php
require __DIR__.'/vendor/autoload.php'; $app=require __DIR__.'/bootstrap/app.php'; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{User,Tienda,Egreso}; use App\Support\TiendaActual; use Illuminate\Support\Facades\{Auth,View}; use Illuminate\Http\Request; use Spatie\Permission\Models\Permission;
try {
use_tablas();
foreach (['ver-egresos-todos','registrar-egresos'] as $p) Permission::findOrCreate($p,'web');
app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
$t=Tienda::forceCreate(['nombre'=>'Restaurante Prueba','slug'=>'r-prueba','nit'=>'900123']); $t2=Tienda::forceCreate(['nombre'=>'Otra','slug'=>'otra']);
$d=User::forceCreate(['name'=>'Dueña Prueba','email'=>'d@example.com','password'=>'x','tienda_id'=>$t->id]); $d->givePermissionTo('ver-egresos-todos');
$v=User::forceCreate(['name'=>'Vendedor Prueba','email'=>'v@example.com','password'=>'x','tienda_id'=>$t->id]); $v->givePermissionTo('registrar-egresos');
TiendaActual::set($t2->id); Egreso::create(['user_id'=>$d->id,'fecha'=>'2026-11-10','concepto'=>'AJENO','categoria'=>'nomina','valor'=>999,'de_admin'=>true]);
TiendaActual::set($t->id);
for($i=1;$i<=45;$i++) Egreso::create(['user_id'=>$i%2?$d->id:$v->id,'fecha'=>date('Y-m-d',strtotime("2026-11-01 +$i day")),'concepto'=>($i%3?'Pago turno ':'Mercado ').$i,'categoria'=>$i%3?'nomina':'mercancia','valor'=>100000,'de_admin'=>(bool)($i%2),'nota'=>$i%5?null:'Turno de fin de semana <b>x</b>']);
View::share('errors', new Illuminate\Support\ViewErrorBag);
$ir=function($m,$u,$q) use($app){ Auth::login($u); $r=Request::create('/egresos','GET',$q); $r->setLaravelSession(app('session.store')); $r->setUserResolver(fn()=>$u); $app->instance('request',$r); $x=app(App\Http\Controllers\egresoController::class)->$m($r); return $x instanceof Illuminate\View\View ? $x->render() : $x->getContent(); };
$f=0; $ok=function($n,$b) use(&$f){ echo $b?'ok ':'FALLA ',$n,"\n"; if(!$b)$f++; };
$q=['desde'=>'2026-11-01','hasta'=>'2026-12-20','categoria'=>'','quien'=>''];
$h=$ir('imprimir',$d,$q); $ok('45 filas',substr_count($h,'class="f"')===45); $ok('total',str_contains($h,'4.500.000')); $ok('sin ajenos',!str_contains($h,'AJENO')); $ok('escapa html',!str_contains($h,'<b>x</b>'));
$n=$ir('imprimir',$d,['categoria'=>'nomina']+$q); $ok('nomina 30',substr_count($n,'class="f"')===30 && str_contains($n,'3.000.000') && str_contains($n,'Pagos a empleados'));
$w=$ir('imprimir',$v,$q); $ok('vendedor 22, no ve admin',substr_count($w,'class="f"')===22);
$ok('vacio',str_contains($ir('imprimir',$d,['desde'=>'2020-01-01','hasta'=>'2020-01-02']),'No hay egresos'));
$x=$ir('exportar',$d,$q); file_put_contents('/tmp/x.xlsx',$x); $z=new ZipArchive; $z->open('/tmp/x.xlsx'); $s=$z->getFromName('xl/worksheets/sheet1.xml'); $ok('excel 47 filas y total',substr_count($s,'<row ')===47 && str_contains($s,'<v>4500000</v>'));
$i=$ir('index',$d,['categoria'=>'nomina']+$q); $ok('index botones con filtros',str_contains($i,'egresos/imprimir?desde=2026-11-01') && str_contains($i,'egresos/exportar?') && str_contains($i,'categoria=nomina')); $ok('index 30 por pagina',substr_count($i,'class="eg-item"')===30);
$ok('mia',str_contains(App\Support\MiaGuia::para('como imprimo los egresos de nomina'),'Exportar a Excel'));
foreach(str_split(base64_encode(gzencode($h,9)),3500) as $k=>$c) echo "HTML$k $c\n";
echo $f?"MAL\n":"TODO-OK\n";
} catch(\Throwable $e){ echo get_class($e),': ',substr($e->getMessage(),0,900),' ',$e->getFile(),':',$e->getLine(),"\n"; }

function use_tablas(){ $S='Illuminate\\Support\\Facades\\Schema';
 if(!$S::hasTable('role_has_permissions')) $S::create('role_has_permissions',function($t){$t->unsignedBigInteger('permission_id');$t->unsignedBigInteger('role_id');});
 foreach(['permission','role'] as $x) if(!$S::hasTable("model_has_{$x}s")) $S::create("model_has_{$x}s",function($t) use($x){$t->unsignedBigInteger("{$x}_id");$t->string('model_type');$t->unsignedBigInteger('model_id');});
}
