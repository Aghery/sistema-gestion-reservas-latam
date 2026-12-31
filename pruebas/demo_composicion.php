<?php foreach(['Detalle','Version'] as $c) require __DIR__."/../src/Models/$c.php";
$v=new App\Models\Version(); $v->agregar(1,1,2,180,215); $v->agregar(2,1,2,180,215);
echo "Total: ".$v->total()."\n";
try{$v->agregar(0,1,2,180,215);}catch(InvalidArgumentException $e){echo get_class($e).", detalles: ".count($v->detalles())."\n";}
