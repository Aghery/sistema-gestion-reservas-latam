<?php namespace App\Services;
abstract class Reporte { public function __construct(protected array $filas){}
 protected function total():string{return number_format(array_sum(array_column($this->filas,'total')),2,'.','');}
 abstract public function generar():string; }
