<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Mapping;

use Heptacom\HeptaConnect\Portal\Base\Mapping\Contract\MappingInterface;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappedDatasetEntityCollection;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappedDatasetEntityStruct;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\FirstEntity;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\StringPortalNodeKey;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\AttachmentCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappedDatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappedDatasetEntityStruct
 */
final class MappedDatasetEntityCollectionTest extends TestCase
{
    public function testMappedEntitiesAreGroupedByPortalNode(): void
    {
        $first = $this->createMappedEntity(new StringPortalNodeKey('a'));
        $second = $this->createMappedEntity(new StringPortalNodeKey('b'));
        $third = $this->createMappedEntity(new StringPortalNodeKey('a'));
        $collection = new MappedDatasetEntityCollection([$first, $second, $third]);

        $groups = \iterable_to_array($collection->groupByPortalNode(), false);

        static::assertCount(2, $groups);
        static::assertContainsOnlyInstancesOf(MappedDatasetEntityCollection::class, $groups);
        static::assertSame([$first, $third], $groups[0]->asArray());
        static::assertSame([$second], $groups[1]->asArray());
    }

    private function createMappedEntity(PortalNodeKeyInterface $portalNodeKey): MappedDatasetEntityStruct
    {
        $mapping = $this->createMock(MappingInterface::class);
        $mapping->method('getPortalNodeKey')->willReturn($portalNodeKey);

        return new MappedDatasetEntityStruct($mapping, new FirstEntity());
    }
}
