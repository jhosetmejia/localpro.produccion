<?php // temporal: roles y un asesor para probar el registro
require __DIR__.'/vendor/autoload.php'; $app=require __DIR__.'/bootstrap/app.php'; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$S='Illuminate\\Support\\Facades\\Schema';
if(($argv[1]??'')==='ver'){ foreach(App\Models\Tienda::withoutGlobalScopes()->get() as $t) echo "TIENDA $t->nombre | origen=$t->origen | asesor=".($t->asesor_id??'-')." | $t->ciudad\n"; foreach(App\Models\User::all() as $u) echo "USUARIO $u->email clave=".(Illuminate\Support\Facades\Hash::check('clavesegura1',$u->password)?'ok':'no')."\n"; exit; }
if(!$S::hasTable('role_has_permissions')) $S::create('role_has_permissions',function($t){$t->unsignedBigInteger('permission_id');$t->unsignedBigInteger('role_id');});
foreach(['permission','role'] as $x) if(!$S::hasTable("model_has_{$x}s")) $S::create("model_has_{$x}s",function($t) use($x){$t->unsignedBigInteger("{$x}_id");$t->string('model_type');$t->unsignedBigInteger('model_id');});
foreach(['dueno','administrador'] as $r) Spatie\Permission\Models\Role::findOrCreate($r,'web');
$u=App\Models\User::forceCreate(['name'=>'Ana Prueba','email'=>'ana@example.com','password'=>'x']);
$a=App\Models\Asesor::forceCreate(['user_id'=>$u->id,'cargo'=>array_key_first(App\Models\Asesor::CARGOS),'codigo'=>'LCP-00012','activo'=>1,'estado'=>'activo']); echo "asesor $a->id\n";
