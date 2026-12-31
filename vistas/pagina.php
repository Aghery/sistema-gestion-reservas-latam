
<?php $e=fn($x)=>htmlspecialchars((string)$x);
$csrf='<input type=hidden name=csrf value="'.$_SESSION['csrf'].'">';
$tabla=function(array $f)use($e){if(!$f){echo '<p>Sin registros</p>';return;} echo '<table><tr><th>'.implode('<th>',array_keys($f[0])).'</tr>';foreach($f as $x)echo '<tr><td>'.implode('<td>',array_map($e,$x)).'</tr>';echo '</table>';};
?><!doctype html><html lang="es"><meta charset="utf-8"><title>Cambio de vuelo</title>
<link rel="stylesheet" href="/css/estilos.css">
<h1>Cambio de vuelo de un grupo</h1>
<?php if($msg) echo '<p class=m>'.$e($msg).'</p>';
if(!$u): ?><form method=post><?=$csrf?><input name=cuenta placeholder=Cuenta required><input type=password name=clave placeholder=Contraseña required><button name=a value=login>Ingresar</button></form>
<?php return; endif; ?>
<form method=post><?=$csrf?><?=$e($u['cuenta'].' ('.$u['rol'].')')?> <a href="?">Solicitudes</a> <?php if($u['rol']==='auditor'):?><a href="?p=auditoria">Auditoría</a><?php endif?><button name=a value=salir>Salir</button></form>
<?php if($p==='auditoria'): ?>
<form><input type=hidden name=p value=auditoria><input type=date name=desde value="<?=$e($desde)?>"><input type=date name=hasta value="<?=$e($hasta)?>"><button>Filtrar</button><button name=csv value=1>Descargar CSV</button></form>
<?=$d['reporte']?>
<?php return; endif;
echo '<h2>Vuelos</h2>';$tabla($d['vuelos']);echo '<h2>Solicitudes</h2><ul>';
foreach($d['lista'] as $s) echo "<li><a href='?id={$s['id']}'>Solicitud {$s['id']}</a>: {$s['estado']}, v{$s['version']}";
echo '</ul>';
$s=$d['sol']??null;
if($s){ echo "<h2>Solicitud {$s['id']}</h2><h3>Versiones y detalle</h3>";$tabla($d['detalle']);echo '<h3>Decisiones</h3>';$tabla($d['decisiones']);echo '<h3>Historial</h3>';$tabla($d['historial']); }
if($u['rol']==='operador'): ?><h3><?=$s?'Corregir y reenviar':'Nueva solicitud'?></h3><form method=post><?=$csrf?>
<input type=hidden name=id value="<?=$s['id']??0?>"><input type=hidden name=version value="<?=$s['version']??0?>">
<?php if(!$s):?><select name=reserva><?php foreach($d['reservas'] as $r) echo "<option value={$r['id']}>{$r['codigo']}";?></select><?php endif?>
Destino <select name=destino><?php foreach($d['vuelos'] as $v) echo "<option value={$v['id']}>{$v['codigo']}";?></select><button name=a value=proponer>Enviar a revisión</button></form>
<?php elseif($u['rol']==='supervisor'): $id=$s['id']??(int)($_GET['id']??101); ?><h3>Revisión</h3><form method=post action="?id=<?=$id?>"><?=$csrf?>
Solicitud <input name=id value="<?=$id?>" size=4> Versión <input name=version value="<?=$e($_POST['version']??$s['version']??1)?>" size=3>
Clave <input name=clave value="<?=$e($_POST['clave']??bin2hex(random_bytes(8)))?>"> Motivo <input name=motivo value="<?=$e($_POST['motivo']??'')?>">
<button name=a value=confirmar>Confirmar</button><button name=a value=devolver>Devolver</button></form><?php endif;
