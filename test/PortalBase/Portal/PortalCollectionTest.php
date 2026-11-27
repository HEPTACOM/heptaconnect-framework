<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Portal;

use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalExtensionContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\PortalCollection;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\LocatablePackage;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\Portal;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PackageContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\PortalCollection
 */
final class PortalCollectionTest extends TestCase
{
    public function testOnlyPortalsAreCollected(): void
    {
        $portal = new Portal();
        $portalExtension = new class() extends PortalExtensionContract {
            public function supports(): string
            {
                return Portal::class;
            }
        };

        $collection = new PortalCollection([$portal, $portalExtension, new LocatablePackage(), Portal::class]);

        static::assertSame([$portal], $collection->asArray());
    }
}
