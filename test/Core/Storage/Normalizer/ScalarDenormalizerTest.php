<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Storage\Normalizer;

use Heptacom\HeptaConnect\Core\Storage\Normalizer\ScalarDenormalizer;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Exception\InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Storage\Normalizer\ScalarDenormalizer
 */
final class ScalarDenormalizerTest extends TestCase
{
    /**
     * @dataProvider provideSerializedScalars
     */
    public function testSerializedScalarsAreUnserialized(string $serialized, $value): void
    {
        $denormalizer = new ScalarDenormalizer();

        static::assertSame('scalar', $denormalizer->getType());
        static::assertTrue($denormalizer->supportsDenormalization($serialized, 'scalar'));
        static::assertSame($value, $denormalizer->denormalize($serialized, 'scalar'));
    }

    public function testClassesAreNotInstantiated(): void
    {
        $denormalizer = new ScalarDenormalizer();

        // unserializing a closure throws, when classes are allowed
        static::assertTrue($denormalizer->supportsDenormalization('O:7:"Closure":0:{}', 'scalar'));
        static::assertInstanceOf(\__PHP_Incomplete_Class::class, $denormalizer->denormalize('O:7:"Closure":0:{}', 'scalar'));
    }

    public function testOtherTypesAreNotSupported(): void
    {
        $denormalizer = new ScalarDenormalizer();

        static::assertFalse($denormalizer->supportsDenormalization('i:42;', 'serializable'));
        static::assertFalse($denormalizer->supportsDenormalization(42, 'scalar'));

        static::expectException(InvalidArgumentException::class);

        $denormalizer->denormalize('i:42;', 'serializable');
    }

    public function provideSerializedScalars(): iterable
    {
        yield ['b:1;', true];
        yield ['b:0;', false];
        yield ['s:4:"text";', 'text'];
        yield ['d:1.5;', 1.5];
        yield ['i:42;', 42];
    }
}
