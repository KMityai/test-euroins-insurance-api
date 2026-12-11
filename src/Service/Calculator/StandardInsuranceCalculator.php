<?php

namespace App\Service\Calculator;

use App\DTO\CalculationRequest;
use App\DTO\CalculationResponse;
use App\Enum\Currency;
use App\Exception\UnsupportedCoverageException;
use App\Service\Currency\CurrencyRateProviderInterface;
use DateTimeImmutable;

final readonly class StandardInsuranceCalculator implements InsuranceCalculatorInterface
{
    /**
     * @param array<int, float> $dailyRates
     */
    public function __construct(
        private CurrencyRateProviderInterface $rateProvider,
        private array $dailyRates,
        private int $moneyScale,
    ) {
    }

    public function calculate(CalculationRequest $request): CalculationResponse
    {
        if (!isset($this->dailyRates[$request->coverageAmount])) {
            throw new UnsupportedCoverageException(
                sprintf('Недопустимая страховая сумма: %d.', $request->coverageAmount)
            );
        }

        $dailyRate = $this->dailyRates[$request->coverageAmount];

        $startDate = new DateTimeImmutable($request->startDate);
        $endDate = new DateTimeImmutable($request->endDate);
        $daysCount = (int) $startDate->diff($endDate)->days + 1;

        $currency = Currency::from($request->currency);
        $exchangeRate = $this->rateProvider->getRate($currency);

        $totalCostCurrency = round($dailyRate * $daysCount, $this->moneyScale);
        $totalCostRub = round($totalCostCurrency * $exchangeRate, $this->moneyScale);

        return new CalculationResponse(
            totalCostCurrency: $totalCostCurrency,
            totalCostRub: $totalCostRub,
            daysCount: $daysCount,
            dailyRate: $dailyRate,
            exchangeRate: $exchangeRate,
            coverageAmount: $request->coverageAmount,
        );
    }
}
