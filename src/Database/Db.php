<?php namespace App\Database;
final class Db { public static function abrir(array $c):\PDO{ return new \PDO($c['dsn'],$c['user'],$c['pass'],[\PDO::ATTR_ERRMODE=>\PDO::ERRMODE_EXCEPTION,\PDO::ATTR_EMULATE_PREPARES=>false]); } }
