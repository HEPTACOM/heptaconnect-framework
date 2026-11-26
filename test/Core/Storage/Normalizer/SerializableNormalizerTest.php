<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Storage\Normalizer;

use Heptacom\HeptaConnect\Core\Storage\Normalizer\SerializableNormalizer;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Exception\InvalidArgumentException;
use Http\Discovery\Psr17FactoryDiscovery;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Storage\Normalizer\SerializableNormalizer
 */
final class SerializableNormalizerTest extends TestCase
{
    public function testSerializableValuesAreSerialized(): void
    {
        $normalizer = new SerializableNormalizer();
        $value = new \ArrayObject(['a' => 1]);

        static::assertSame('serializable', $normalizer->getType());
        static::assertTrue($normalizer->supportsNormalization($value));
        static::assertSame(\serialize($value), $normalizer->normalize($value));
        static::assertTrue($normalizer->supportsNormalization([1, 'two']));
        static::assertSame('a:2:{i:0;i:1;i:1;s:3:"two";}', $normalizer->normalize([1, 'two']));
    }

    public function testStreamsAreNotSupported(): void
    {
        $normalizer = new SerializableNormalizer();
        $stream = Psr17FactoryDiscovery::findStreamFactory()->createStream('contents');

        static::assertFalse($normalizer->supportsNormalization($stream));

        static::expectException(InvalidArgumentException::class);

        $normalizer->normalize($stream);
    }

    public function testValuesThatCanNotBeSerializedAreNotSupported(): void
    {
        $normalizer = new SerializableNormalizer();
        $closure = static fn (): int => 1;

        static::assertFalse($normalizer->supportsNormalization($closure));

        static::expectException(InvalidArgumentException::class);

        $normalizer->normalize($closure);
    }
}
