<?php

namespace App\DTO;

final readonly class CalculationResponse
{
    public function __construct(
        public float $totalCostCurrency,
        public float $totalCostRub,
        public int $daysCount,
        public float $dailyRate,
        public float $exchangeRate,
        public int $coverageAmount,
    ) {
    }
}
