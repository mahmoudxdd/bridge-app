<?php

namespace App\Helpers\Services\HttpClient;

use Symfony\Contracts\HttpClient\HttpClientInterface;

abstract class AbstractHttpClient
{

    protected $options = [];

    public function __construct(
        private HttpClientInterface $httpClient,
        private string $base_url,
        private ?string $login_url = null,
        private ?string $login_username = null,
        private ?string $login_password = null,
        private ?string $token = null,
    ) {
    }

    protected function setToken()
    {
        $this->token = $this->httpClient->request('POST', $this->base_url.$this->login_url, [
            'json' => [
                'username' => $this->login_username,
                'password' => $this->login_password,
            ],
        ])->toArray()['token'];
    }

    protected function authenticate()
    {
        if (!$this->token) {
            $this->setToken();
        }
        $this->options['auth_bearer'] = $this->token;
    }

    protected function request(
        string $method,
        string $url,
        array $options = [],
        bool $deserialize = true,
        bool $authenticate = true,
    ) {
        if ($authenticate) {
            $this->authenticate();
        }

        if (isset($options['query']) && isset($this->options['query'])) {
            $mergedQuery = array_merge($this->options['query'], $options['query']);
            $options['query'] = $mergedQuery;
            unset($this->options['query']);
        }

        $this->options = array_merge($this->options, $options);
        $response = $this->httpClient->request($method, $this->base_url.$url, $this->options);

        return $deserialize ? $response->toArray() : $response->getContent();
    }

}
