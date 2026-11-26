<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Mapping;

use Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentCollection;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\FirstEntity;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\SecondEntity;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\StringPortalNodeKey;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct
 * @covers \Heptacom\HeptaConnect\Portal\Base\StorageKey\PortalNodeKeyCollection
 */
final class MappingComponentCollectionTest extends TestCase
{
    public function testMappingComponentsAreAggregatedWithoutDuplicates(): void
    {
        $portalNodeKeyA = new StringPortalNodeKey('a');
        $portalNodeKeyAAgain = new StringPortalNodeKey('a');
        $portalNodeKeyB = new StringPortalNodeKey('b');
        $collection = new MappingComponentCollection([
            new MappingComponentStruct($portalNodeKeyA, FirstEntity::class, '1'),
            new MappingComponentStruct($portalNodeKeyAAgain, SecondEntity::class, '2'),
            new MappingComponentStruct($portalNodeKeyB, FirstEntity::class, '1'),
        ]);

        static::assertSame([FirstEntity::class, SecondEntity::class], $collection->getEntityTypes());
        static::assertSame([$portalNodeKeyAAgain, $portalNodeKeyB], $collection->getPortalNodeKeys()->asArray());
        static::assertSame(['1', '2'], $collection->getExternalIds());
    }

    public function testMappingComponentsAreFiltered(): void
    {
        $portalNodeKeyA = new StringPortalNodeKey('a');
        $first = new MappingComponentStruct($portalNodeKeyA, FirstEntity::class, '1');
        $second = new MappingComponentStruct(new StringPortalNodeKey('a'), SecondEntity::class, '2');
        $third = new MappingComponentStruct(new StringPortalNodeKey('b'), FirstEntity::class, '3');
        $collection = new MappingComponentCollection([$first, $second, $third]);

        static::assertSame([$first, $third], \iterable_to_array($collection->filterByEntityType(FirstEntity::class), false));
        static::assertSame([$first, $second], \iterable_to_array($collection->filterByPortalNodeKey($portalNodeKeyA), false));
    }
}
