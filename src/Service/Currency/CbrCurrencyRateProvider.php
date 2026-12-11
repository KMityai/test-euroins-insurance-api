<?php

namespace App\Service\Currency;

use App\Enum\Currency;
use App\Exception\CurrencyRateUnavailableException;
use SimpleXMLElement;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;

final readonly class CbrCurrencyRateProvider implements CurrencyRateProviderInterface
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private string $cbrUrl,
        private float $timeout,
        private int $rateScale,
    ) {
    }

    public function getRate(Currency $currency): float
    {
        try {
            $response = $this->httpClient->request('GET', $this->cbrUrl, [
                'timeout' => $this->timeout,
            ]);

            if ($response->getStatusCode() !== 200) {
                throw new CurrencyRateUnavailableException('Сервис курсов валют вернул некорректный статус.');
            }

            $content = $response->getContent();
        } catch (CurrencyRateUnavailableException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new CurrencyRateUnavailableException('Не удалось получить курсы валют от ЦБ РФ.', 0, $e);
        }

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($content);
        libxml_clear_errors();

        if (!$xml instanceof SimpleXMLElement) {
            throw new CurrencyRateUnavailableException('Ошибка разбора XML от ЦБ РФ.');
        }

        foreach ($xml->Valute as $valute) {
            if ((string) $valute->CharCode === $currency->value) {
                $nominal = (int) $valute->Nominal;
                $rawValue = str_replace(',', '.', (string) $valute->Value);

                if ($nominal <= 0 || !is_numeric($rawValue)) {
                    throw new CurrencyRateUnavailableException('Некорректные данные курса валюты.');
                }

                return round((float) $rawValue / $nominal, $this->rateScale);
            }
        }

        throw new CurrencyRateUnavailableException(sprintf('Валюта %s не найдена в ответе ЦБ РФ.', $currency->value));
    }
}
