<?php namespace App\Services;
final class ReporteHtml extends Reporte { public function generar():string{
 $h='<table><tr><th>Solicitud<th>Versión<th>Pasajeros<th>Total<th>Libres origen<th>Libres destino<th>Fecha</tr>';
 foreach($this->filas as $f) $h.='<tr><td>'.implode('<td>',array_map('htmlspecialchars',array_map('strval',$f))).'</tr>';
 return $h.'</table><p>Operaciones: '.count($this->filas).' | Total: S/ '.$this->total().'</p>'; } }
