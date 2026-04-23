<?php

namespace App\DTO;

class CbrCurrencyData
{
    public function __construct(
        public readonly string $numCode,
        public readonly string $charCode,
        public readonly int $nominal,
        public readonly string $name,
        public readonly float $value,
    ) {}
}
