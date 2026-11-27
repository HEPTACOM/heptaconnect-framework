<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Web\Http;

use Heptacom\HeptaConnect\Core\Web\Http\HttpClient;
use Http\Discovery\Psr17FactoryDiscovery;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\AbstractLogger;

/**
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\HttpClient
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpClientContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\Exception\HttpException
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\Support\DefaultRequestHeaders
 */
final class HttpClientTest extends TestCase
{
    public function testHeaders(): void
    {
        $client = new class() implements ClientInterface {
            public array $headers = [];

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->headers[] = $request->getHeaders();

                return Psr17FactoryDiscovery::findResponseFactory()->createResponse();
            }
        };

        $uriFactory = Psr17FactoryDiscovery::findUriFactory();
        $requestFactory = Psr17FactoryDiscovery::findRequestFactory();
        $httpClient = new HttpClient($client, $uriFactory);
        $httpClient = $httpClient->withDefaultRequestHeaders(
            $httpClient->getDefaultRequestHeaders()
                ->withHeader('foo', ['bar'])
                ->withAddedHeader('gizmo', ['fiddle'])
                ->withAddedHeader('time', ['now'])
                ->withoutHeader('time')
        );
        $httpClient->sendRequest($requestFactory->createRequest('GET', $uriFactory->createUri('https://dev.null/')));
        $httpClient->sendRequest(
            $requestFactory->createRequest('GET', $uriFactory->createUri('https://dev.null/'))
                ->withHeader('foo', ['ninja'])
                ->withHeader('gizmo', ['ninja'])
        );

        static::assertSame([[
            'Host' => ['dev.null'],
            'foo' => ['bar'],
            'gizmo' => ['fiddle'],
        ], [
            'Host' => ['dev.null'],
            'foo' => ['ninja'],
            'gizmo' => ['ninja'],
        ]], $client->headers);
    }

    public function testRedirect(): void
    {
        $client = new class() implements ClientInterface {
            public string $targetA = 'http://dev.null/';

            public string $targetB = 'http://dev.urandom/';

            public string $targetC = 'http://dev.random/';

            public int $count = 0;

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $target = [
                    $this->targetA => $this->targetB,
                    $this->targetB => $this->targetC,
                    $this->targetC => $this->targetA,
                ][$request->getUri()->__toString()];

                if (++$this->count > 20) {
                    throw new \LogicException('Redirects are followed endlessly');
                }

                return Psr17FactoryDiscovery::findResponseFactory()
                    ->createResponse(307)
                    ->withHeader('Location', $target);
            }
        };

        $uriFactory = Psr17FactoryDiscovery::findUriFactory();
        $requestFactory = Psr17FactoryDiscovery::findRequestFactory();
        $httpClient = new HttpClient($client, $uriFactory);
        $httpClient = $httpClient->withMaxRedirect(10);

        $response = $httpClient->sendRequest($requestFactory->createRequest('GET', $uriFactory->createUri($client->targetA)));

        static::assertSame(11, $client->count);
        static::assertSame($client->targetC, $response->getHeader('Location')[0]);
    }

    public function testThrow(): void
    {
        $client = new class() implements ClientInterface {
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                return Psr17FactoryDiscovery::findResponseFactory()->createResponse(503);
            }
        };

        $uriFactory = Psr17FactoryDiscovery::findUriFactory();
        $requestFactory = Psr17FactoryDiscovery::findRequestFactory();
        $httpClient = new HttpClient($client, $uriFactory);
        $httpClient = $httpClient->withExceptionTriggers(...\range(500, 599));

        self::expectExceptionMessageMatches('/503/');
        $httpClient->sendRequest($requestFactory->createRequest('GET', $uriFactory->createUri('http://dev.null')));
    }

    public function testWaitsForRetryAfterSecondsUpToTheMaxWaitTimeout(): void
    {
        $factory = new Psr17Factory();
        $client = $this->createClient([
            $factory->createResponse(429)->withHeader('Retry-After', '1'),
            $factory->createResponse(200),
        ]);
        $logger = $this->createLogger();
        $httpClient = (new HttpClient($client, $factory))->withMaxRetry(1)->withMaxWaitTimeout(1);
        $httpClient->setLogger($logger);
        $start = \microtime(true);

        $response = $httpClient->sendRequest($factory->createRequest('GET', 'http://dev.null/'));

        static::assertGreaterThanOrEqual(1.0, \microtime(true) - $start);
        static::assertSame(200, $response->getStatusCode());
        static::assertCount(2, $client->requests);
        static::assertSame([
            'notice: HttpClient::sendRequest: Got HTTP code 429. Waiting for Retry-After of 1. URI: http://dev.null/.',
        ], $logger->messages);
    }

    public function testWaitsForRetryAfterDate(): void
    {
        $factory = new Psr17Factory();
        $client = $this->createClient([
            $factory->createResponse(503)->withHeader('Retry-After', \gmdate('D, d M Y H:i:s', \time() + 1) . ' GMT'),
            $factory->createResponse(200),
        ]);
        $logger = $this->createLogger();
        $httpClient = (new HttpClient($client, $factory))->withMaxRetry(1)->withMaxWaitTimeout(1, 503);
        $httpClient->setLogger($logger);

        $response = $httpClient->sendRequest($factory->createRequest('GET', 'http://dev.null/'));

        static::assertSame(200, $response->getStatusCode());
        static::assertCount(1, $logger->messages);
        static::assertStringStartsWith('notice: HttpClient::sendRequest: Got HTTP code 503. Waiting for Retry-After of ', $logger->messages[0]);
    }

    public function testWaitingForRetryAfterIsLimitedByTheMaxRetries(): void
    {
        $factory = new Psr17Factory();
        $client = $this->createClient([
            $factory->createResponse(429)->withHeader('Retry-After', '0'),
            $factory->createResponse(429)->withHeader('Retry-After', '0'),
            $factory->createResponse(429)->withHeader('Retry-After', '0'),
            $factory->createResponse(200),
        ]);
        $httpClient = (new HttpClient($client, $factory))->withMaxRetry(2)->withMaxWaitTimeout(1);

        $response = $httpClient->sendRequest($factory->createRequest('GET', 'http://dev.null/'));

        static::assertSame(429, $response->getStatusCode());
        static::assertCount(3, $client->requests);
    }

    public function testRetryAfterOfAStatusCodeWithoutMaxWaitTimeoutIsIgnored(): void
    {
        $factory = new Psr17Factory();
        $client = $this->createClient([
            $factory->createResponse(200)->withHeader('Retry-After', '0'),
            $factory->createResponse(200),
        ]);
        $httpClient = (new HttpClient($client, $factory))->withMaxRetry(1)->withMaxWaitTimeout(1);

        $httpClient->sendRequest($factory->createRequest('GET', 'http://dev.null/'));

        static::assertCount(1, $client->requests);
    }

    public function testRetryAfterLongerThanTheMaxWaitTimeoutIsRetriedImmediately(): void
    {
        $factory = new Psr17Factory();
        $client = $this->createClient([
            $factory->createResponse(429)->withHeader('Retry-After', '2'),
            $factory->createResponse(200),
        ]);
        $logger = $this->createLogger();
        $httpClient = (new HttpClient($client, $factory))->withMaxRetry(1)->withMaxWaitTimeout(1);
        $httpClient->setLogger($logger);

        $response = $httpClient->sendRequest($factory->createRequest('GET', 'http://dev.null/'));

        static::assertSame(200, $response->getStatusCode());
        static::assertSame([
            'notice: HttpClient::sendRequest: Got HTTP code 429. Retrying immediately. Remaining retries: 0. URI: http://dev.null/',
        ], $logger->messages);
    }

    public function testErrorsAreRetriedImmediatelyUpToTheMaxRetries(): void
    {
        $factory = new Psr17Factory();
        $client = $this->createClient([
            $factory->createResponse(500),
            $factory->createResponse(500),
            $factory->createResponse(500),
            $factory->createResponse(200),
        ]);
        $logger = $this->createLogger();
        $httpClient = (new HttpClient($client, $factory))->withMaxRetry(2);
        $httpClient->setLogger($logger);

        $response = $httpClient->sendRequest($factory->createRequest('GET', 'http://dev.null/'));

        static::assertSame(500, $response->getStatusCode());
        static::assertCount(3, $client->requests);
        static::assertSame([
            'notice: HttpClient::sendRequest: Got HTTP code 500. Retrying immediately. Remaining retries: 1. URI: http://dev.null/',
            'notice: HttpClient::sendRequest: Got HTTP code 500. Retrying immediately. Remaining retries: 0. URI: http://dev.null/',
        ], $logger->messages);
    }

    public function testRetryReturnsTheFirstSuccessfulResponse(): void
    {
        $factory = new Psr17Factory();
        $client = $this->createClient([
            $factory->createResponse(500),
            $factory->createResponse(204),
            $factory->createResponse(200),
        ]);
        $httpClient = (new HttpClient($client, $factory))->withMaxRetry(2);

        $response = $httpClient->sendRequest($factory->createRequest('GET', 'http://dev.null/'));

        static::assertSame(204, $response->getStatusCode());
        static::assertCount(2, $client->requests);
    }

    /**
     * @dataProvider provideErrorStatusCodes
     */
    public function testErrorStatusCodesAreRetried(int $statusCode): void
    {
        $factory = new Psr17Factory();
        $client = $this->createClient([
            $this->createResponseWithStatusCode($statusCode),
            $factory->createResponse(200),
        ]);
        $httpClient = (new HttpClient($client, $factory))->withMaxRetry(1);

        $httpClient->sendRequest($factory->createRequest('GET', 'http://dev.null/'));

        static::assertCount(2, $client->requests);
    }

    /**
     * @return iterable<string, array{0: int}>
     */
    public function provideErrorStatusCodes(): iterable
    {
        yield '400' => [400];
        yield '500' => [500];
        yield '599' => [599];
    }

    /**
     * @dataProvider provideNonErrorStatusCodes
     */
    public function testNonErrorStatusCodesAreNotRetried(int $statusCode): void
    {
        $factory = new Psr17Factory();
        $client = $this->createClient([
            $this->createResponseWithStatusCode($statusCode),
            $factory->createResponse(200),
        ]);
        $httpClient = (new HttpClient($client, $factory))->withMaxRetry(1);

        $httpClient->sendRequest($factory->createRequest('GET', 'http://dev.null/'));

        static::assertCount(1, $client->requests);
    }

    /**
     * @return iterable<string, array{0: int}>
     */
    public function provideNonErrorStatusCodes(): iterable
    {
        yield '200' => [200];
        yield '399' => [399];
        yield '600' => [600];
    }

    public function testRedirectsAreFollowedUpToTheMaxRedirects(): void
    {
        $factory = new Psr17Factory();
        $client = $this->createClient([
            $factory->createResponse(300)->withHeader('Location', 'https://other.example/first'),
            $factory->createResponse(399)->withHeader('Location', '/second'),
            $factory->createResponse(301)->withHeader('Location', '/third'),
        ]);
        $logger = $this->createLogger();
        $httpClient = (new HttpClient($client, $factory))->withMaxRedirect(2);
        $httpClient->setLogger($logger);

        $response = $httpClient->sendRequest($factory->createRequest('GET', 'http://dev.null/start'));

        static::assertSame(301, $response->getStatusCode());
        static::assertSame([
            'http://dev.null/start',
            'https://other.example/first',
            'https://other.example/second',
        ], \array_map(static fn (RequestInterface $request): string => (string) $request->getUri(), $client->requests));
        static::assertSame([
            'notice: HttpClient::sendRequest: Got HTTP code 300. Following redirect. Remaining redirects: 1. From URI: http://dev.null/start To URI: https://other.example/first',
            'notice: HttpClient::sendRequest: Got HTTP code 399. Following redirect. Remaining redirects: 0. From URI: https://other.example/first To URI: https://other.example/second',
        ], $logger->messages);
    }

    /**
     * @dataProvider provideNonRedirectStatusCodes
     */
    public function testLocationIsNotFollowedForNonRedirectStatusCodes(int $statusCode): void
    {
        $factory = new Psr17Factory();
        $client = $this->createClient([
            $factory->createResponse($statusCode)->withHeader('Location', 'http://dev.null/other'),
            $factory->createResponse(200),
        ]);
        $httpClient = (new HttpClient($client, $factory))->withMaxRedirect(1);

        $response = $httpClient->sendRequest($factory->createRequest('GET', 'http://dev.null/'));

        static::assertSame($statusCode, $response->getStatusCode());
        static::assertCount(1, $client->requests);
    }

    /**
     * @return iterable<string, array{0: int}>
     */
    public function provideNonRedirectStatusCodes(): iterable
    {
        yield '200' => [200];
        yield '299' => [299];
        yield '400' => [400];
    }

    /**
     * @param ResponseInterface[] $responses
     */
    private function createClient(array $responses): ClientInterface
    {
        return new class($responses) implements ClientInterface {
            /**
             * @var RequestInterface[]
             */
            public array $requests = [];

            /**
             * @var ResponseInterface[]
             */
            private array $responses;

            /**
             * @param ResponseInterface[] $responses
             */
            public function __construct(array $responses)
            {
                $this->responses = $responses;
            }

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->requests[] = $request;
                $response = \array_shift($this->responses);

                if (!$response instanceof ResponseInterface) {
                    throw new \LogicException('More requests sent than expected');
                }

                return $response;
            }
        };
    }

    private function createLogger(): AbstractLogger
    {
        return new class() extends AbstractLogger {
            /**
             * @var string[]
             */
            public array $messages = [];

            public function log($level, $message, array $context = []): void
            {
                $this->messages[] = $level . ': ' . $message;
            }
        };
    }

    private function createResponseWithStatusCode(int $statusCode): ResponseInterface
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn($statusCode);
        $response->method('getHeader')->willReturn([]);
        $response->method('hasHeader')->willReturn(false);

        return $response;
    }
}
