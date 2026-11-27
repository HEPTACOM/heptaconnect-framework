<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Storage\Normalizer;

use Heptacom\HeptaConnect\Core\Storage\Normalizer\SerializableCompressDenormalizer;
use Heptacom\HeptaConnect\Core\Storage\Normalizer\SerializableDenormalizer;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Storage\Normalizer\SerializableCompressDenormalizer
 * @covers \Heptacom\HeptaConnect\Core\Storage\Normalizer\SerializableDenormalizer
 */
final class SerializableCompressDenormalizerTest extends TestCase
{
    public function testCompressedDataIsDenormalizedByTheDecoratedDenormalizer(): void
    {
        $denormalizer = new SerializableCompressDenormalizer(new SerializableDenormalizer());
        $value = ['contents' => \str_repeat('a', 100)];
        $data = \gzcompress(\serialize($value));

        static::assertSame('serializable+gzpress', $denormalizer->getType());
        static::assertTrue($denormalizer->supportsDenormalization($data, 'serializable+gzpress'));
        static::assertSame($value, $denormalizer->denormalize($data, 'serializable+gzpress'));
    }

    public function testOtherTypesAreNotSupported(): void
    {
        $denormalizer = new SerializableCompressDenormalizer(new SerializableDenormalizer());
        $data = \gzcompress(\serialize(['contents']));

        static::assertFalse($denormalizer->supportsDenormalization($data, 'serializable'));
    }
}
