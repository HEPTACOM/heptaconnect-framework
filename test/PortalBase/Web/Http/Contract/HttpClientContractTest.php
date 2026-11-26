<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Web\Http\Contract;

use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpClientContract;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Support\DefaultRequestHeaders;
use Http\Discovery\Psr17FactoryDiscovery;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpClientContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\Support\DefaultRequestHeaders
 */
final class HttpClientContractTest extends TestCase
{
    public function testDefaults(): void
    {
        $client = $this->createClient($this->createMock(ClientInterface::class));

        static::assertSame([], $client->getDefaultRequestHeaders()->getHeaders());
        static::assertSame([], $client->getExceptionTriggers());
        static::assertSame(0, $client->getMaxRedirect());
        static::assertSame(0, $client->getMaxRetry());
        static::assertSame([], $client->getMaxWaitTimeout());
    }

    public function testImplementationsSendThroughTheUnderlyingClient(): void
    {
        $request = Psr17FactoryDiscovery::findRequestFactory()->createRequest('GET', 'http://127.0.0.1/');
        $response = Psr17FactoryDiscovery::findResponseFactory()->createResponse(204);
        $underlyingClient = $this->createMock(ClientInterface::class);
        $underlyingClient->expects(static::once())
            ->method('sendRequest')
            ->with($request)
            ->willReturn($response);

        static::assertSame($response, $this->createClient($underlyingClient)->sendRequest($request));
    }

    public function testWithDefaultRequestHeadersReturnsAChangedCopy(): void
    {
        $client = $this->createClient($this->createMock(ClientInterface::class));
        $headers = (new DefaultRequestHeaders())->withHeader('Accept', ['application/json']);

        $changed = $client->withDefaultRequestHeaders($headers);

        static::assertSame($headers, $changed->getDefaultRequestHeaders());
        static::assertSame([], $client->getDefaultRequestHeaders()->getHeaders());
    }

    public function testExceptionTriggers(): void
    {
        $client = $this->createClient($this->createMock(ClientInterface::class));

        $withTriggers = $client->withExceptionTriggers(404, 500, 404);
        $withoutTrigger = $withTriggers->withoutExceptionTriggers(404);

        static::assertSame([], $client->getExceptionTriggers());
        static::assertSame([404, 500], $withTriggers->getExceptionTriggers());
        static::assertSame([500], $withoutTrigger->getExceptionTriggers());
    }

    public function testRedirectsAndRetries(): void
    {
        $client = $this->createClient($this->createMock(ClientInterface::class));

        $withRedirects = $client->withMaxRedirect(3);
        $withRetries = $client->withMaxRetry(2);

        static::assertSame(0, $client->getMaxRedirect());
        static::assertSame(3, $withRedirects->getMaxRedirect());
        static::assertSame(0, $client->getMaxRetry());
        static::assertSame(2, $withRetries->getMaxRetry());
    }

    public function testMaxWaitTimeouts(): void
    {
        $client = $this->createClient($this->createMock(ClientInterface::class));

        $withDefault = $client->withMaxWaitTimeout();
        $withTimeouts = $withDefault->withMaxWaitTimeout(5, 503);
        $withoutTimeout = $withTimeouts->withoutMaxWaitTimeout(429);

        static::assertSame([], $client->getMaxWaitTimeout());
        static::assertSame([429 => 10], $withDefault->getMaxWaitTimeout());
        static::assertSame([429 => 10, 503 => 5], $withTimeouts->getMaxWaitTimeout());
        static::assertSame([503 => 5], $withoutTimeout->getMaxWaitTimeout());
    }

    private function createClient(ClientInterface $client): HttpClientContract
    {
        return new class($client) extends HttpClientContract {
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                return $this->getClient()->sendRequest($request);
            }
        };
    }
}
