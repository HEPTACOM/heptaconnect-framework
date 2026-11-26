<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Storage\Normalizer;

use Heptacom\HeptaConnect\Core\Storage\Normalizer\Psr7RequestNormalizer;
use Http\Discovery\Psr17FactoryDiscovery;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Exception\InvalidArgumentException;

/**
 * @covers \Heptacom\HeptaConnect\Core\Storage\Normalizer\Psr7RequestNormalizer
 */
final class Psr7RequestNormalizerTest extends TestCase
{
    public function testRequestIsNormalizedToJson(): void
    {
        $request = Psr17FactoryDiscovery::findRequestFactory()
            ->createRequest('PUT', 'https://heptaconnect.io/upload?file=1')
            ->withProtocolVersion('2.0')
            ->withHeader('Content-Type', 'text/plain')
            ->withBody(Psr17FactoryDiscovery::findStreamFactory()->createStream('Grüße'));
        $normalizer = new Psr7RequestNormalizer();

        static::assertSame('psr7-request', $normalizer->getType());
        static::assertTrue($normalizer->supportsNormalization($request));
        static::assertSame(
            '{"method":"PUT","uri":"https:\/\/heptaconnect.io\/upload?file=1","requestTarget":"\/upload?file=1","protocolVersion":"2.0","headers":{"Host":["heptaconnect.io"],"Content-Type":["text\/plain"]},"body":"Grüße"}',
            $normalizer->normalize($request)
        );
    }

    public function testOnlyRequestsAreSupported(): void
    {
        $normalizer = new Psr7RequestNormalizer();

        static::assertFalse($normalizer->supportsNormalization(new \stdClass()));

        static::expectException(InvalidArgumentException::class);
        static::expectExceptionCode(1647789809);
        static::expectExceptionMessage('Psr7RequestNormalizer can only normalize request objects. Got: stdClass');

        $normalizer->normalize(new \stdClass());
    }
}
