<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Storage\Normalizer;

use Heptacom\HeptaConnect\Core\Storage\Normalizer\Psr7RequestDenormalizer;
use Http\Discovery\Psr17FactoryDiscovery;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Storage\Normalizer\Psr7RequestDenormalizer
 */
final class Psr7RequestDenormalizerTest extends TestCase
{
    public function testRequestIsDenormalizedWithTheGivenFactories(): void
    {
        $requestFactory = $this->createMock(RequestFactoryInterface::class);
        $requestFactory->expects(static::once())
            ->method('createRequest')
            ->with('PUT', 'https://heptaconnect.io/upload')
            ->willReturn(Psr17FactoryDiscovery::findRequestFactory()->createRequest('PUT', 'https://heptaconnect.io/upload'));
        $streamFactory = $this->createMock(StreamFactoryInterface::class);
        $streamFactory->expects(static::once())
            ->method('createStream')
            ->with('Grüße')
            ->willReturn(Psr17FactoryDiscovery::findStreamFactory()->createStream('Grüße'));
        $denormalizer = new Psr7RequestDenormalizer($requestFactory, $streamFactory);

        $request = $denormalizer->denormalize($this->createSerializedRequest(), 'psr7-request');

        static::assertSame('psr7-request', $denormalizer->getType());
        static::assertInstanceOf(RequestInterface::class, $request);
        static::assertSame('PUT', $request->getMethod());
        static::assertSame('https://heptaconnect.io/upload', (string) $request->getUri());
        static::assertSame('/upload?file=1', $request->getRequestTarget());
        static::assertSame('2.0', $request->getProtocolVersion());
        static::assertSame(['text/plain'], $request->getHeader('Content-Type'));
        static::assertSame(['a', 'b'], $request->getHeader('X-List'));
        static::assertSame('Grüße', (string) $request->getBody());
    }

    public function testInvalidJsonFails(): void
    {
        $denormalizer = new Psr7RequestDenormalizer();

        static::assertFalse($denormalizer->supportsDenormalization('{"method":', 'psr7-request'));

        static::expectException(\JsonException::class);

        $denormalizer->denormalize('{"method":', 'psr7-request');
    }

    public function testSupportsSerializedRequestsOfItsType(): void
    {
        $denormalizer = new Psr7RequestDenormalizer();

        static::assertTrue($denormalizer->supportsDenormalization($this->createSerializedRequest(), 'psr7-request'));
        static::assertFalse($denormalizer->supportsDenormalization($this->createSerializedRequest(), 'serializable'));
        static::assertFalse($denormalizer->supportsDenormalization(['method' => 'GET'], 'psr7-request'));
        static::assertFalse($denormalizer->supportsDenormalization('{"method":"GET"}', 'psr7-request'));
    }

    public function testJsonIsDecodedUpToADepthOf512(): void
    {
        $denormalizer = new Psr7RequestDenormalizer();
        $serialized = \json_decode($this->createSerializedRequest(), true);
        // the request object and the innermost empty array add a level each
        $depth512 = \str_repeat('[', 510) . \str_repeat(']', 510);
        $depth513 = \str_repeat('[', 511) . \str_repeat(']', 511);

        static::assertTrue($denormalizer->supportsDenormalization(
            \substr(\json_encode($serialized), 0, -1) . ',"nested":' . $depth512 . '}',
            'psr7-request'
        ));
        static::assertFalse($denormalizer->supportsDenormalization(
            \substr(\json_encode($serialized), 0, -1) . ',"nested":' . $depth513 . '}',
            'psr7-request'
        ));
    }

    private function createSerializedRequest(): string
    {
        return \json_encode([
            'method' => 'PUT',
            'uri' => 'https://heptaconnect.io/upload',
            'requestTarget' => '/upload?file=1',
            'protocolVersion' => '2.0',
            'headers' => [
                'Content-Type' => ['text/plain'],
                'X-List' => ['a', 'b'],
            ],
            'body' => 'Grüße',
        ], \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR);
    }
}
