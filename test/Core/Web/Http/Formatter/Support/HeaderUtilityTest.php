<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Web\Http\Formatter\Support;

use Heptacom\HeptaConnect\Core\Web\Http\Formatter\Support\HeaderUtility;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\MessageInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\Formatter\Support\HeaderUtility
 */
final class HeaderUtilityTest extends TestCase
{
    public function testRequestHeadersAreSortedWithHostFirst(): void
    {
        $request = (new Psr17Factory())->createRequest('GET', 'https://example.com/')
            ->withHeader('X-B', 'b')
            ->withHeader('Accept', 'a')
            ->withHeader('X-A', ['a1', 'a2']);

        $sorted = (new HeaderUtility())->sortRequestHeaders($request);

        static::assertSame([
            'Host' => ['example.com'],
            'Accept' => ['a'],
            'X-A' => ['a1', 'a2'],
            'X-B' => ['b'],
        ], $sorted->getHeaders());
    }

    public function testResponseHeadersAreSortedWithHostFirst(): void
    {
        $response = (new Psr17Factory())->createResponse()
            ->withHeader('X-B', 'b')
            ->withHeader('host', 'example.com')
            ->withHeader('Accept', 'a')
            ->withHeader('X-A', ['a1', 'a2']);

        $sorted = (new HeaderUtility())->sortResponseHeaders($response);

        static::assertSame([
            'host' => ['example.com'],
            'Accept' => ['a'],
            'X-A' => ['a1', 'a2'],
            'X-B' => ['b'],
        ], $sorted->getHeaders());
    }

    public function testRequestHeadersAreSortedWhenReplacingAHeaderKeepsItsPosition(): void
    {
        /** @var RequestInterface&MockObject $request */
        $request = $this->createHeaderStoringMessage(RequestInterface::class, [
            'X-B' => ['b'],
            'Host' => ['example.com'],
            'Accept' => ['a'],
        ]);

        static::assertSame(
            ['Host', 'Accept', 'X-B'],
            \array_keys((new HeaderUtility())->sortRequestHeaders($request)->getHeaders())
        );
    }

    public function testResponseHeadersAreSortedWhenReplacingAHeaderKeepsItsPosition(): void
    {
        /** @var ResponseInterface&MockObject $response */
        $response = $this->createHeaderStoringMessage(ResponseInterface::class, [
            'X-B' => ['b'],
            'Host' => ['example.com'],
            'Accept' => ['a'],
        ]);

        static::assertSame(
            ['Host', 'Accept', 'X-B'],
            \array_keys((new HeaderUtility())->sortResponseHeaders($response)->getHeaders())
        );
    }

    /**
     * Creates a message that replaces an existing header in place instead of appending it.
     *
     * @param class-string<MessageInterface> $messageClass
     */
    private function createHeaderStoringMessage(string $messageClass, array $headers): MockObject
    {
        $message = $this->createMock($messageClass);
        $message->method('getHeaders')->willReturnCallback(static function () use (&$headers): array {
            return $headers;
        });
        $message->method('withoutHeader')->willReturnCallback(
            static function (string $name) use (&$headers, $message): MessageInterface {
                unset($headers[$name]);

                return $message;
            }
        );
        $message->method('withHeader')->willReturnCallback(
            static function (string $name, array $values) use (&$headers, $message): MessageInterface {
                $headers[$name] = $values;

                return $message;
            }
        );

        return $message;
    }
}
