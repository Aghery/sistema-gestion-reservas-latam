<?php namespace App\Repositories;
final class PdoRepositorio implements \App\Interfaces\Repositorio {
 public function __construct(private \PDO $db){}
 public function tx(callable $f):mixed{
  $this->db->beginTransaction();
  try{$r=$f();$this->db->commit();return $r;}catch(\Throwable $e){$this->db->rollBack();throw $e;}
 }
 public function filas(string $sql,array $p=[]):array{
  $q=$this->db->prepare($sql);$q->execute($p);
  $r=$q->columnCount()?$q->fetchAll(\PDO::FETCH_ASSOC):[];$q->closeCursor();return $r;
 }
}
