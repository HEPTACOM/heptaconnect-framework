<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Storage\Base\Test;

use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\StorageKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract;
use Heptacom\HeptaConnect\Storage\Base\Exception\UnsupportedStorageKeyException;
use Heptacom\HeptaConnect\Storage\Base\PreviewPortalNodeKey;
use Heptacom\HeptaConnect\Storage\Base\Test\Fixture\Portal;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract
 * @covers \Heptacom\HeptaConnect\Storage\Base\Exception\UnsupportedStorageKeyException
 * @covers \Heptacom\HeptaConnect\Storage\Base\PreviewPortalNodeKey
 */
final class ContractTest extends TestCase
{
    public function testExtendingStorageKeyGenerator(): void
    {
        $this->expectNotToPerformAssertions();
        new class() extends StorageKeyGeneratorContract {
            public function generateKeys(string $keyClassName, int $count): iterable
            {
                while ($count-- > 0) {
                    yield new class() implements StorageKeyInterface {
                        public function equals(StorageKeyInterface $other): bool
                        {
                            return false;
                        }

                        #[\ReturnTypeWillChange]
                        public function jsonSerialize()
                        {
                            return null;
                        }
                    };
                }
            }

            public function serialize(StorageKeyInterface $key): string
            {
                return '';
            }

            public function deserialize(string $keyData): StorageKeyInterface
            {
                return \iterable_to_array($this->generateKeys($keyData, 1))[0];
            }
        };
    }

    public function testPreviewPortalNodeKeySurvivesSerialization(): void
    {
        $generator = $this->createStorageKeyGenerator();

        $serialized = $generator->serialize(new PreviewPortalNodeKey(Portal::class));
        $deserialized = $generator->deserialize($serialized);

        static::assertSame(['preview' => Portal::class], \json_decode($serialized, true));
        static::assertInstanceOf(PreviewPortalNodeKey::class, $deserialized);
        static::assertSame(Portal::class, $deserialized->getPortalType());
    }

    public function testSerializingOtherKeysIsUnsupported(): void
    {
        $key = $this->createMock(PortalNodeKeyInterface::class);

        try {
            $this->createStorageKeyGenerator()->serialize($key);
            static::fail('Serializing must fail');
        } catch (UnsupportedStorageKeyException $exception) {
            static::assertSame(\get_class($key), $exception->getStorageKeyClass());
            static::assertNull($exception->getPrevious());
        }
    }

    public function testSerializingPreviewPortalNodeKeyThatCannotBeEncodedIsUnsupported(): void
    {
        try {
            $this->createStorageKeyGenerator()->serialize(new PreviewPortalNodeKey("\xB1\x31"));
            static::fail('Serializing must fail');
        } catch (UnsupportedStorageKeyException $exception) {
            static::assertSame(PreviewPortalNodeKey::class, $exception->getStorageKeyClass());
            static::assertInstanceOf(\JsonException::class, $exception->getPrevious());
        }
    }

    public function testDeserializingAcceptsAdditionalDataUpToThreeLevelsDeep(): void
    {
        $keyData = \json_encode(['preview' => Portal::class, 'extra' => [1]], \JSON_THROW_ON_ERROR);

        $key = $this->createStorageKeyGenerator()->deserialize($keyData);

        static::assertInstanceOf(PreviewPortalNodeKey::class, $key);
        static::assertSame(Portal::class, $key->getPortalType());
    }

    /**
     * @dataProvider provideUnsupportedKeyData
     *
     * @param class-string<\Throwable>|null $previousClass
     */
    public function testDeserializingUnsupportedKeyDataFails(string $keyData, ?string $previousClass): void
    {
        // PHP 7.4 does not report notices by default, but a notice while deserializing must show up as previous exception
        $errorReporting = \error_reporting(\E_ALL);

        try {
            $this->createStorageKeyGenerator()->deserialize($keyData);
            static::fail('Deserializing must fail');
        } catch (UnsupportedStorageKeyException $exception) {
            static::assertSame(StorageKeyInterface::class, $exception->getStorageKeyClass());

            if ($previousClass === null) {
                static::assertNull($exception->getPrevious());
            } else {
                static::assertInstanceOf($previousClass, $exception->getPrevious());
            }
        } finally {
            \error_reporting($errorReporting);
        }
    }

    /**
     * @return iterable<string, array{string, class-string<\Throwable>|null}>
     */
    public function provideUnsupportedKeyData(): iterable
    {
        yield 'no JSON' => ['preview', \JsonException::class];
        yield 'nested too deep' => [
            \json_encode(['preview' => Portal::class, 'extra' => [[1]]], \JSON_THROW_ON_ERROR),
            \JsonException::class,
        ];
        yield 'no preview' => ['{"portal":"none"}', null];
        yield 'no portal' => [\json_encode(['preview' => \stdClass::class], \JSON_THROW_ON_ERROR), null];
        yield 'no object' => ['"preview"', null];
    }

    private function createStorageKeyGenerator(): StorageKeyGeneratorContract
    {
        return new class() extends StorageKeyGeneratorContract {
            public function generateKeys(string $keyClassName, int $count): iterable
            {
                return [];
            }
        };
    }
}
