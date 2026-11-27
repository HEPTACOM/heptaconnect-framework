<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test;

use Heptacom\HeptaConnect\Core\Component\LogMessage;
use Heptacom\HeptaConnect\Core\Reception\Contract\ReceiveContextFactoryInterface;
use Heptacom\HeptaConnect\Core\Reception\Contract\ReceiverStackBuilderFactoryInterface;
use Heptacom\HeptaConnect\Core\Reception\Contract\ReceiverStackBuilderInterface;
use Heptacom\HeptaConnect\Core\Reception\Contract\ReceptionActorInterface;
use Heptacom\HeptaConnect\Core\Reception\ReceiveService;
use Heptacom\HeptaConnect\Core\Reception\Support\FailedReceptionAttachable;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiveContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiverStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Reception\ReceiverStack;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Reception\ReceiveService
 * @covers \Heptacom\HeptaConnect\Core\Reception\Support\FailedReceptionAttachable
 * @covers \Heptacom\HeptaConnect\Dataset\Base\AttachmentCollection
 * @covers \Heptacom\HeptaConnect\Core\Component\LogMessage
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\DatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappedDatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappedDatasetEntityStruct
 * @covers \Heptacom\HeptaConnect\Portal\Base\Reception\ReceiverStack
 */
final class ReceiveServiceTest extends TestCase
{
    /**
     * @dataProvider provideReceiveCount
     */
    public function testReceiveCount(int $count): void
    {
        $receiveContextFactory = $this->createMock(ReceiveContextFactoryInterface::class);
        $logger = $this->createMock(LoggerInterface::class);
        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);

        $stack = $this->createMock(ReceiverStackInterface::class);
        $stack->expects(static::never())->method('next')->willReturn([]);

        $stackBuilder = $this->createMock(ReceiverStackBuilderInterface::class);
        $stackBuilder->method('build')->willReturn($stack);
        $stackBuilder->method('pushSource')->willReturnSelf();
        $stackBuilder->method('pushDecorators')->willReturnSelf();
        $stackBuilder->expects($count > 0 ? static::atLeastOnce() : static::never())->method('isEmpty')->willReturn(true);
        $stackBuilderFactory = $this->createMock(ReceiverStackBuilderFactoryInterface::class);
        $stackBuilderFactory->method('createReceiverStackBuilder')->willReturn($stackBuilder);

        $receiveService = new ReceiveService(
            $receiveContextFactory,
            $logger,
            $storageKeyGenerator,
            $stackBuilderFactory,
            $this->createMock(ReceptionActorInterface::class),
        );
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $receiveService->receive(
            new TypedDatasetEntityCollection(FooBarEntity::class, \array_fill(0, $count, new FooBarEntity())),
            $portalNodeKey
        );
    }

    /**
     * @dataProvider provideReceiveCount
     */
    public function testMissingReceiver(int $count): void
    {
        $receiveContextFactory = $this->createMock(ReceiveContextFactoryInterface::class);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($count > 0 ? static::atLeastOnce() : static::never())
            ->method('critical')
            ->with(LogMessage::RECEIVE_NO_RECEIVER_FOR_TYPE());

        $stack = new ReceiverStack([]);
        $stackBuilder = $this->createMock(ReceiverStackBuilderInterface::class);
        $stackBuilder->method('build')->willReturn($stack);
        $stackBuilder->method('pushSource')->willReturnSelf();
        $stackBuilder->method('pushDecorators')->willReturnSelf();
        $stackBuilder->expects($count > 0 ? static::atLeastOnce() : static::never())->method('isEmpty')->willReturn(true);
        $stackBuilderFactory = $this->createMock(ReceiverStackBuilderFactoryInterface::class);
        $stackBuilderFactory->method('createReceiverStackBuilder')->willReturn($stackBuilder);

        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);

        $receiveService = new ReceiveService(
            $receiveContextFactory,
            $logger,
            $storageKeyGenerator,
            $stackBuilderFactory,
            $this->createMock(ReceptionActorInterface::class),
        );
        $receiveService->receive(
            new TypedDatasetEntityCollection(FooBarEntity::class, \array_fill(0, $count, new FooBarEntity())),
            $portalNodeKey
        );
    }

    public function testMissingReceiverIsLoggedWithTypeAndPortalNode(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $stackBuilder = $this->createMock(ReceiverStackBuilderInterface::class);
        $stackBuilder->method('pushSource')->willReturnSelf();
        $stackBuilder->method('pushDecorators')->willReturnSelf();
        $stackBuilder->method('isEmpty')->willReturn(true);
        $stackBuilderFactory = $this->createMock(ReceiverStackBuilderFactoryInterface::class);
        $stackBuilderFactory->method('createReceiverStackBuilder')->willReturn($stackBuilder);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('critical')
            ->with(LogMessage::RECEIVE_NO_RECEIVER_FOR_TYPE(), [
                'type' => FooBarEntity::class,
                'portalNodeKey' => $portalNodeKey,
            ]);
        $receptionActor = $this->createMock(ReceptionActorInterface::class);
        $receptionActor->expects(static::never())->method('performReception');

        $receiveService = new ReceiveService(
            $this->createMock(ReceiveContextFactoryInterface::class),
            $logger,
            $this->createMock(StorageKeyGeneratorContract::class),
            $stackBuilderFactory,
            $receptionActor,
        );
        $first = new FooBarEntity();
        $second = new FooBarEntity();
        $receiveService->receive(new TypedDatasetEntityCollection(FooBarEntity::class, [$first, $second]), $portalNodeKey);

        foreach ([$first, $second] as $entity) {
            $failure = $entity->getAttachment(FailedReceptionAttachable::class);

            static::assertInstanceOf(FailedReceptionAttachable::class, $failure);
            static::assertSame('The portal node has no receiver for the entity type ' . FooBarEntity::class, $failure->getMessage());
            static::assertSame(1795775345, $failure->getCode());
        }
    }

    public function testStacksAndContextsAreCachedPerPortalNodeAndTypeAndHandedOutAsClones(): void
    {
        $portalNodeA = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeB = $this->createMock(PortalNodeKeyInterface::class);
        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $storageKeyGenerator->method('serialize')->willReturnCallback(
            static fn (PortalNodeKeyInterface $key): string => $key === $portalNodeA ? 'a' : 'b'
        );

        $builtStacks = [];
        $stackBuilderFactory = $this->createMock(ReceiverStackBuilderFactoryInterface::class);
        $stackBuilderFactory->expects(static::exactly(3))
            ->method('createReceiverStackBuilder')
            ->willReturnCallback(function (PortalNodeKeyInterface $portalNodeKey, string $entityType) use (&$builtStacks): ReceiverStackBuilderInterface {
                $stack = new ReceiverStack([]);
                $builtStacks[] = [$portalNodeKey, $entityType, $stack];
                $stackBuilder = $this->createMock(ReceiverStackBuilderInterface::class);
                $stackBuilder->method('pushSource')->willReturnSelf();
                $stackBuilder->method('pushDecorators')->willReturnSelf();
                $stackBuilder->method('isEmpty')->willReturn(false);
                $stackBuilder->method('build')->willReturn($stack);

                return $stackBuilder;
            });

        $createdContexts = [];
        $receiveContextFactory = $this->createMock(ReceiveContextFactoryInterface::class);
        $receiveContextFactory->expects(static::exactly(2))
            ->method('createContext')
            ->willReturnCallback(function (PortalNodeKeyInterface $portalNodeKey) use (&$createdContexts): ReceiveContextInterface {
                $context = $this->createMock(ReceiveContextInterface::class);
                $createdContexts[] = [$portalNodeKey, $context];

                return $context;
            });

        $receptions = [];
        $receptionActor = $this->createMock(ReceptionActorInterface::class);
        $receptionActor->expects(static::exactly(4))
            ->method('performReception')
            ->willReturnCallback(static function (
                TypedDatasetEntityCollection $entities,
                ReceiverStackInterface $stack,
                ReceiveContextInterface $context
            ) use (&$receptions): void {
                $receptions[] = [$entities, $stack, $context];
            });

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::never())->method('critical');

        $receiveService = new ReceiveService(
            $receiveContextFactory,
            $logger,
            $storageKeyGenerator,
            $stackBuilderFactory,
            $receptionActor,
        );
        $fooBars = new TypedDatasetEntityCollection(FooBarEntity::class, [new FooBarEntity()]);
        $others = new TypedDatasetEntityCollection(DatasetEntityContract::class, [new FooBarEntity()]);

        $receiveService->receive($fooBars, $portalNodeA);
        $receiveService->receive($fooBars, $portalNodeA);
        $receiveService->receive($others, $portalNodeA);
        $receiveService->receive($fooBars, $portalNodeB);

        static::assertSame([$portalNodeA, FooBarEntity::class], \array_slice($builtStacks[0], 0, 2));
        static::assertSame([$portalNodeA, DatasetEntityContract::class], \array_slice($builtStacks[1], 0, 2));
        static::assertSame([$portalNodeB, FooBarEntity::class], \array_slice($builtStacks[2], 0, 2));
        static::assertSame($portalNodeA, $createdContexts[0][0]);
        static::assertSame($portalNodeB, $createdContexts[1][0]);

        $expectations = [
            [$fooBars, $builtStacks[0][2], $createdContexts[0][1]],
            [$fooBars, $builtStacks[0][2], $createdContexts[0][1]],
            [$others, $builtStacks[1][2], $createdContexts[0][1]],
            [$fooBars, $builtStacks[2][2], $createdContexts[1][1]],
        ];

        foreach ($expectations as $index => [$entities, $stack, $context]) {
            static::assertSame($entities, $receptions[$index][0]);
            static::assertEquals($stack, $receptions[$index][1]);
            static::assertNotSame($stack, $receptions[$index][1]);
            static::assertNotSame($context, $receptions[$index][2]);
            static::assertInstanceOf(\get_class($context), $receptions[$index][2]);
        }

        static::assertNotSame($receptions[0][1], $receptions[1][1]);
        static::assertNotSame($receptions[0][2], $receptions[1][2]);
    }

    /**
     * @return iterable<array-key, array<array-key, int>>
     */
    public function provideReceiveCount(): iterable
    {
        yield [0];
        yield [1];
        yield [2];
        yield [3];
        yield [4];
        yield [5];
        yield [6];
        yield [7];
        yield [8];
        yield [9];
        yield [10];
    }
}
