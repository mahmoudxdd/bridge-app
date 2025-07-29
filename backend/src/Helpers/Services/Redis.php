<?php

namespace App\Helpers\Services;

use App\Models\DTOs\PricePushDTO;
use Predis\Client;

class Redis
{
    private Client $client;
    private $queue = [];

    public function __construct(
        private string $redis_url,
        private string $price_update_channel = 'price_updates_batch',
    ) {
        $this->client = new Client($this->redis_url);
    }

    public function commitQueue()
    {
        foreach ($this->queue as $transaction) {
            switch ($transaction['action']) {
                case 'set':
                    $this->client->set($transaction['key'], $transaction['value']);
                    break;
                case 'hset':
                    $this->client->hset($transaction['key'], $transaction['field'], $transaction['value']);
                    break;
                case 'del':
                    $this->client->del($transaction['key']);
                    break;
                case 'rpush':
                    $this->client->rpush($transaction['key'], $transaction['value']);
                    break;
            }
        }
    }

    public function queueUp(
        string $action,
        string $key,
        mixed $value = null,
        ?string $field = null,
    ) {
        $this->queue[] = ['key' => $key, 'action' => $action, 'field' => $field, 'value' => $value];
    }

    public function get(string $key)
    {
        return $this->client->get($key);
    }

    public function match(string $pattern): array
    {
        $cursor = 0;
        $keys = [];
        do {
            [$cursor,$batchKeys] = $this->client->scan($cursor, ['MATCH' => $pattern]);
            $keys = array_merge($keys, $batchKeys);
        } while (0 != $cursor);

        return !empty($keys) ? $this->client->mget($keys) : [];
    }

    public function mget(array $keys): array
    {
        $values = $this->client->mget($keys);
        if (count(array_filter($values, fn($v) => $v !== null)) === 0) {
            return [];
        }
        return $values;
    }

    public function clearQueue(): void
    {
        $this->queue = [];
    }

    public function set($key, $value)
    {
        $this->queueUp('set', $key, $value);
    }

    public function setPrice(PricePushDTO $priceDTO, int $ttlSeconds = 3600): void
    {
        $key = $this->getRedisKey($priceDTO->quoteCurrency);
        $field = $priceDTO->baseCurrency;

        $value = json_encode([
            'price' => $priceDTO->price,
            'lastReadDate' => $priceDTO->lastReadDate->format('Y-m-d H:i:s'),
            'hashId' => $priceDTO->hashId,
        ]);

        $this->client->hSet($key, $field, $value);
        $this->client->expire($key, $ttlSeconds);
    }

    public function getPrices(string $quoteCurrency): array
    {
        $key = $this->getRedisKey($quoteCurrency);
        $all = $this->client->hGetAll($key);
        $result = [];
        foreach ($all as $baseCurrency => $json) {
            $result[$baseCurrency] = json_decode($json, true);
        }

        return $result;
    }

    public function getPrice(string $quoteCurrency, string $baseCurrency)
    {
        $key = $this->getRedisKey($quoteCurrency);
        $json = $this->client->hGet($key, $baseCurrency);
        if (null === $json) {
            return null;
        }

        return json_decode($json, true);
    }

    public function clearPrices(string $quoteCurrency): void
    {
        $key = $this->getRedisKey($quoteCurrency);
        $this->client->del($key);
    }

    public function publishPricesUpdate(array $priceDTO)
    {
        $this->client->publish($this->price_update_channel, json_encode($priceDTO));
    }

    private function getRedisKey(string $quoteCurrency): string
    {
        return 'prices:'.strtoupper($quoteCurrency);
    }
}
