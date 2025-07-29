<?php

namespace App\Helpers\Services\HttpClient;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class ReferenceRateHttpClient extends AbstractHttpClient
{
    public function __construct(
        HttpClientInterface $httpClient,
        string $api_currency_base_url,
        private ?string $api_key,
        ?string $pricer_login_url = null,
        ?string $pricer_login_username = null,
        ?string $pricer_login_password = null,
        ?string $token = null,
    ) {
        parent::__construct($httpClient, $api_currency_base_url, $pricer_login_url, $pricer_login_username, $pricer_login_password, $token);
    }

    protected function authenticate()
    {
        if (!isset($this->options['query'])) {
            $this->options['query'] = [];
        }

        $this->options['query']['apikey'] = $this->api_key;
    }

    public function getRates($quoteCurrency, $currencies)
    {
        return $this->request('GET', '/latest', [
            'query' => [
                'base_currency' => $quoteCurrency,
                'currencies' => $currencies,
            ],
        ], true, true);
    }

    public function getHistoricalRates($baseCurrency, $quoteCurrency, $date)
    {
        $response = $this->request('GET', '/historical', [
            'query' => [
                'base_currency' => $quoteCurrency,
                'currencies' => $baseCurrency,
                'date' => $date,
            ],
        ], true, true);

        return $response['data'];
    }
}
