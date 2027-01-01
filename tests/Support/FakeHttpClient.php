<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Symfony\Contracts\HttpClient\ResponseStreamInterface;

/**
 * Deterministic in-memory HttpClient for functional tests (zero external network calls).
 */
final class FakeHttpClient implements HttpClientInterface
{
    private static string $responseBody = '["synced-disposable.example","another-burner.test"]';
    private static int $statusCode = 200;

    public function setNextResponse(string $body, int $statusCode = 200): void
    {
        self::$responseBody = $body;
        self::$statusCode = $statusCode;
    }

    public function reset(): void
    {
        self::$responseBody = '["synced-disposable.example","another-burner.test"]';
        self::$statusCode = 200;
    }

    /**
     * @param array<string, mixed> $options
     */
    public function request(string $method, string $url, array $options = []): ResponseInterface
    {
        $mock = new MockHttpClient(new MockResponse(self::$responseBody, ['http_code' => self::$statusCode]));

        return $mock->request($method, $url, $options);
    }

    public function stream(ResponseInterface|iterable $responses, ?float $timeout = null): ResponseStreamInterface
    {
        return (new MockHttpClient())->stream($responses, $timeout);
    }

    /**
     * @param array<string, mixed> $options
     */
    public function withOptions(array $options): static
    {
        return $this;
    }
}
