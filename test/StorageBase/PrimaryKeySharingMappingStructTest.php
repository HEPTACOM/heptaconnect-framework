<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Storage\Base\Test;

use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\MappingNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Exception\UnsharableOwnerException;
use Heptacom\HeptaConnect\Storage\Base\PrimaryKeySharingMappingStruct;
use Heptacom\HeptaConnect\Storage\Base\Test\Fixture\FirstEntity;
use Heptacom\HeptaConnect\Storage\Base\Test\Fixture\Simple;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\AttachmentCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Storage\Base\Exception\UnsharableOwnerException
 * @covers \Heptacom\HeptaConnect\Storage\Base\PrimaryKeySharingMappingStruct
 */
final class PrimaryKeySharingMappingStructTest extends TestCase
{
    public function testPrimaryKeySharing(): void
    {
        $struct = new PrimaryKeySharingMappingStruct(
            Simple::class,
            null,
            $this->createMock(PortalNodeKeyInterface::class),
            $this->createMock(MappingNodeKeyInterface::class),
        );
        $struct->setForeignKey('foobar');

        $entity1 = new Simple();
        $entity1->setPrimaryKey($struct->getForeignKey());
        $entity2 = new Simple();
        $entity2->setPrimaryKey($struct->getForeignKey());

        $struct->addOwner($entity1);
        $struct->addOwner($entity2);

        $entity1->setPrimaryKey('fazzlebedazzle');
        static::assertSame($entity1->getPrimaryKey(), $entity2->getPrimaryKey());
    }

    public function testSerialization(): void
    {
        $struct = new PrimaryKeySharingMappingStruct(
            Simple::class,
            null,
            $this->createMock(PortalNodeKeyInterface::class),
            $this->createMock(MappingNodeKeyInterface::class),
        );
        $struct->setForeignKey('foobar');

        $entity1 = new Simple();
        $entity1->setPrimaryKey($struct->getForeignKey());
        $entity2 = new Simple();
        $entity2->setPrimaryKey($struct->getForeignKey());

        $struct->addOwner($entity1);
        $struct->addOwner($entity2);

        $serialized = \serialize([$entity1, $entity2]);
        [$entity3, $entity4] = \unserialize($serialized);

        $entity3->setPrimaryKey('fazzlebedazzle');
        static::assertSame($entity3->getPrimaryKey(), $entity4->getPrimaryKey());
    }

    public function testOwnersAreKeptAndAttached(): void
    {
        $struct = $this->createStruct();
        $entity1 = new Simple();
        $entity1->setPrimaryKey('foobar');
        $entity2 = new Simple();
        $entity2->setPrimaryKey('foobar');

        $struct->addOwner($entity1);
        $struct->addOwner($entity2);

        static::assertSame([$entity1, $entity2], $struct->getOwners());
        static::assertTrue($entity1->isAttached($struct));
        static::assertTrue($entity2->isAttached($struct));
    }

    public function testOwnerOfOtherEntityTypeIsRejected(): void
    {
        $struct = $this->createStruct();
        $owner = new FirstEntity();
        $owner->setPrimaryKey('foobar');

        try {
            $struct->addOwner($owner);
            static::fail('Adding the owner must fail');
        } catch (UnsharableOwnerException $exception) {
            static::assertSame($owner, $exception->getOwner());
            static::assertSame(Simple::class, $exception->getExpectedEntityType());
            static::assertSame('foobar', $exception->getExpectedPrimaryKey());
        }

        static::assertSame([], $struct->getOwners());
        static::assertFalse($owner->isAttached($struct));
    }

    public function testOwnerWithOtherPrimaryKeyIsRejected(): void
    {
        $struct = $this->createStruct();
        $owner = new Simple();
        $owner->setPrimaryKey('other');

        try {
            $struct->addOwner($owner);
            static::fail('Adding the owner must fail');
        } catch (UnsharableOwnerException $exception) {
            static::assertSame($owner, $exception->getOwner());
        }

        static::assertSame([], $struct->getOwners());
        static::assertSame('other', $owner->getPrimaryKey());
    }

    private function createStruct(): PrimaryKeySharingMappingStruct
    {
        $struct = new PrimaryKeySharingMappingStruct(
            Simple::class,
            null,
            $this->createMock(PortalNodeKeyInterface::class),
            $this->createMock(MappingNodeKeyInterface::class),
        );
        $struct->setForeignKey('foobar');

        return $struct;
    }
}
