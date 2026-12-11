<?php

namespace App\Service\Currency;

use App\Enum\Currency;

interface CurrencyRateProviderInterface
{
    public function getRate(Currency $currency): float;
}
