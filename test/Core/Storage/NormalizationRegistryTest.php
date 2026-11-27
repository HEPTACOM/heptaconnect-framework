<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Storage;

use Heptacom\HeptaConnect\Core\Storage\NormalizationRegistry;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\DenormalizerInterface;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\NormalizerInterface;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Storage\NormalizationRegistry
 * @covers \Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\NormalizationRegistryContract
 */
final class NormalizationRegistryTest extends TestCase
{
    public function testNormalizersAreFoundBySupportAndType(): void
    {
        $first = $this->createNormalizer('first', 'first value');
        $second = $this->createNormalizer('second', 'second value');
        $registry = new NormalizationRegistry([$first, $second], []);

        static::assertSame($first, $registry->getNormalizer('first value'));
        static::assertSame($second, $registry->getNormalizer('second value'));
        static::assertNull($registry->getNormalizer('other value'));
        static::assertSame($first, $registry->getNormalizerByType('first'));
        static::assertSame($second, $registry->getNormalizerByType('second'));
        static::assertNull($registry->getNormalizerByType('other'));
    }

    public function testDenormalizersAreFoundByType(): void
    {
        $first = $this->createMock(DenormalizerInterface::class);
        $first->method('getType')->willReturn('first');
        $second = $this->createMock(DenormalizerInterface::class);
        $second->method('getType')->willReturn('second');
        $registry = new NormalizationRegistry([], [$first, $second]);

        static::assertSame($first, $registry->getDenormalizer('first'));
        static::assertSame($second, $registry->getDenormalizer('second'));
        static::assertNull($registry->getDenormalizer('other'));
    }

    private function createNormalizer(string $type, string $supportedValue): NormalizerInterface
    {
        $result = $this->createMock(NormalizerInterface::class);
        $result->method('getType')->willReturn($type);
        $result->method('supportsNormalization')->willReturnCallback(static fn ($value): bool => $value === $supportedValue);

        return $result;
    }
}
