# PatiConnect for Laravel

This Laravel client sends one approved WhatsApp utility update per business event. Orders, appointments and their schedules stay in Laravel. PatiConnect checks consent, submits the template, tracks delivery and settles credit.

## Installation

Use a separate workspace, sender and API key in each Laravel system. Install [paticonnect/laravel](https://packagist.org/packages/paticonnect/laravel) from Packagist. Commit your application’s Composer lock file and review updates before deploying. Run this command from the Laravel root with PHP 8.2+, Laravel 11–13 and Composer.

```sh
composer require paticonnect/laravel
```

## Environment variables

Laravel discovers the provider automatically. Add these settings to your Laravel application's server environment or local `.env` file. Replace the sample values and keep the file out of version control.

```dotenv
PATICONNECT_BASE=https://your-host.example/api/v1
PATICONNECT_KEY=replace_with_dedicated_notifications.send_key
PATICONNECT_CHANNEL=replace_with_channel_uuid
PATICONNECT_UNIT_PRICE_UGX=250
PATICONNECT_SANDBOX=true
```

The first four variables are required and have no defaults. The client validates them when Laravel resolves it, even for a delivery status lookup.

| Variable | What to set |
| --- | --- |
| `PATICONNECT_BASE` | Ask your workspace owner for the API host. Use its HTTPS URL ending in `/api/v1`. The client adds `/developer/notifications` and sends your key to this host, so verify the address before use. |
| `PATICONNECT_KEY` | In **Developers → API keys**, create a dedicated workspace key with the `notifications.send` permission. Copy the full secret, including the `pc_` prefix and all 64 lowercase hexadecimal characters. Keep it on the server. |
| `PATICONNECT_CHANNEL` | Ask your workspace owner for the PatiConnect channel UUID of the registered WhatsApp sender in the same workspace as the key. Use the channel ID here. A phone number or Meta phone number ID will fail validation. |
| `PATICONNECT_UNIT_PRICE_UGX` | Enter the exact price per notification from your managed agreement in whole Ugandan shillings. Use digits only, from 1 to 5,000,000. The example `250` is illustrative. |
| `PATICONNECT_SANDBOX` | Optional. Defaults to `true` for sandbox billing. Set to `false` for live billing. Use unquoted `true` or `false` so Laravel reads a boolean. |

**Sandbox billing still allows real WhatsApp delivery.** Use mocked HTTP to test without contacting anyone.

After changing these values, rebuild cached configuration with `php artisan config:cache` if your deployment uses it. Restart any queue workers with `php artisan queue:restart` so they load the new settings.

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
