<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Web\Http;

use Heptacom\HeptaConnect\Core\Web\Http\HttpHandleContext;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpKernelInterface;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Portal\AbstractPortalNodeContext
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\HttpHandleContext
 */
final class HttpHandleContextTest extends TestCase
{
    private Psr17Factory $factory;

    private ?ServerRequestInterface $forwardedRequest = null;

    private ResponseInterface $response;

    protected function setUp(): void
    {
        parent::setUp();

        $this->factory = new Psr17Factory();
        $this->forwardedRequest = null;
        $this->response = $this->factory->createResponse(202);
    }

    public function testRequestToAStringUriIsForwardedToTheKernel(): void
    {
        $response = $this->createContext()->forward('https://example.com/target?a=b');
        $request = $this->getForwardedRequest();

        static::assertSame($this->response, $response);
        static::assertSame('GET', $request->getMethod());
        static::assertSame('https://example.com/target?a=b', (string) $request->getUri());
        static::assertSame('', (string) $request->getBody());
        static::assertFalse($request->hasHeader('Content-Type'));
    }

    public function testRequestToAUriObjectIsForwardedWithMethodAndHeaders(): void
    {
        $uri = $this->factory->createUri('https://example.com/target');

        $this->createContext()->forward($uri, 'PUT', null, [
            'X-Single' => 'value',
            'X-Multiple' => ['a', 'b'],
        ]);
        $request = $this->getForwardedRequest();

        static::assertSame('PUT', $request->getMethod());
        static::assertSame($uri, $request->getUri());
        static::assertSame(['value'], $request->getHeader('X-Single'));
        static::assertSame(['a', 'b'], $request->getHeader('X-Multiple'));
    }

    public function testArrayBodyIsForwardedAsJson(): void
    {
        $this->createContext()->forward('https://example.com/target', 'POST', [
            'url' => 'https://example.com/a/b',
            'amount' => 1.0,
        ]);
        $request = $this->getForwardedRequest();

        static::assertSame('{"url":"https://example.com/a/b","amount":1.0}', (string) $request->getBody());
        static::assertSame(['application/json'], $request->getHeader('Content-Type'));
    }

    public function testHeadersOverrideTheJsonContentType(): void
    {
        $this->createContext()->forward('https://example.com/target', 'POST', ['a' => 'b'], [
            'Content-Type' => 'application/vnd.api+json',
        ]);

        static::assertSame(['application/vnd.api+json'], $this->getForwardedRequest()->getHeader('Content-Type'));
    }

    public function testArrayBodyThatCanNotBeEncodedFails(): void
    {
        $this->expectException(\JsonException::class);

        $this->createContext()->forward('https://example.com/target', 'POST', ['invalid' => \NAN]);
    }

    public function testStringBodyIsForwardedAsIs(): void
    {
        $this->createContext()->forward('https://example.com/target', 'POST', 'a=b');
        $request = $this->getForwardedRequest();

        static::assertSame('a=b', (string) $request->getBody());
        static::assertFalse($request->hasHeader('Content-Type'));
    }

    public function testStreamBodyIsForwardedAsIs(): void
    {
        $body = $this->factory->createStream('stream content');

        $this->createContext()->forward('https://example.com/target', 'POST', $body);

        static::assertSame($body, $this->getForwardedRequest()->getBody());
    }

    public function testUriOfAnInvalidScalarTypeIsRejected(): void
    {
        $this->expectException(\TypeError::class);
        $this->expectExceptionMessage('Argument #1 ($uri) must be of type \Psr\Http\Message\UriInterface|string, integer given');

        $this->createContext()->forward(5);
    }

    public function testUriOfAnInvalidClassIsRejected(): void
    {
        $this->expectException(\TypeError::class);
        $this->expectExceptionMessage('Argument #1 ($uri) must be of type \Psr\Http\Message\UriInterface|string, stdClass given');

        $this->createContext()->forward(new \stdClass());
    }

    public function testBodyOfAnInvalidTypeIsRejected(): void
    {
        $this->expectException(\TypeError::class);
        $this->expectExceptionMessage('Argument #3 ($body) must be of type \Psr\Http\Message\StreamInterface|array|string|null, integer given');

        $this->createContext()->forward('https://example.com/target', 'POST', 5);
    }

    public function testBodyOfAnInvalidClassIsRejected(): void
    {
        $this->expectException(\TypeError::class);
        $this->expectExceptionMessage('Argument #3 ($body) must be of type \Psr\Http\Message\StreamInterface|array|string|null, stdClass given');

        $this->createContext()->forward('https://example.com/target', 'POST', new \stdClass());
    }

    private function createContext(): HttpHandleContext
    {
        $kernel = $this->createMock(HttpKernelInterface::class);
        $kernel->method('handle')->willReturnCallback(function (ServerRequestInterface $request): ResponseInterface {
            $this->forwardedRequest = $request;

            return $this->response;
        });

        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->willReturnMap([
            [ServerRequestFactoryInterface::class, $this->factory],
            [StreamFactoryInterface::class, $this->factory],
            [HttpKernelInterface::class, $kernel],
        ]);

        return new HttpHandleContext($container, []);
    }

    private function getForwardedRequest(): ServerRequestInterface
    {
        $request = $this->forwardedRequest;

        static::assertInstanceOf(ServerRequestInterface::class, $request);

        return $request;
    }
}
