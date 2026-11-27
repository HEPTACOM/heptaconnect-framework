<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Storage\Base\Test\Enum;

use Heptacom\HeptaConnect\Storage\Base\Enum\RouteCapability;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Storage\Base\Enum\RouteCapability
 */
final class RouteCapabilityTest extends TestCase
{
    public function testEveryListedCapabilityIsKnown(): void
    {
        static::assertSame([RouteCapability::RECEPTION], RouteCapability::ALL);

        foreach (RouteCapability::ALL as $capability) {
            static::assertTrue(RouteCapability::isKnown($capability));
        }
    }

    public function testOtherCapabilitiesAreUnknown(): void
    {
        static::assertFalse(RouteCapability::isKnown('emission'));
        static::assertFalse(RouteCapability::isKnown('Reception'));
    }
}
