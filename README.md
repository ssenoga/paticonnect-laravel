# PatiConnect for Laravel

This Laravel client sends one approved WhatsApp utility update per business event. Orders, appointments and their schedules stay in Laravel. PatiConnect checks consent, submits the template, tracks delivery and settles credit.

## Installation

Use a separate workspace, sender and API key in each Laravel system. Until a stable release is available, this installs the development branch from GitHub. Commit your application’s Composer lock file and review updates before deploying. Run these commands from the Laravel root with PHP 8.2+, Laravel 11–13 and Composer.

```sh
composer config repositories.paticonnect vcs https://github.com/ssenoga/paticonnect-laravel
composer require 'paticonnect/laravel:dev-main'
```

Laravel discovers the provider. Configure these variables on the server, keep the key secret and refresh cached configuration and queue workers after changes. Replace all example values. The channel is a PatiConnect UUID.

```dotenv
PATICONNECT_BASE=https://your-host.example/api/v1
PATICONNECT_KEY=replace_with_dedicated_notifications.send_key
PATICONNECT_CHANNEL=replace_with_channel_uuid
PATICONNECT_UNIT_PRICE_UGX=250
PATICONNECT_SANDBOX=true
```

The rate is illustrative. Use the exact managed agreement rate. Sandbox controls billing only. A configured sender can deliver real WhatsApp messages. Test with mocked HTTP first.

## Before sending

- Use a workspace with a paid Developer API subscription, an active managed agreement, prepaid credit and a registered sender with webhooks. Give the dedicated key the `notifications.send` permission.
- Record permission for order and appointment updates on the recipient’s current number. Marketing consent alone is insufficient. A STOP blocks delivery.
- Use an approved body-only UTILITY template with up to 12 consecutive numbered text fields. Pass the values as strings in field order.
- Choose a unique key per event within the workspace. Use 1–120 letters, digits or any of `:`, `_`, `.` and `-`. Reusing a key with changed details returns HTTP 409.

## Quick start

In your Laravel app, send an order update using an approved `order_ready` template with one field for the order number. Replace the example phone number with a consenting test recipient and use a unique order ID. **Sandbox mode can send a real message.**

```php
use PatiConnect\Laravel\PatiConnect;

$client = app(PatiConnect::class);
$orderId = 42;

$receipt = $client->notify(
    to: '+12025550123',
    template: 'order_ready',
    parameters: [(string) $orderId],
    idempotencyKey: "order:$orderId:ready",
);

$notificationId = $receipt['id']; // Save this with the order.
$status = $receipt['status'];      // QUEUED means accepted for processing.
```

Later, use the saved ID to check delivery without sending again.

```php
$status = $client->status($notificationId)['status'];
```

## Sending

Inject `PatiConnect\Laravel\PatiConnect` into the queued job's `handle` method as `$client`. Dispatch after the business transaction commits. Use an immutable event snapshot and recheck that the order is ready or that the appointment still exists at the scheduled time. Use the approved template name, language and field order from the client's own account.

```php
// Shop job
$receipt = $client->notify($phone, 'order_ready', [(string) $orderNumber], "order:$orderId:ready");

// Salon reminder job, with a new revision after a reschedule
$receipt = $client->notify($phone, 'appointment_reminder', [$localDate, $localTime],
    "booking:$bookingId:revision:$revision:reminder");
```

Store the returned ID with the event. Poll `$client->status($receipt['id'])` with backoff. On timeouts, rate limits or transient server errors, retry the same event with identical details and key. Review other 4xx responses before retrying. Check UNKNOWN manually to avoid duplicate delivery. Keep customer data out of job logs.

## Testing

Run `composer install` and `php tests/client.php` from the package root. The test uses fake HTTP responses and blocks unexpected requests. No API credentials are needed.

## Security

[Report vulnerabilities privately and review configuration guidance](SECURITY.md).

## License

[MIT](LICENSE)
