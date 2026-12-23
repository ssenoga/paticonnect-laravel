<?php

namespace PatiConnect\Laravel;

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Str;
use InvalidArgumentException;
use UnexpectedValueException;

final class PatiConnect
{
    public function __construct(private Factory $http, private array $config)
    {
        $base = $config['base'] ?? '';
        if (!filter_var($base, FILTER_VALIDATE_URL) ||
            !preg_match('~^https://[a-zA-Z0-9.-]+(:[0-9]+)?/api/v1/?$~D', $base) ||
            !preg_match('/^pc_[a-f0-9]{64}$/D', $config['key'] ?? '') ||
            !Str::isUuid($config['channel'] ?? '') ||
            !is_bool($config['sandbox'] ?? null) ||
            !filter_var($config['unit_price'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 5000000],
            ])) {
            throw new InvalidArgumentException('Check the PatiConnect connection and rate settings.');
        }
    }

    /** @param list<string> $parameters */
    public function notify(string $to, string $template, array $parameters, string $idempotencyKey, string $language = 'en'): array
    {
        return $this->receipt($this->request()->post('notifications', [
            'channelId' => $this->config['channel'],
            'to' => $to,
            'template' => $template,
            'language' => $language,
            'parameters' => $parameters,
            'idempotencyKey' => $idempotencyKey,
            'unitPrice' => (int) $this->config['unit_price'],
            'sandbox' => $this->config['sandbox'],
        ]));
    }

    public function status(string $id): array
    {
        if (!Str::isUuid($id)) {
            throw new InvalidArgumentException('Invalid notification ID.');
        }
        return $this->receipt($this->request()->get('notifications/'.$id));
    }

    private function request(): PendingRequest
    {
        return $this->http->baseUrl(rtrim($this->config['base'], '/').'/developer')
            ->acceptJson()->asJson()->withToken($this->config['key'])->withoutRedirecting()->timeout(10);
    }

    private function receipt(Response $response): array
    {
        $response->throw();
        if (!$response->successful() || !Str::isUuid($response->json('id')) || !is_string($response->json('status'))) {
            throw new UnexpectedValueException('Invalid PatiConnect receipt.');
        }
        return $response->json();
    }
}
