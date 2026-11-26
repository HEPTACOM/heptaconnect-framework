<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Support;

use Heptacom\HeptaConnect\Core\Support\EntityStatus;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\MappingNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\PrimaryKeySharingMappingStruct;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Support\EntityStatus
 * @covers \Heptacom\HeptaConnect\Dataset\Base\AttachmentCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\DependencyCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AttachmentAwareTrait
 * @covers \Heptacom\HeptaConnect\Storage\Base\PrimaryKeySharingMappingStruct
 */
final class EntityStatusTest extends TestCase
{
    public function testEntityWithoutPrimaryKeySharingIsNotMappedByEmitter(): void
    {
        static::assertFalse((new EntityStatus())->isMappedByEmitter(new FooBarEntity()));
    }

    public function testEntityWithPrimaryKeySharingWithoutExternalIdIsNotMappedByEmitter(): void
    {
        $entity = new FooBarEntity();
        $entity->attach($this->createPrimaryKeySharing(null));

        static::assertFalse((new EntityStatus())->isMappedByEmitter($entity));
    }

    public function testEntityWithPrimaryKeySharingWithExternalIdIsMappedByEmitter(): void
    {
        $entity = new FooBarEntity();
        $entity->attach($this->createPrimaryKeySharing('external-id'));

        static::assertTrue((new EntityStatus())->isMappedByEmitter($entity));
    }

    private function createPrimaryKeySharing(?string $externalId): PrimaryKeySharingMappingStruct
    {
        return new PrimaryKeySharingMappingStruct(
            FooBarEntity::class,
            $externalId,
            $this->createMock(PortalNodeKeyInterface::class),
            $this->createMock(MappingNodeKeyInterface::class)
        );
    }
}
