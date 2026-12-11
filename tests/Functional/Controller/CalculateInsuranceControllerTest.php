<?php

namespace App\Tests\Functional\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class CalculateInsuranceControllerTest extends WebTestCase
{
    private const string SAMPLE_CBR_XML = <<<'XML'
<?xml version="1.0" encoding="windows-1251"?>
<ValCurs Date="11.12.2026" name="Foreign Currency Market">
    <Valute ID="R01235">
        <NumCode>840</NumCode>
        <CharCode>USD</CharCode>
        <Nominal>1</Nominal>
        <Name>Доллар США</Name>
        <Value>82,7717</Value>
    </Valute>
    <Valute ID="R01239">
        <NumCode>978</NumCode>
        <CharCode>EUR</CharCode>
        <Nominal>1</Nominal>
        <Name>Евро</Name>
        <Value>90,0556</Value>
    </Valute>
</ValCurs>
XML;

    public function testSuccessfulCalculation(): void
    {
        $client = static::createClient();
        $mockHttpClient = new MockHttpClient(new MockResponse(self::SAMPLE_CBR_XML));
        static::getContainer()->set(HttpClientInterface::class, $mockHttpClient);

        $client->request(
            method: 'POST',
            uri: '/api/insurance/calculate',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'coverageAmount' => 30000,
                'startDate' => '2025-10-01',
                'endDate' => '2025-10-03',
                'currency' => 'EUR',
            ], JSON_THROW_ON_ERROR),
        );

        self::assertResponseIsSuccessful();
        $data = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(1.8, $data['totalCostCurrency']);
        self::assertSame(162.1, $data['totalCostRub']);
        self::assertSame(3, $data['daysCount']);
        self::assertSame(0.6, $data['dailyRate']);
        self::assertSame(90.0556, $data['exchangeRate']);
        self::assertSame(30000, $data['coverageAmount']);
    }

    public function testReturns422WhenStartDateIsAfterEndDate(): void
    {
        $client = static::createClient();

        $client->request(
            method: 'POST',
            uri: '/api/insurance/calculate',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'coverageAmount' => 30000,
                'startDate' => '2025-10-05',
                'endDate' => '2025-10-03',
                'currency' => 'EUR',
            ], JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(422);
    }

    public function testReturns422WhenCurrencyIsUnsupported(): void
    {
        $client = static::createClient();

        $client->request(
            method: 'POST',
            uri: '/api/insurance/calculate',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'coverageAmount' => 30000,
                'startDate' => '2025-10-01',
                'endDate' => '2025-10-03',
                'currency' => 'GBP',
            ], JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(422);
    }

    public function testReturns422WhenCoverageAmountIsUnsupported(): void
    {
        $client = static::createClient();

        $client->request(
            method: 'POST',
            uri: '/api/insurance/calculate',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'coverageAmount' => 70000,
                'startDate' => '2025-10-01',
                'endDate' => '2025-10-03',
                'currency' => 'EUR',
            ], JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(422);
    }

    public function testReturns502WhenCbrServiceFails(): void
    {
        $client = static::createClient();
        $mockHttpClient = new MockHttpClient(new MockResponse('', ['http_code' => 500]));
        static::getContainer()->set(HttpClientInterface::class, $mockHttpClient);

        $client->request(
            method: 'POST',
            uri: '/api/insurance/calculate',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'coverageAmount' => 30000,
                'startDate' => '2025-10-01',
                'endDate' => '2025-10-03',
                'currency' => 'EUR',
            ], JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(502);
    }

    public function testReturns4xxWhenJsonIsMalformed(): void
    {
        $client = static::createClient();

        $client->request(
            method: 'POST',
            uri: '/api/insurance/calculate',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: '{invalid-json',
        );

        self::assertResponseStatusCodeSame(400);
    }

    public function testReturns4xxWhenPayloadTypesAreInvalid(): void
    {
        $client = static::createClient();

        $client->request(
            method: 'POST',
            uri: '/api/insurance/calculate',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'coverageAmount' => 'not-an-integer',
                'startDate' => '2025-10-01',
                'endDate' => '2025-10-03',
                'currency' => 'EUR',
            ], JSON_THROW_ON_ERROR),
        );

        self::assertTrue($client->getResponse()->isClientError());
    }

}
