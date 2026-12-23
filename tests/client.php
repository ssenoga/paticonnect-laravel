<?php

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use PatiConnect\Laravel\PatiConnect;

require __DIR__.'/../vendor/autoload.php';

function check(bool $condition): void
{
    if (!$condition) {
        throw new RuntimeException('PatiConnect client check failed.');
    }
}

function rejects(string $exception, callable $call): void
{
    try {
        $call();
    } catch (Throwable $e) {
        check($e instanceof $exception);
        return;
    }
    throw new RuntimeException('Expected '.$exception);
}

$config = [
    'base' => 'https://example.test/api/v1/', 'key' => 'pc_'.str_repeat('a', 64),
    'channel' => 'c96bbfe5-bb56-4c30-a703-a60b28e908cd', 'sandbox' => true, 'unit_price' => '250',
];
$id = 'd398b7e9-bfa3-4375-a78c-66d8fd11fc0d';
$http = new Factory();
$requests = [];
$http->preventStrayRequests()->fake(function (Request $request, $options) use (&$requests, $id) {
    check($options['allow_redirects'] === false);
    $requests[] = $request;
    return match (count($requests)) {
        1, 2 => Factory::response(['id' => $id, 'status' => 'QUEUED'], 202),
        3 => Factory::response(['id' => $id, 'status' => 'DELIVERED']),
        4 => Factory::response([], 409),
        5 => Factory::response([], 302),
        default => Factory::response('invalid'),
    };
});
$client = new PatiConnect($http, $config);
$send = fn () => $client->notify('+256700123456', 'order_ready', ['42'], 'order:42:ready');
check($send()['id'] === $id && $send()['id'] === $id);
check($client->status($id)['status'] === 'DELIVERED');
$url = $config['base'].'developer/notifications';
check($requests[0]->method() === 'POST' && $requests[0]->url() === $url);
check($requests[0]->hasHeader('Authorization', 'Bearer '.$config['key']));
check($requests[0]->data() === $requests[1]->data() && $requests[0]->data() === [
    'channelId' => $config['channel'], 'to' => '+256700123456', 'template' => 'order_ready',
    'language' => 'en', 'parameters' => ['42'], 'idempotencyKey' => 'order:42:ready',
    'unitPrice' => 250, 'sandbox' => true,
]);
check($requests[2]->method() === 'GET' && $requests[2]->url() === $url.'/'.$id);
rejects(RequestException::class, $send);
rejects(UnexpectedValueException::class, $send);
rejects(UnexpectedValueException::class, $send);
rejects(InvalidArgumentException::class, fn () => $client->status('../'));
foreach (['base' => 'http://example.test/api/v1', 'sandbox' => 'false', 'unit_price' => '1.5'] as $key => $bad) {
    rejects(InvalidArgumentException::class, fn () => new PatiConnect($http, [$key => $bad] + $config));
}
echo "PatiConnect client checks passed.\n";
