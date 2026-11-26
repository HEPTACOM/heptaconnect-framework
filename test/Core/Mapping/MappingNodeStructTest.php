<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Mapping;

use Heptacom\HeptaConnect\Core\Mapping\MappingNodeStruct;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\MappingNodeKeyInterface;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Mapping\MappingNodeStruct
 */
final class MappingNodeStructTest extends TestCase
{
    public function testKeyAndEntityTypeCanBeChanged(): void
    {
        $key = $this->createMock(MappingNodeKeyInterface::class);
        $otherKey = $this->createMock(MappingNodeKeyInterface::class);
        $struct = new MappingNodeStruct($key, FooBarEntity::class);

        static::assertSame($key, $struct->getKey());
        static::assertSame(FooBarEntity::class, $struct->getEntityType());
        static::assertSame($struct, $struct->setId($otherKey));
        static::assertSame($struct, $struct->setEntityType(DatasetEntityContract::class));
        static::assertSame($otherKey, $struct->getKey());
        static::assertSame(DatasetEntityContract::class, $struct->getEntityType());
    }
}
