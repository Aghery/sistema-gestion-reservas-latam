<?php $r=dirname(__DIR__); $c=require "$r/config.php";
$db=new PDO(preg_replace('/dbname=\w+;/','',$c['dsn']),$c['user'],$c['pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
foreach(['esquema','datos_iniciales'] as $f) foreach(preg_split('/;\s*\n/',file_get_contents("$r/sql/$f.sql")) as $q) if(trim($q)) $db->exec($q);
$db->exec(file_get_contents("$r/sql/procedimientos.sql"));
$db->prepare('UPDATE usuario SET clave=?')->execute([password_hash('Prueba123',PASSWORD_DEFAULT)]);
echo "Datos iniciales restaurados\n";
