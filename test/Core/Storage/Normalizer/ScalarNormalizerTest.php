<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Storage\Normalizer;

use Heptacom\HeptaConnect\Core\Storage\Normalizer\ScalarNormalizer;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Exception\InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Storage\Normalizer\ScalarNormalizer
 */
final class ScalarNormalizerTest extends TestCase
{
    /**
     * @dataProvider provideScalars
     */
    public function testScalarsAreSerialized($value, string $serialized): void
    {
        $normalizer = new ScalarNormalizer();

        static::assertSame('scalar', $normalizer->getType());
        static::assertTrue($normalizer->supportsNormalization($value));
        static::assertSame($serialized, $normalizer->normalize($value));
    }

    /**
     * @dataProvider provideNonScalars
     */
    public function testNonScalarsAreNotSupported($value): void
    {
        $normalizer = new ScalarNormalizer();

        static::assertFalse($normalizer->supportsNormalization($value));

        static::expectException(InvalidArgumentException::class);

        $normalizer->normalize($value);
    }

    public function provideScalars(): iterable
    {
        yield [true, 'b:1;'];
        yield [false, 'b:0;'];
        yield ['text', 's:4:"text";'];
        yield [null, 'N;'];
        yield [1.5, 'd:1.5;'];
        yield [42, 'i:42;'];
    }

    public function provideNonScalars(): iterable
    {
        yield [[1]];
        yield [new \stdClass()];
    }
}
