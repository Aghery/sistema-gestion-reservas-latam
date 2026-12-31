<?php namespace App\Controllers;
use App\Services\{Cambio,ReporteHtml,ReporteCsv}; use RuntimeException as Err;
final class App {
 public function __construct(private \App\Interfaces\Repositorio $repo,private Cambio $cambio){}
 public function atender():void{
  $msg='';$post=$_SERVER['REQUEST_METHOD']==='POST';
  $p=$_GET['p']??'inicio';$_SESSION['csrf']??=bin2hex(random_bytes(16));
  try{
   if($post){
    if(!hash_equals($_SESSION['csrf'],$_POST['csrf']??'')) throw new Err('Formulario vencido',403);
    $a=$_POST['a']??'';
    if($a==='login'){
     $u=$this->repo->filas('SELECT * FROM usuario WHERE cuenta=?',[$_POST['cuenta']])[0]??null;
     if(!$u||!password_verify($_POST['clave'],$u['clave'])) throw new Err('Credenciales no válidas',401);
     session_regenerate_id(true);unset($u['clave']);$_SESSION['u']=$u;
    } elseif($a==='salir'){unset($_SESSION['u']);}
    else{
     $u=$_SESSION['u']??throw new Err('Inicie sesión',401);
     $msg=$a==='proponer'
      ?$this->cambio->proponer($u,(int)$_POST['id'],(int)($_POST['reserva']??0),(int)$_POST['destino'],(int)$_POST['version'])
      :$this->cambio->decidir($u,(int)$_POST['id'],(int)$_POST['version'],$a,trim($_POST['motivo']),trim($_POST['clave']));
    }
   }
  }catch(Err $e){$c=$e->getCode();http_response_code($c>=400?$c:500);$msg="HTTP $c: ".$e->getMessage();}
  catch(\Throwable $e){error_log((string)$e);http_response_code(500);$msg='HTTP 500: error interno (revise el log)';}
  $u=$_SESSION['u']??null;$d=[];
  if($u){
   $sede=$u['sede_id'];
   $solo=$u['rol']==='operador'?' AND autor_id='.(int)$u['id']:'';
   $d['lista']=$this->repo->filas("SELECT * FROM solicitud WHERE sede_id=?$solo ORDER BY id",[$sede]);
   $id=(int)($_GET['id']??0);
   foreach($d['lista'] as $s) if($s['id']==$id) $d['sol']=$s;
   if(isset($d['sol'])){
    $d['detalle']=$this->repo->filas('SELECT t.version,p.nombre,o.codigo origen,x.codigo destino,t.cargo FROM traslado t JOIN pasajero p ON p.id=t.pasajero_id JOIN vuelo o ON o.id=t.origen_id JOIN vuelo x ON x.id=t.destino_id WHERE solicitud_id=? ORDER BY version,p.id',[$id]);
    $d['decisiones']=$this->repo->filas('SELECT version,resultado,motivo,total,fecha FROM decision WHERE solicitud_id=?',[$id]);
    $d['historial']=$this->repo->filas('SELECT h.version,u.cuenta,h.accion,h.fecha FROM historial h JOIN usuario u ON u.id=h.usuario_id WHERE solicitud_id=? ORDER BY h.id',[$id]);
   }
   $d['vuelos']=$this->repo->filas('SELECT * FROM vuelo');
   $d['reservas']=$this->repo->filas('SELECT * FROM reserva');
   if($p==='auditoria'){
    if($u['rol']!=='auditor'){http_response_code(403);$msg='HTTP 403: solo auditoría';$p='inicio';}
    else{
     $desde=$_GET['desde']??date('Y-m-01');$hasta=$_GET['hasta']??date('Y-m-d');
     $filas=$this->repo->filas('CALL resumen(?,?,?)',[$sede,$desde,$hasta]);
     if(isset($_GET['csv'])){header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename=reporte.csv');echo (new ReporteCsv($filas))->generar();return;}
     $d['reporte']=(new ReporteHtml($filas))->generar();
    }
   }
  }
  require dirname(__DIR__,2).'/vistas/pagina.php';
 }
}
