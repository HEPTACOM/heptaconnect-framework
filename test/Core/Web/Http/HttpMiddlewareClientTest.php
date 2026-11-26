<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Web\Http;

use Heptacom\HeptaConnect\Core\Web\Http\HttpMiddlewareClient;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpClientMiddlewareInterface;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\HttpMiddlewareClient
 */
final class HttpMiddlewareClientTest extends TestCase
{
    public function testRequestIsSentWithoutMiddlewares(): void
    {
        $factory = new Psr17Factory();
        $request = $factory->createRequest('GET', 'https://example.com/');
        $response = $factory->createResponse(204);

        $client = $this->createMock(ClientInterface::class);
        $client->expects(static::once())->method('sendRequest')->with($request)->willReturn($response);

        static::assertSame($response, (new HttpMiddlewareClient($client, []))->sendRequest($request));
    }

    public function testMiddlewaresWrapTheClientInTheGivenOrder(): void
    {
        $factory = new Psr17Factory();
        $sentRequest = null;

        $client = $this->createMock(ClientInterface::class);
        $client->expects(static::once())->method('sendRequest')->willReturnCallback(
            static function (RequestInterface $request) use (&$sentRequest, $factory): ResponseInterface {
                $sentRequest = $request;

                return $factory->createResponse(204);
            }
        );

        $middlewareClient = new HttpMiddlewareClient($client, new \ArrayIterator([
            $this->createMiddleware('first'),
            $this->createMiddleware('second'),
        ]));
        $response = $middlewareClient->sendRequest($factory->createRequest('GET', 'https://example.com/'));

        static::assertInstanceOf(RequestInterface::class, $sentRequest);
        static::assertSame(['first', 'second'], $sentRequest->getHeader('X-Middleware'));
        static::assertSame(['second', 'first'], $response->getHeader('X-Middleware'));
    }

    private function createMiddleware(string $name): HttpClientMiddlewareInterface
    {
        return new class($name) implements HttpClientMiddlewareInterface {
            private string $name;

            public function __construct(string $name)
            {
                $this->name = $name;
            }

            public function process(RequestInterface $request, ClientInterface $handler): ResponseInterface
            {
                $response = $handler->sendRequest($request->withAddedHeader('X-Middleware', $this->name));

                return $response->withAddedHeader('X-Middleware', $this->name);
            }
        };
    }
}
