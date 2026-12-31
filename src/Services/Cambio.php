<?php namespace App\Services;
use App\Interfaces\Repositorio; use App\Models\Version; use RuntimeException as Err;
final class Cambio {
 public function __construct(private Repositorio $repo,private bool $fallar=false){}
 private function q(string $s,array $p=[]):array{return $this->repo->filas($s,$p);}
 private function bloquear(int $id,array $u):array{
  $s=$this->q('SELECT * FROM solicitud WHERE id=? FOR UPDATE',[$id])[0]??throw new Err('No existe',404);
  if($s['sede_id']!=$u['sede_id']) throw new Err('Sede no autorizada',403);
  return $s;
 }
 private function log(int $id,int $v,array $u,string $a):void{$this->q('INSERT INTO historial(solicitud_id,version,usuario_id,accion) VALUES(?,?,?,?)',[$id,$v,$u['id'],$a]);}
 /** Crea (id=0) o corrige, y envía a revisión */
 public function proponer(array $u,int $id,int $reserva,int $destino,int $version):string{
  if($u['rol']!=='operador') throw new Err('Solo el operador',403);
  return $this->repo->tx(function()use($u,$id,$reserva,$destino,$version){
   if($id){
    $s=$this->bloquear($id,$u);
    if($s['autor_id']!=$u['id']) throw new Err('No es el autor',403);
    if($s['version']!=$version||!in_array($s['estado'],['borrador','devuelta'])) throw new Err('Estado o versión en conflicto',409);
    $reserva=$s['reserva_id'];$n=$version+1;
   } else $n=1;
   $pas=$this->q('SELECT p.id,r.vuelo_id FROM pasajero p JOIN reserva r ON r.id=p.reserva_id WHERE r.id=?',[$reserva]);
   if(!$pas) throw new Err('Reserva sin pasajeros',422);
   $o=$this->q('SELECT * FROM vuelo WHERE id=?',[$pas[0]['vuelo_id']])[0];
   $d=$this->q('SELECT * FROM vuelo WHERE id=?',[$destino])[0]??throw new Err('Vuelo no existe',422);
   if($o['id']==$d['id']||$o['ruta']!==$d['ruta']) throw new Err('Debe ser otro vuelo de la misma ruta',422);
   if($id) $this->q("UPDATE solicitud SET estado='revision',version=? WHERE id=?",[$n,$id]);
   else { $this->q("INSERT INTO solicitud(sede_id,reserva_id,autor_id,estado,version) VALUES(?,?,?,'revision',1)",[$u['sede_id'],$reserva,$u['id']]); $id=(int)$this->q('SELECT LAST_INSERT_ID() i')[0]['i']; }
   $v=new Version();
   foreach($pas as $p) $v->agregar($p['id'],$o['id'],$d['id'],(float)$o['tarifa'],(float)$d['tarifa']);
   $this->guardar($id,$n,$destino,$v);$this->log($id,$n,$u,'enviada');
   return "Solicitud $id enviada, versión $n";
  });
 }
 private function guardar(int $id,int $n,int $destino,Version $v,bool $fallo=false):void{
  $this->q('INSERT INTO version_solicitud VALUES(?,?,?)',[$id,$n,$destino]);
  if($fallo) throw new Err('Fallo controlado de prueba',500); // tras la primera escritura
  foreach($v->detalles() as $d) $this->q('INSERT INTO traslado VALUES(?,?,?,?,?,?)',[$id,$n,$d->pasajero,$d->origen,$d->destino,$d->cargo]);
 }
 public function decidir(array $u,int $id,int $version,string $accion,string $motivo,string $clave):string{
  if($u['rol']!=='supervisor') throw new Err('Solo un supervisor',403);
  if($clave===''||strlen($clave)>64||!in_array($accion,['confirmar','devolver'])) throw new Err('Datos no válidos',422);
  $huella=hash('sha256',json_encode([$id,$version,$accion,$motivo]));
  return $this->repo->tx(function()use($u,$id,$version,$accion,$motivo,$clave,$huella){
   $s=$this->bloquear($id,$u);
   if($s['autor_id']==$u['id']) throw new Err('No puede decidir su propia solicitud',403);
   if($k=$this->q('SELECT * FROM idempotencia WHERE usuario_id=? AND clave=? FOR UPDATE',[$u['id'],$clave])){
    if($k[0]['huella']!==$huella) throw new Err('Clave usada con otros datos',409);
    return $k[0]['comprobante'];
   }
   if($s['version']!=$version||$s['estado']!=='revision') throw new Err('Versión antigua o estado no válido',409);
   $destino=$this->q('SELECT destino_id d FROM version_solicitud WHERE solicitud_id=? AND numero=?',[$id,$version])[0]['d'];
   $pas=$this->q('SELECT p.id,r.vuelo_id FROM pasajero p JOIN reserva r ON r.id=p.reserva_id WHERE r.id=? FOR UPDATE',[$s['reserva_id']]);
   $origen=$pas[0]['vuelo_id'];
   $vu=array_column($this->q('SELECT * FROM vuelo WHERE id IN(?,?) ORDER BY id FOR UPDATE',[$origen,$destino]),null,'id');
   $o=$vu[$origen];$d=$vu[$destino];$c=count($pas);$n=$version+1;$ok=$accion==='confirmar';
   if(!$ok&&$motivo==='') throw new Err('Indique el motivo',422);
   if($ok&&($origen==$destino||$o['ruta']!==$d['ruta']||$d['libres']<$c)) throw new Err('Ruta o plazas insuficientes',409);
   $v=new Version();
   foreach($pas as $p) $v->agregar($p['id'],$origen,$destino,(float)$o['tarifa'],(float)$d['tarifa']);
   $this->guardar($id,$n,$destino,$v,$this->fallar);
   if($ok){
    $this->q('UPDATE vuelo SET libres=libres+? WHERE id=?',[$c,$origen]);
    $this->q('UPDATE vuelo SET libres=libres-? WHERE id=?',[$c,$destino]);
    $this->q('UPDATE reserva SET vuelo_id=? WHERE id=?',[$destino,$s['reserva_id']]);
   }
   $estado=$ok?'confirmada':'devuelta';$total=$ok?$v->total():0;
   $this->q('UPDATE solicitud SET estado=?,version=? WHERE id=?',[$estado,$n,$id]);
   // decision referencia la versión revisada
   $this->q('INSERT INTO decision(solicitud_id,version,usuario_id,resultado,motivo,pasajeros,total,libres_origen,libres_destino) VALUES(?,?,?,?,?,?,?,?,?)',
    [$id,$version,$u['id'],$estado,$motivo,$c,$total,$o['libres']+($ok?$c:0),$d['libres']-($ok?$c:0)]);
   $comp="Solicitud $id $estado, versión $n, cargo total S/ ".number_format($total,2);
   $this->q('INSERT INTO idempotencia VALUES(?,?,?,?)',[$u['id'],$clave,$huella,$comp]);
   $this->log($id,$n,$u,$estado);
   return $comp;
  });
 }
}
