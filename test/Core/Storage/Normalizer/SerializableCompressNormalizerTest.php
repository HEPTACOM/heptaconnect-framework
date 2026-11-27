<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Storage\Normalizer;

use Heptacom\HeptaConnect\Core\Storage\Exception\GzipCompressException;
use Heptacom\HeptaConnect\Core\Storage\Normalizer\SerializableCompressNormalizer;
use Heptacom\HeptaConnect\Core\Storage\Normalizer\SerializableNormalizer;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\NormalizerInterface;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Storage\Exception\GzipCompressException
 * @covers \Heptacom\HeptaConnect\Core\Storage\Normalizer\SerializableCompressNormalizer
 * @covers \Heptacom\HeptaConnect\Core\Storage\Normalizer\SerializableNormalizer
 */
final class SerializableCompressNormalizerTest extends TestCase
{
    public function testNormalizationOfTheDecoratedNormalizerIsCompressed(): void
    {
        $normalizer = new SerializableCompressNormalizer(new SerializableNormalizer());
        $value = ['contents' => \str_repeat('a', 100)];

        static::assertSame('serializable+gzpress', $normalizer->getType());
        static::assertTrue($normalizer->supportsNormalization($value));
        static::assertSame(\serialize($value), \gzuncompress($normalizer->normalize($value)));
    }

    public function testSupportIsDecidedByTheDecoratedNormalizer(): void
    {
        $decorated = $this->createMock(NormalizerInterface::class);
        $decorated->method('supportsNormalization')
            ->willReturnCallback(static fn ($data, $format = null): bool => $data === 'supported' && $format === 'json');
        $normalizer = new SerializableCompressNormalizer($decorated);

        static::assertTrue($normalizer->supportsNormalization('supported', 'json'));
        static::assertFalse($normalizer->supportsNormalization('supported'));
        static::assertFalse($normalizer->supportsNormalization('unsupported', 'json'));
    }

    public function testNormalizationOfTheDecoratedNormalizerMustBeAString(): void
    {
        $decorated = $this->createMock(NormalizerInterface::class);
        $decorated->method('normalize')->willReturn(['not', 'a', 'string']);
        $normalizer = new SerializableCompressNormalizer($decorated);

        $this->expectException(GzipCompressException::class);
        $this->expectExceptionCode(1795670231);

        $normalizer->normalize('value');
    }
}
