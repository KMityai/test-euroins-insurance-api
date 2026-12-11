# Калькулятор стоимости страховки ВЗР

REST API сервис для расчета стоимости страховки выезжающих за рубеж (ВЗР) с получением актуального курса валют ЦБ РФ.

## Стек технологий

- **PHP 8.4** (строгая типизация, Backed Enum, `readonly` классы)
- **Symfony 8.2** (`HttpClient`, `Validator`, `Serializer`, `#[MapRequestPayload]`, `#[AsEventListener]`)
- **PHPUnit 12** (Unit и Functional тесты)
- **PHPStan** (статический анализ кода, уровень 8)
- **Docker** и **Docker Compose**

## Настройка и запуск проекта

1. Перед запуском скопируйте шаблон переменных окружения `.env.dist` в `.env.local` и укажите актуальный адрес сервиса получения курсов валют в параметре `CBR_URL`:

```bash
cp .env.dist .env.local
```

2. Поднимите контейнер и установите зависимости Composer:

```bash
make up
```

*(Команда `make up` также автоматически создаст `.env.local` из `.env.dist`, если вы пропустили первый шаг).*

После запуска API будет доступно на локальном порту `8000` по маршруту `POST /api/insurance/calculate`.

## Проверка качества кода и тесты

- Запуск статического анализатора PHPStan:

```bash
make lint
```

- Запуск Unit и Functional тестов:

```bash
make test
```

## Архитектурные решения и расширяемость

- **Конфигурация и тарифы:** источник курсов валют задается через переменную окружения `CBR_URL`, а допустимые страховые суммы, коэффициенты дня, сетевой таймаут и точность округления вынесены в параметры `config/services.yaml`.
- **Валюты:** список доступных валют описан в `App\Enum\Currency`. Парсер XML учитывает номинал (`Nominal`), что позволяет добавлять любые новые валюты без изменения логики расчета.
- **Формула расчета:** логика инкапсулирована за интерфейсом `App\Service\Calculator\InsuranceCalculatorInterface`, что позволяет добавлять новые коэффициенты через декораторы (`#[AsDecorator]`).
- **Обработка ошибок:** `App\EventListener\ApiExceptionListener` перехватывает ошибки валидации и десериализации (`400`/`422`), а также недоступность внешнего сервиса курсов валют (`502`), возвращая единый JSON-формат.

## Примеры запросов (cURL)

### 1. Успешный расчет (поездка на 3 дня, EUR)

```bash
curl -i -X POST http://localhost:8000/api/insurance/calculate \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "coverageAmount": 30000,
    "startDate": "2025-10-01",
    "endDate": "2025-10-03",
    "currency": "EUR"
  }'
```

**Ответ (`200 OK`):**

```json
{
    "totalCostCurrency": 1.8,
    "totalCostRub": 162.1,
    "daysCount": 3,
    "dailyRate": 0.6,
    "exchangeRate": 90.0556,
    "coverageAmount": 30000
}
```

### 2. Поездка на 1 день (одинаковые даты, сумма 50 000, USD)

```bash
curl -i -X POST http://localhost:8000/api/insurance/calculate \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "coverageAmount": 50000,
    "startDate": "2025-10-01",
    "endDate": "2025-10-01",
    "currency": "USD"
  }'
```

### 3. Ошибка валидации: дата начала позже даты окончания (`422 Unprocessable Entity`)

```bash
curl -i -X POST http://localhost:8000/api/insurance/calculate \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "coverageAmount": 30000,
    "startDate": "2025-10-05",
    "endDate": "2025-10-03",
    "currency": "EUR"
  }'
```

**Ответ (`422 Unprocessable Entity`):**

```json
{
    "error": "Ошибка валидации входных данных.",
    "details": {
        "endDate": "Дата начала поездки не может быть позже даты окончания."
    }
}
```

### 4. Ошибка валидации: недопустимая страховая сумма (`422 Unprocessable Entity`)

```bash
curl -i -X POST http://localhost:8000/api/insurance/calculate \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "coverageAmount": 100000,
    "startDate": "2025-10-01",
    "endDate": "2025-10-03",
    "currency": "EUR"
  }'
```

### 5. Некорректный синтаксис JSON (`400 Bad Request`)

```bash
curl -i -X POST http://localhost:8000/api/insurance/calculate \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{broken-json'
```
