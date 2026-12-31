<?php namespace App\Models;
final class Detalle { public function __construct(public readonly int $pasajero,public readonly int $origen,public readonly int $destino,public readonly float $cargo){} }
