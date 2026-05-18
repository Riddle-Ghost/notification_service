# Notification Service

Небольшой Laravel-микросервис уведомлений (Тестовое задание). Сервис принимает batch-рассылку через API, сохраняет уведомления в PostgreSQL, кладет отправку в RabbitMQ queue, имитирует внешние email/sms провайдеры и ведет жизненный цикл статусов.

Система использует at-least-once delivery на уровне очереди и обеспечивает exactly-once на уровне бизнес-логики через ключ идемпотентности, PostgreSQL ограничения уникальности, Redis lock, идемпотентные jobs и provider-side idempotency key.

## Стек

- PHP 8.4, Laravel 13
- PostgreSQL
- RabbitMQ (через Laravel Queue driver)
- Redis для idempotency lock и throttle
- Docker Compose
- PHPUnit

## Postman

Коллекция находится в `postman/Notification-Service.postman_collection.json`.

В коллекции есть запросы:

- Create email notification batch
- Create sms notification batch
- Create transactional notification batch
- Create marketing notification batch
- Repeat request with same Idempotency-Key
- Create temporary failure batch
- Create permanent failure batch
- Get subscriber notification history
- Get notification batch

Для обычных create-запросов используется динамический header `Idempotency-Key: {{$guid}}`. Для проверки дедубликации есть отдельные запросы с фиксированным ключом `fixed-deduplication-key`.

## Быстрый запуск

Поднять сервисы одной командой:

```bash
docker-compose up --build
```

При первом старте PHP-контейнер автоматически:

- устанавливает Composer dependencies, если нет `vendor/`;
- создает `src/.env` из `src/.env.example`, если его еще нет;
- генерирует `APP_KEY`, если он не задан;
- выполняет `php artisan migrate --force`.

Проверить API:

```bash
curl -X POST http://localhost:8080/api/notification-batches \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: demo-key-1" \
  -d '{"channel":"email","priority":"transactional","message":"Your access code is 1234","recipient_ids":[1001,1002,1003]}'
```

Приложение доступно на `http://localhost:8080`.

RabbitMQ Management UI доступен на `http://localhost:15672`, логин и пароль: `notification` / `notification`.

Если нужно выполнить подготовку вручную, можно использовать:

```bash
docker-compose exec app composer install
docker-compose exec app php artisan migrate --force
```

## Queue worker

В `docker-compose.yml` уже есть отдельный сервис `queue-worker`.

Он запускается командой:

```bash
php artisan queue:work --queue=notifications.high,notifications.default --tries=3
```

За счет порядка очередей worker сначала обрабатывает `notifications.high`, затем `notifications.default`.

Если нужно запустить worker вручную:

```bash
docker-compose exec app php artisan queue:work --queue=notifications.high,notifications.default --tries=3
```

## Тесты

```bash
docker-compose exec app php artisan test
```

Покрыты feature, integration и unit-сценарии: создание batch, дедубликация, история подписчика, status lifecycle, retry, permanent failure, приоритеты очередей, повторное выполнение job и throttle.

## API

### Create notification batch

```http
POST /api/notification-batches
Idempotency-Key: unique-request-key
Content-Type: application/json
```

```json
{
  "channel": "email",
  "priority": "transactional",
  "message": "Your access code is 1234",
  "recipient_ids": [1001, 1002, 1003]
}
```

Допустимые значения:

- `channel`: `email`, `sms`
- `priority`: `transactional`, `marketing`

Ответ для нового batch: `201 Created`.

Повторный запрос с тем же `Idempotency-Key` вернет уже созданный batch и статус `200 OK`, без создания дублей и повторной постановки jobs.

### Get notification batch

```http
GET /api/notification-batches/{batch}
```

Возвращает batch и счетчики по статусам:

```json
{
  "data": {
    "id": 1,
    "channel": "email",
    "priority": "transactional",
    "queue": "notifications.high",
    "message": "Your access code is 1234",
    "total_count": 3,
    "queued_count": 0,
    "sent_count": 3,
    "delivered_count": 0,
    "dropped_count": 0,
    "created_at": "2026-05-18T10:00:00.000000Z",
    "updated_at": "2026-05-18T10:00:00.000000Z"
  }
}
```

### Get subscriber notification history

```http
GET /api/subscribers/{subscriberId}/notifications
```

Возвращает историю уведомлений для внешнего `recipient_id`.

## Статусы

Поддерживаемый жизненный цикл:

```text
queued -> sent -> delivered
queued -> dropped
sent -> dropped
```

`delivered` и `dropped` - финальные статусы. Jobs проверяют текущий статус перед обработкой, поэтому повторное выполнение job не приводит к повторной отправке.

## Idempotency

Каждый запрос создания batch требует header:

```http
Idempotency-Key: unique-request-key
```

Механизм:

1. PostgreSQL хранит `notification_batches.idempotency_key` с unique index.
2. Redis lock защищает конкурентные запросы с одинаковым ключом.
3. Action повторно проверяет наличие batch внутри lock.
4. Если batch уже существует, API возвращает существующую запись.
5. Jobs отправляются только для реально нового batch.

Защищает от повторного создания batch и повторной постановки jobs при ретраях клиентского запроса.

Для вызова внешнего провайдера `SendNotificationJob` использует idempotency key вида `notification:{channel}:{id}`. Fake providers имитируют provider-side idempotency: повторный вызов с тем же ключом возвращает тот же `provider_message_id`, а не создает новую отправку.

## Приоритезация очередей

Приоритет реализован двумя RabbitMQ очередями:

```text
transactional -> notifications.high
marketing -> notifications.default
```

Worker запускается с очередями в порядке:

```bash
notifications.high,notifications.default
```

Так транзакционные уведомления обрабатываются раньше маркетинговых.

## Retry и ошибки провайдера

`SendNotificationJob` имеет:

```php
public int $tries = 3;
public array $backoff = [10, 30, 60];
```

Fake providers имитируют ошибки через специальные маркеры в `message`:

- `[temporary-failure]` выбрасывает temporary exception, Laravel Queue выполнит retry;
- `[permanent-failure]` переводит notification в `dropped`.

После исчерпания retries метод `failed()` также переводит notification в `dropped`, если оно еще находится в `queued`.

## Delivery confirmation

После успешной отправки `SendNotificationJob` только переводит уведомление в `sent`: это означает, что провайдер принял сообщение к отправке.

Дальше доставку должен подтвердить отдельный внешний сигнал от провайдера: webhook, event или callback. В тестовом проекте этот сигнал имитирует отдельная `ConfirmNotificationDeliveryJob`, которую можно рассматривать как handler такого provider event. Она переводит статус:

```text
sent -> delivered
```

Если уведомление еще не `sent`, уже `delivered` или `dropped`, job ничего не делает.

## Throttle

Redis используется для простого throttle per channel/provider. Настройки находятся в `src/config/notification.php` и пробрасываются через `.env`:

```text
NOTIFICATION_EMAIL_THROTTLE_MAX_ATTEMPTS=100
NOTIFICATION_EMAIL_THROTTLE_DECAY_SECONDS=60
NOTIFICATION_SMS_THROTTLE_MAX_ATTEMPTS=30
NOTIFICATION_SMS_THROTTLE_DECAY_SECONDS=60
```

Если лимит превышен, `SendNotificationJob` вызывает `release()` и откладывает отправку.
