<?php $r=dirname(__DIR__);
if(is_file("$r/vendor/autoload.php")) require "$r/vendor/autoload.php";
else spl_autoload_register(fn($c)=>require $r.'/src/'.str_replace('\\','/',substr($c,4)).'.php');
date_default_timezone_set('America/Lima');session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict']);
$c=require "$r/config.php";
$repo=new App\Repositories\PdoRepositorio(App\Database\Db::abrir($c));
(new App\Controllers\App($repo,new App\Services\Cambio($repo,$c['local']&&$c['fallo_pruebas'])))->atender();
