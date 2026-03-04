# LogGate - API хендлер для сбора логов

Микросервис для сбора, обработки и индексирования логов с использованием Symfony 7 и RabbitMQ. Система обрабатывает логи от множества агентов асинхронно через очередь сообщений.

## Возможности

- **Ingestion API** — прием batch логов в формате JSON с валидацией структуры
- **RabbitMQ Producer** — публикация логов в очередь с поддержкой приоритизации
- **Валидация** — проверка обязательных полей, форматов данных и ограничений
- **Асинхронная обработка** — использование Symfony Messenger для очередей

## Требования

- PHP 8.2+
- Composer 2.x
- Docker и Docker Compose
- RabbitMQ 3.x (опционально, для локальной разработки без Docker)

## Установка и запуск

### С использованием Docker (рекомендуется)

1. Клонируйте репозиторий:
```bash
git clone <repository-url> log-service
cd log-service
```

2. Скопируйте файл окружения:
```bash
cp .env.example .env
```

3. Запустите Docker Compose:
```bash
docker-compose up -d
```

4. Установите зависимости:
```bash
docker-compose exec php composer install
```

5. Проверьте работоспособность:
```bash
curl http://localhost:8080/api/health
```

### Без Docker

1. Установите зависимости:
```bash
composer install
```

2. Скопируйте и настройте .env:
```bash
cp .env.example .env
# Отредактируйте .env под вашу конфигурацию RabbitMQ
```

3. Запустите встроенный сервер PHP:
```bash
php -S localhost:8080 -t public
```

## API Endpoints

### POST /api/logs/ingest

Принимает batch логов в формате JSON.

**Request:**
```bash
curl -X POST http://localhost:8080/api/logs/ingest \
  -H "Content-Type: application/json" \
  -d '{
    "logs": [
      {
        "timestamp": "2026-02-26T10:30:45Z",
        "level": "error",
        "service": "auth-service",
        "message": "User authentication failed",
        "context": {
          "user_id": 123,
          "ip": "192.168.1.1",
          "error_code": "INVALID_TOKEN"
        },
        "trace_id": "abc123def456"
      },
      {
        "timestamp": "2026-02-26T10:30:46Z",
        "level": "info",
        "service": "api-gateway",
        "message": "Request processed",
        "context": {
          "endpoint": "/api/users",
          "method": "GET",
          "response_time_ms": 145
        },
        "trace_id": "abc123def456"
      }
    ]
  }'
```

**Успешный ответ (202 Accepted):**
```json
{
  "status": "accepted",
  "batch_id": "batch_550e8400e29b41d4a716446655440000",
  "logs_count": 2
}
```

**Ошибка валидации (400 Bad Request):**
```json
{
  "status": "error",
  "error": "Validation failed",
  "errors": [
    "logs[0].level is required",
    "logs[0].service is required"
  ]
}
```

### GET /api/health

Health check endpoint.

```bash
curl http://localhost:8080/api/health
```

**Response:**
```json
{
  "status": "healthy",
  "timestamp": "2026-02-26T10:30:45Z"
}
```

## Формат лога

| Поле | Тип | Обязательное | Описание |
|------|-----|--------------|----------|
| `timestamp` | string | Да | ISO 8601 формат (2026-02-26T10:30:45Z) |
| `level` | string | Да | debug, info, notice, warning, error, critical, alert, emergency |
| `service` | string | Да | Имя сервиса (max 255 символов) |
| `message` | string | Да | Текст лога (max 10000 символов) |
| `context` | object | Нет | Дополнительные данные |
| `trace_id` | string | Нет | ID трассировки (a-zA-Z0-9-_) |

## Ограничения

- Максимум **1000 логов** в одном batch-запросе
- Размер сообщения message: до 10000 символов
- Размер имени сервиса: до 255 символов

## RabbitMQ

### Конфигурация очереди

- **Exchange**: `logs` (type: direct)
- **Queue**: `logs.ingest`
- **Routing Key**: `ingest`
- **Durable**: Да (persistent messages)

### Метаданные сообщения

Каждое сообщение в очередь содержит:

```json
{
  "batch_id": "batch_550e8400e29b41d4a716446655440000",
  "timestamp": "2026-02-26T10:30:45Z",
  "level": "error",
  "service": "auth-service",
  "message": "User authentication failed",
  "context": {...},
  "trace_id": "abc123def456",
  "published_at": "2026-02-26T10:30:46Z",
  "retry_count": 0
}
```

### Управляющие команды

Запуск consumer для обработки сообщений:
```bash
docker-compose exec php php bin/console messenger:consume async -vv
```

Просмотр очередей в RabbitMQ Management UI:
- URL: http://localhost:15672
- Логин: guest
- Пароль: guest

## Тестирование

### Запуск всех тестов
```bash
# С Docker
docker-compose exec php composer test

# Без Docker
./vendor/bin/phpunit
```

### Unit тесты
```bash
./vendor/bin/phpunit --testsuite Unit
```

### Integration тесты
```bash
./vendor/bin/phpunit --testsuite Integration
```

### Тестовое покрытие
```bash
./vendor/bin/phpunit --coverage-html coverage
```

## Примеры curl запросов

### Успешный запрос
```bash
curl -X POST http://localhost:8080/api/logs/ingest \
  -H "Content-Type: application/json" \
  -d '{
    "logs": [
      {
        "timestamp": "2026-02-26T10:30:45Z",
        "level": "error",
        "service": "auth-service",
        "message": "User authentication failed"
      }
    ]
  }'
```

### Неверный JSON
```bash
curl -X POST http://localhost:8080/api/logs/ingest \
  -H "Content-Type: application/json" \
  -d '{"logs": [{"timestamp": "invalid}'
```

### Пустой batch
```bash
curl -X POST http://localhost:8080/api/logs/ingest \
  -H "Content-Type: application/json" \
  -d '{"logs": []}'
```

### Отсутствие обязательных полей
```bash
curl -X POST http://localhost:8080/api/logs/ingest \
  -H "Content-Type: application/json" \
  -d '{
    "logs": [
      {
        "timestamp": "2026-02-26T10:30:45Z"
      }
    ]
  }'
```

### Неверный уровень лога
```bash
curl -X POST http://localhost:8080/api/logs/ingest \
  -H "Content-Type: application/json" \
  -d '{
    "logs": [
      {
        "timestamp": "2026-02-26T10:30:45Z",
        "level": "invalid",
        "service": "test",
        "message": "test"
      }
    ]
  }'
```

## Структура проекта

```
log-service/
├── config/
│   ├── packages/
│   │   ├── framework.yaml
│   │   ├── messenger.yaml
│   │   ├── monolog.yaml
│   │   └── validator.yaml
│   ├── routes.yaml
│   ├── bundles.php
│   └── services.yaml
├── docker/
│   └── nginx/
│       └── default.conf
├── src/
│   ├── Controller/
│   │   └── LogIngestionController.php
│   ├── DTO/
│   │   ├── LogEntry.php
│   │   ├── LogIngestRequest.php
│   │   ├── LogIngestResponse.php
│   │   └── ValidationErrorResponse.php
│   ├── Message/
│   │   └── LogMessage.php
│   ├── MessageHandler/
│   │   └── LogMessageHandler.php
│   ├── Service/
│   │   ├── BatchIdGenerator.php
│   │   ├── LogProducer.php
│   │   └── LogValidator.php
│   └── Kernel.php
├── tests/
│   ├── Integration/
│   │   └── Controller/
│   │       └── LogIngestionControllerTest.php
│   └── Unit/
│       └── Service/
│           └── LogValidatorTest.php
├── docker-compose.yml
├── Dockerfile
├── .env.example
├── .gitignore
├── composer.json
├── phpunit.xml
└── README.md
```

## Переменные окружения

| Переменная | Описание | По умолчанию |
|------------|----------|--------------|
| `APP_ENV` | Окружение (dev, test, prod) | dev |
| `APP_SECRET` | Секретный ключ приложения | - |
| `MESSENGER_TRANSPORT_DSN` | DSN для RabbitMQ | amqp://guest:guest@rabbitmq:5672/%2f/messages |
| `RABBITMQ_HOST` | Хост RabbitMQ | rabbitmq |
| `RABBITMQ_PORT` | Порт RabbitMQ | 5672 |
| `RABBITMQ_USER` | Пользователь RabbitMQ | guest |
| `RABBITMQ_PASSWORD` | Пароль RabbitMQ | guest |
| `MAX_LOGS_PER_BATCH` | Макс. логов в batch | 1000 |
| `LOG_QUEUE_NAME` | Имя очереди | logs.ingest |
| `ELASTICSEARCH_HOST` | Хост Elasticsearch | elasticsearch |
| `ELASTICSEARCH_PORT` | Порт Elasticsearch | 9200 |

## Поддерживаемые окружения

- **dev** — разработка (подробное логирование, отладка)
- **test** — тестирование (моки, in-memory транспорт)
- **prod** — продакшн (оптимизация, минимальное логирование)

## Лицензия

MIT License
