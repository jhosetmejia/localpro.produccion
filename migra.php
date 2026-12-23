<?php // temporal: corre las migraciones una por una; la que falle en base vacía se salta
require 'vendor/autoload.php'; $app = require 'bootstrap/app.php'; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=0'); $n=0;
foreach(glob('database/migrations/*.php') as $f){ try{ $m=require $f; if(!is_object($m)){ $s=file_get_contents($f); preg_match('/class (\w+)/',$s,$x); $m=new $x[1]; } $m->up(); $n++; }catch(\Throwable $e){ echo 'SALTA ',basename($f),': ',substr($e->getMessage(),0,170),"\n"; } }
echo "migraciones: $n\n";
