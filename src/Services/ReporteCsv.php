<?php namespace App\Services;
final class ReporteCsv extends Reporte { public function generar():string{
 $s="solicitud,version,pasajeros,total,libres_origen,libres_destino,fecha\n";
 foreach($this->filas as $f) $s.=implode(',',$f)."\n";
 return $s.'TOTAL,'.count($this->filas).' operaciones,,'.$this->total()."\n"; } }
