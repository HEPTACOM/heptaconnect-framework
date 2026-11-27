<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Storage\Normalizer;

use Heptacom\HeptaConnect\Core\Storage\Normalizer\SerializableDenormalizer;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Exception\InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Storage\Normalizer\SerializableDenormalizer
 */
final class SerializableDenormalizerTest extends TestCase
{
    private string $unserializeCallbackFunc;

    /**
     * @var string[]
     */
    private array $errors = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->unserializeCallbackFunc = (string) \ini_get('unserialize_callback_func');
        \ini_set('unserialize_callback_func', '');
        // errors are collected instead of thrown, to see what unserialize does without the test's error handling
        \set_error_handler(function (int $level, string $message): bool {
            $this->errors[] = $message;

            return true;
        });
    }

    protected function tearDown(): void
    {
        \restore_error_handler();
        \ini_set('unserialize_callback_func', $this->unserializeCallbackFunc);

        parent::tearDown();
    }

    public function testSerializedValuesAreUnserialized(): void
    {
        $denormalizer = new SerializableDenormalizer();
        $value = new \ArrayObject(['a' => 1]);

        static::assertSame('serializable', $denormalizer->getType());
        static::assertTrue($denormalizer->supportsDenormalization(\serialize($value), 'serializable'));
        static::assertEquals($value, $denormalizer->denormalize(\serialize($value), 'serializable'));
        static::assertTrue($denormalizer->supportsDenormalization('b:1;', 'serializable'));
        static::assertTrue($denormalizer->denormalize('b:1;', 'serializable'));
        static::assertTrue($denormalizer->supportsDenormalization('b:0;', 'serializable'));
        static::assertFalse($denormalizer->denormalize('b:0;', 'serializable'));
        static::assertSame('', \ini_get('unserialize_callback_func'));
        static::assertSame([], $this->errors);
    }

    public function testUnknownClassesAreDenormalizedToNull(): void
    {
        $denormalizer = new SerializableDenormalizer();
        $class = 'Heptacom\\HeptaConnect\\NoSuchClass';
        $serialized = 'O:' . \strlen($class) . ':"' . $class . '":0:{}';

        static::assertTrue($denormalizer->supportsDenormalization($serialized, 'serializable'));
        static::assertNull($denormalizer->denormalize($serialized, 'serializable'));
        static::assertSame('', \ini_get('unserialize_callback_func'));
        static::assertSame([], $this->errors);
    }

    public function testOtherTypesAreNotSupported(): void
    {
        $denormalizer = new SerializableDenormalizer();

        static::assertFalse($denormalizer->supportsDenormalization('i:42;', 'scalar'));
        static::assertFalse($denormalizer->supportsDenormalization(42, 'serializable'));

        static::expectException(InvalidArgumentException::class);

        $denormalizer->denormalize('i:42;', 'scalar');
    }

    public function testUnserializeCallbackRejectsTheClass(): void
    {
        static::expectException(\Exception::class);

        SerializableDenormalizer::handleUnserializeClass();
    }
}
