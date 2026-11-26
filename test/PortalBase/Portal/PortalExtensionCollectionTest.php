<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Portal;

use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalExtensionContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\PortalExtensionCollection;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\LocatablePackage;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\Portal;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PackageContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\PortalExtensionCollection
 */
final class PortalExtensionCollectionTest extends TestCase
{
    public function testOnlyPortalExtensionsAreCollected(): void
    {
        $portalExtension = $this->createPortalExtension();

        $collection = new PortalExtensionCollection([$portalExtension, new Portal(), new LocatablePackage()]);

        static::assertSame([$portalExtension], $collection->asArray());
    }

    public function testFilterByTheSupportedPortalOrItsParentClasses(): void
    {
        $forPortal = $this->createPortalExtension();
        $forAnyPortal = new class() extends PortalExtensionContract {
            public function supports(): string
            {
                return PortalContract::class;
            }
        };
        $collection = new PortalExtensionCollection([$forPortal, $forAnyPortal]);

        static::assertSame([$forPortal], $collection->bySupport(Portal::class)->asArray());
        static::assertSame([$forPortal, $forAnyPortal], $collection->bySupport(PortalContract::class)->asArray());
        static::assertSame([], $collection->bySupport(LocatablePackage::class)->asArray());
    }

    private function createPortalExtension(): PortalExtensionContract
    {
        return new class() extends PortalExtensionContract {
            public function supports(): string
            {
                return Portal::class;
            }
        };
    }
}
