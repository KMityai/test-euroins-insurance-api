<?php

namespace App\Service\Calculator;

use App\DTO\CalculationRequest;
use App\DTO\CalculationResponse;

interface InsuranceCalculatorInterface
{
    public function calculate(CalculationRequest $request): CalculationResponse;
}
