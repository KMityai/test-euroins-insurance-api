<?php

namespace App\DTO;

use App\Enum\Currency;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class CalculationRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Страховая сумма обязательна для заполнения.')]
        #[Assert\Positive(message: 'Страховая сумма должна быть положительным числом.')]
        public int $coverageAmount,

        #[Assert\NotBlank(message: 'Дата начала поездки обязательна.')]
        #[Assert\Date(message: 'Дата начала должна быть в формате YYYY-MM-DD.')]
        public string $startDate,

        #[Assert\NotBlank(message: 'Дата окончания поездки обязательна.')]
        #[Assert\Date(message: 'Дата окончания должна быть в формате YYYY-MM-DD.')]
        #[Assert\Expression(
            expression: 'this.startDate <= this.endDate',
            message: 'Дата начала поездки не может быть позже даты окончания.'
        )]
        public string $endDate,

        #[Assert\NotBlank(message: 'Код валюты обязателен.')]
        #[Assert\Length(exactly: 3, exactMessage: 'Код валюты должен состоять ровно из 3 символов.')]
        #[Assert\Choice(
            callback: [Currency::class, 'values'],
            message: 'Неподдерживаемая валюта. Доступные значения: {{ choices }}.'
        )]
        public string $currency,
    ) {
    }
}
