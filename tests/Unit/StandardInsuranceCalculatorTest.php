<?php

namespace App\Tests\Unit\Service;

use App\DTO\CalculationRequest;
use App\Enum\Currency;
use App\Exception\UnsupportedCoverageException;
use App\Service\Calculator\StandardInsuranceCalculator;
use App\Service\Currency\CurrencyRateProviderInterface;
use PHPUnit\Framework\TestCase;

final class StandardInsuranceCalculatorTest extends TestCase
{
    private StandardInsuranceCalculator $calculator;

    protected function setUp(): void
    {
        $rateProvider = $this->createStub(CurrencyRateProviderInterface::class);
        $rateProvider->method('getRate')->willReturnMap([
            [Currency::EUR, 80.0],
            [Currency::USD, 75.5555],
        ]);

        $this->calculator = new StandardInsuranceCalculator(
            rateProvider: $rateProvider,
            dailyRates: [
                30000 => 0.6,
                50000 => 0.8,
            ],
            moneyScale: 2,
        );
    }

    public function testCalculateMultiDayTrip(): void
    {
        $request = new CalculationRequest(
            coverageAmount: 30000,
            startDate: '2025-10-01',
            endDate: '2025-10-03',
            currency: 'EUR',
        );

        $response = $this->calculator->calculate($request);

        self::assertSame(1.8, $response->totalCostCurrency);
        self::assertSame(144.0, $response->totalCostRub);
        self::assertSame(3, $response->daysCount);
        self::assertSame(0.6, $response->dailyRate);
        self::assertSame(80.0, $response->exchangeRate);
        self::assertSame(30000, $response->coverageAmount);
    }

    public function testCalculateSingleDayTrip(): void
    {
        $request = new CalculationRequest(
            coverageAmount: 50000,
            startDate: '2025-10-01',
            endDate: '2025-10-01',
            currency: 'USD',
        );

        $response = $this->calculator->calculate($request);

        self::assertSame(0.8, $response->totalCostCurrency);
        self::assertSame(60.44, $response->totalCostRub);
        self::assertSame(1, $response->daysCount);
        self::assertSame(0.8, $response->dailyRate);
        self::assertSame(75.5555, $response->exchangeRate);
    }

    public function testThrowsExceptionOnUnsupportedCoverage(): void
    {
        $this->expectException(UnsupportedCoverageException::class);

        $request = new CalculationRequest(
            coverageAmount: 100000,
            startDate: '2025-10-01',
            endDate: '2025-10-02',
            currency: 'EUR',
        );

        $this->calculator->calculate($request);
    }
}
