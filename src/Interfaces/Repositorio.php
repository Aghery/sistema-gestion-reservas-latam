<?php namespace App\Interfaces;
interface Repositorio {
 public function tx(callable $f):mixed;
 public function filas(string $sql,array $p=[]):array;
}
