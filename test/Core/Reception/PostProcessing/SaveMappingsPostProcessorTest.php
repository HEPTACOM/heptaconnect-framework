<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Reception\PostProcessing;

use Heptacom\HeptaConnect\Core\Event\PostReceptionEvent;
use Heptacom\HeptaConnect\Core\Reception\PostProcessing\MarkAsFailedData;
use Heptacom\HeptaConnect\Core\Reception\PostProcessing\SaveMappingsData;
use Heptacom\HeptaConnect\Core\Reception\PostProcessing\SaveMappingsPostProcessor;
use Heptacom\HeptaConnect\Core\Reception\Support\PrimaryKeyChangesAttachable;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiveContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Reception\Support\PostProcessorDataBag;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\MappingNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\Support\Contract\DeepObjectIteratorContract;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistCreatePayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistDeletePayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistPayloadContract;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistUpdatePayload;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Identity\IdentityPersistActionInterface;
use Heptacom\HeptaConnect\Storage\Base\PrimaryKeySharingMappingStruct;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Event\PostReceptionEvent
 * @covers \Heptacom\HeptaConnect\Core\Reception\Contract\PostProcessorContract
 * @covers \Heptacom\HeptaConnect\Core\Reception\PostProcessing\MarkAsFailedData
 * @covers \Heptacom\HeptaConnect\Core\Reception\PostProcessing\SaveMappingsData
 * @covers \Heptacom\HeptaConnect\Core\Reception\PostProcessing\SaveMappingsPostProcessor
 * @covers \Heptacom\HeptaConnect\Core\Reception\Support\PrimaryKeyChangesAttachable
 * @covers \Heptacom\HeptaConnect\Dataset\Base\AttachmentCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Reception\Support\PostProcessorDataBag
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistCreatePayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistDeletePayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistPayloadCollection
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistPayloadContract
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistUpdatePayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\PrimaryKeySharingMappingStruct
 */
final class SaveMappingsPostProcessorTest extends TestCase
{
    public function testChangedPrimaryKeysOfReceivedEntitiesArePersisted(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $createdNode = $this->createMock(MappingNodeKeyInterface::class);
        $deletedNode = $this->createMock(MappingNodeKeyInterface::class);
        $updatedNode = $this->createMock(MappingNodeKeyInterface::class);

        $unchanged = $this->createEntity([], null);
        $sameKey = $this->createEntity(['same'], $this->createMock(MappingNodeKeyInterface::class));
        $unknownOrigin = $this->createEntity(['old', 'new'], null);
        $invalidOrigin = $this->createEntity(['old', 'new'], $this->createMock(MappingNodeKeyInterface::class), null);
        $created = $this->createEntity([null, 'created'], $createdNode);
        $deleted = $this->createEntity(['deleted', null], $deletedNode);
        $updated = $this->createEntity(['old', 'updated'], $updatedNode);
        $received = [$unchanged, $sameKey, $unknownOrigin, $invalidOrigin, $created, $deleted, $updated];
        $iteratedObjects = \array_merge([new \stdClass()], $received);

        $bag = new PostProcessorDataBag();
        $failedData = new MarkAsFailedData($created, new \RuntimeException());
        $bag->add($failedData);

        foreach ($received as $entity) {
            $bag->add(new SaveMappingsData($entity));
        }

        $iterated = [];
        $deepObjectIterator = $this->createMock(DeepObjectIteratorContract::class);
        $deepObjectIterator->expects(static::once())
            ->method('iterate')
            ->willReturnCallback(static function ($object) use (&$iterated, $iteratedObjects): iterable {
                $iterated[] = $object;

                return $iteratedObjects;
            });

        $logs = [];
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::exactly(2))
            ->method('critical')
            ->willReturnCallback(static function ($message, array $context) use (&$logs): void {
                $logs[] = [$message, $context];
            });

        $persisted = [];
        $identityPersistAction = $this->createMock(IdentityPersistActionInterface::class);
        $identityPersistAction->expects(static::once())
            ->method('persist')
            ->willReturnCallback(static function (IdentityPersistPayload $payload) use (&$persisted): void {
                $persisted[] = $payload->getPortalNodeKey();

                /** @var IdentityPersistPayloadContract $item */
                foreach ($payload->getIdentityPersistPayloads() as $item) {
                    $persisted[] = [
                        \get_class($item),
                        $item->getMappingNodeKey(),
                        \method_exists($item, 'getExternalId') ? $item->getExternalId() : null,
                    ];
                }
            });

        $processor = new SaveMappingsPostProcessor($deepObjectIterator, $identityPersistAction, $logger);
        $processor->handle(new PostReceptionEvent($this->createContext($portalNodeKey, $bag)));

        static::assertSame([$received], $iterated);
        static::assertSame([
            $portalNodeKey,
            [IdentityPersistCreatePayload::class, $createdNode, 'created'],
            [IdentityPersistDeletePayload::class, $deletedNode, null],
            [IdentityPersistUpdatePayload::class, $updatedNode, 'updated'],
        ], $persisted);
        static::assertSame([
            ['Unknown mapping origin', [
                'code' => 1637527920,
                'firstForeignKey' => 'old',
                'externalId' => 'new',
                'entityType' => FooBarEntity::class,
            ]],
            ['Invalid mapping origin', [
                'code' => 1637527921,
                'firstForeignKey' => 'old',
                'externalId' => 'new',
                'entityType' => FooBarEntity::class,
            ]],
        ], $logs);
        static::assertSame([], \iterable_to_array($bag->of(SaveMappingsData::class)));
        static::assertSame([$failedData], \iterable_to_array($bag->of(MarkAsFailedData::class)));
    }

    public function testNothingIsPersistedWithoutReceivedEntities(): void
    {
        $bag = new PostProcessorDataBag();
        $failedData = new MarkAsFailedData(new FooBarEntity(), new \RuntimeException());
        $bag->add($failedData);

        $deepObjectIterator = $this->createMock(DeepObjectIteratorContract::class);
        $deepObjectIterator->expects(static::never())->method('iterate');
        $identityPersistAction = $this->createMock(IdentityPersistActionInterface::class);
        $identityPersistAction->expects(static::never())->method('persist');

        $processor = new SaveMappingsPostProcessor(
            $deepObjectIterator,
            $identityPersistAction,
            $this->createMock(LoggerInterface::class)
        );
        $processor->handle(new PostReceptionEvent($this->createContext($this->createMock(PortalNodeKeyInterface::class), $bag)));

        static::assertSame([$failedData], \iterable_to_array($bag->of(MarkAsFailedData::class)));
    }

    public function testTheProcessorSubscribesToThePostReceptionEvent(): void
    {
        static::assertSame(
            [PostReceptionEvent::class => 'handle'],
            SaveMappingsPostProcessor::getSubscribedEvents()
        );
    }

    /**
     * @param array<string|null> $primaryKeys
     */
    private function createEntity(
        array $primaryKeys,
        ?MappingNodeKeyInterface $mappingNodeKey,
        ?string $mappedExternalId = 'origin'
    ): FooBarEntity {
        $entity = new FooBarEntity();

        if ($primaryKeys !== []) {
            $changes = new PrimaryKeyChangesAttachable(FooBarEntity::class);

            foreach ($primaryKeys as $primaryKey) {
                $changes->setForeignKey($primaryKey);
            }

            $entity->attach($changes);
        }

        if ($mappingNodeKey instanceof MappingNodeKeyInterface) {
            $entity->attach(new PrimaryKeySharingMappingStruct(
                FooBarEntity::class,
                $mappedExternalId,
                $this->createMock(PortalNodeKeyInterface::class),
                $mappingNodeKey
            ));
        }

        return $entity;
    }

    private function createContext(PortalNodeKeyInterface $portalNodeKey, PostProcessorDataBag $bag): ReceiveContextInterface
    {
        $context = $this->createMock(ReceiveContextInterface::class);
        $context->method('getPortalNodeKey')->willReturn($portalNodeKey);
        $context->method('getPostProcessingBag')->willReturn($bag);

        return $context;
    }
}
