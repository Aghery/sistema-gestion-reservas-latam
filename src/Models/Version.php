<?php namespace App\Models;
/** R2: la versión crea y posee sus detalles */
final class Version {
 private array $detalles=[];
 public function agregar(int $pasajero,int $origen,int $destino,float $tOrigen,float $tDestino):void{
  if($pasajero<1||$origen===$destino||$tOrigen<=0||$tDestino<=0) throw new \InvalidArgumentException('Detalle no válido');
  $this->detalles[]=new Detalle($pasajero,$origen,$destino,max($tDestino-$tOrigen,0));
 }
 /** @return Detalle[] */
 public function detalles():array{return $this->detalles;}
 public function total():float{return array_sum(array_map(fn($d)=>$d->cargo,$this->detalles));}
}
