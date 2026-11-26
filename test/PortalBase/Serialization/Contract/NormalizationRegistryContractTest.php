<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Serialization\Contract;

use Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\NormalizationRegistryContract;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\NormalizationRegistryContract
 */
final class NormalizationRegistryContractTest extends TestCase
{
    public function testNothingIsSupportedByDefault(): void
    {
        $registry = new class() extends NormalizationRegistryContract {
        };

        static::assertNull($registry->getNormalizer('value'));
        static::assertNull($registry->getNormalizerByType('type'));
        static::assertNull($registry->getDenormalizer('type'));
    }
}
