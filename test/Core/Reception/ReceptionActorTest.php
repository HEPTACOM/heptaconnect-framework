<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Reception;

use Heptacom\HeptaConnect\Core\Component\LogMessage;
use Heptacom\HeptaConnect\Core\Event\PostReceptionEvent;
use Heptacom\HeptaConnect\Core\Reception\Contract\ReceiverStackBuilderFactoryInterface;
use Heptacom\HeptaConnect\Core\Reception\Contract\ReceiverStackBuilderInterface;
use Heptacom\HeptaConnect\Core\Reception\PostProcessing\MarkAsFailedData;
use Heptacom\HeptaConnect\Core\Reception\PostProcessing\SaveMappingsData;
use Heptacom\HeptaConnect\Core\Reception\ReceptionActor;
use Heptacom\HeptaConnect\Core\Reception\Support\FailedReceptionAttachable;
use Heptacom\HeptaConnect\Core\Reception\Support\PrimaryKeyChangesAttachable;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Core\Test\Fixture\ThrowReceiver;
use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiveContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiverContract;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiverStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Reception\ReceiverStack;
use Heptacom\HeptaConnect\Portal\Base\Reception\Support\PostProcessorDataBag;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\Support\Contract\DeepObjectIteratorContract;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Component\LogMessage
 * @covers \Heptacom\HeptaConnect\Core\Event\PostReceptionEvent
 * @covers \Heptacom\HeptaConnect\Core\Reception\PostProcessing\MarkAsFailedData
 * @covers \Heptacom\HeptaConnect\Core\Reception\PostProcessing\SaveMappingsData
 * @covers \Heptacom\HeptaConnect\Core\Reception\ReceptionActor
 * @covers \Heptacom\HeptaConnect\Core\Reception\Support\FailedReceptionAttachable
 * @covers \Heptacom\HeptaConnect\Core\Reception\Support\PrimaryKeyChangesAttachable
 * @covers \Heptacom\HeptaConnect\Dataset\Base\AttachmentCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\DatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiverContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Reception\ReceiverStack
 * @covers \Heptacom\HeptaConnect\Portal\Base\Reception\Support\PostProcessorDataBag
 * @covers \Heptacom\HeptaConnect\Portal\Base\Support\Contract\DeepObjectIteratorContract
 */
final class ReceptionActorTest extends TestCase
{
    /**
     * @dataProvider provideEmitCount
     */
    public function testActingFails(int $count): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($count > 0 ? static::atLeastOnce() : static::never())
            ->method('critical')
            ->with(LogMessage::RECEIVE_NO_THROW());

        $stack = new ReceiverStack([new ThrowReceiver()]);
        $stackBuilder = $this->createMock(ReceiverStackBuilderInterface::class);
        $stackBuilder->method('build')->willReturn($stack);
        $stackBuilder->method('pushSource')->willReturnSelf();
        $stackBuilder->method('pushDecorators')->willReturnSelf();
        $stackBuilder->method('isEmpty')->willReturn(false);
        $stackBuilderFactory = $this->createMock(ReceiverStackBuilderFactoryInterface::class);
        $stackBuilderFactory->method('createReceiverStackBuilder')->willReturn($stackBuilder);

        $entity = new FooBarEntity();

        $receptionActor = new ReceptionActor(
            $logger,
            new DeepObjectIteratorContract(),
        );

        $context = $this->createMock(ReceiveContextInterface::class);
        $context->method('getPostProcessingBag')->willReturn(new PostProcessorDataBag());

        $receptionActor->performReception(
            new TypedDatasetEntityCollection(FooBarEntity::class, \array_fill(0, $count, $entity)),
            $stack,
            $context
        );
    }

    public function testReceivedEntitiesAreHandedToThePostProcessing(): void
    {
        $entityA = new FooBarEntity();
        $entityA->setPrimaryKey('a');
        $entityB = new FooBarEntity();
        $entityB->setPrimaryKey('b');
        $entities = new TypedDatasetEntityCollection(FooBarEntity::class, [$entityA, $entityB]);
        $bag = new PostProcessorDataBag();
        $context = $this->createMock(ReceiveContextInterface::class);
        $context->method('getPostProcessingBag')->willReturn($bag);

        $deepObjectIterator = $this->createMock(DeepObjectIteratorContract::class);
        $deepObjectIterator->expects(static::once())
            ->method('iterate')
            ->with(static::identicalTo($entities))
            ->willReturn([new \stdClass(), $entityA, $entityB]);

        $stack = $this->createMock(ReceiverStackInterface::class);
        $stack->expects(static::once())
            ->method('next')
            ->with(static::identicalTo($entities), static::identicalTo($context))
            ->willReturn([$entityA, $entityB]);

        $dispatchedEntities = [];
        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $eventDispatcher->expects(static::once())
            ->method('dispatch')
            ->willReturnCallback(static function (PostReceptionEvent $event) use ($context, $bag, &$dispatchedEntities): object {
                static::assertSame($context, $event->getContext());

                foreach ($bag->of(SaveMappingsData::class) as $data) {
                    $dispatchedEntities[] = $data->getEntity();

                    if ($data->getEntity()->getPrimaryKey() === 'a') {
                        $bag->remove($data);
                    }
                }

                return $event;
            });
        $context->method('getEventDispatcher')->willReturn($eventDispatcher);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::never())->method('critical');
        $logger->expects(static::once())
            ->method('emergency')
            ->with(LogMessage::RECEIVE_NO_SAVE_MAPPINGS_NOT_PROCESSED(), ['entity' => $entityB]);

        (new ReceptionActor($logger, $deepObjectIterator))->performReception($entities, $stack, $context);

        static::assertSame([$entityA, $entityB], $dispatchedEntities);

        foreach ([$entityA, $entityB] as $entity) {
            $changes = $entity->getAttachment(PrimaryKeyChangesAttachable::class);

            static::assertInstanceOf(PrimaryKeyChangesAttachable::class, $changes);
            static::assertSame([$entity->getPrimaryKey()], $changes->getForeignKeys());
        }
    }

    public function testFailingReceptionIsLoggedAndPostProcessed(): void
    {
        $entities = new TypedDatasetEntityCollection(FooBarEntity::class, [new FooBarEntity()]);
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $exception = new \RuntimeException('Receiver failed');

        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $eventDispatcher->expects(static::once())
            ->method('dispatch')
            ->with(static::isInstanceOf(PostReceptionEvent::class))
            ->willReturnArgument(0);

        $context = $this->createMock(ReceiveContextInterface::class);
        $context->method('getPostProcessingBag')->willReturn(new PostProcessorDataBag());
        $context->method('getEventDispatcher')->willReturn($eventDispatcher);
        $context->method('getPortalNodeKey')->willReturn($portalNodeKey);

        $stack = $this->createMock(ReceiverStackInterface::class);
        $stack->method('next')->willThrowException($exception);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('critical')
            ->with(LogMessage::RECEIVE_NO_THROW(), [
                'type' => FooBarEntity::class,
                'portalNodeKey' => $portalNodeKey,
                'stack' => $stack,
                'exception' => $exception,
            ]);

        (new ReceptionActor($logger, new DeepObjectIteratorContract()))->performReception($entities, $stack, $context);
    }

    public function testEveryEntityOfAReceptionThatThrowsIsMarkedWithTheException(): void
    {
        $first = new FooBarEntity();
        $second = new FooBarEntity();

        $this->createActor()->performReception(
            new TypedDatasetEntityCollection(FooBarEntity::class, [$first, $second]),
            new ReceiverStack([new ThrowReceiver()]),
            $this->createContext()
        );

        $firstFailure = $first->getAttachment(FailedReceptionAttachable::class);
        $secondFailure = $second->getAttachment(FailedReceptionAttachable::class);

        static::assertInstanceOf(FailedReceptionAttachable::class, $firstFailure);
        static::assertInstanceOf(FailedReceptionAttachable::class, $secondFailure);
        static::assertInstanceOf(\RuntimeException::class, $firstFailure->getThrowable());
        static::assertSame($firstFailure->getThrowable(), $secondFailure->getThrowable());
    }

    public function testOnlyAnEntityItsReceiverMarkedAsFailedIsMarkedWithThatFailure(): void
    {
        $broken = new FooBarEntity();
        $broken->setPrimaryKey('broken');
        $received = new FooBarEntity();
        $received->setPrimaryKey('received');

        $this->createActor()->performReception(
            new TypedDatasetEntityCollection(FooBarEntity::class, [$broken, $received]),
            new ReceiverStack([new class() extends ReceiverContract {
                public function supports(): string
                {
                    return FooBarEntity::class;
                }

                protected function run(DatasetEntityContract $entity, ReceiveContextInterface $context): void
                {
                    if ($entity->getPrimaryKey() === 'broken') {
                        throw new \RuntimeException('The entity is broken.');
                    }
                }
            }]),
            $this->createContext()
        );

        $failure = $broken->getAttachment(FailedReceptionAttachable::class);

        static::assertInstanceOf(FailedReceptionAttachable::class, $failure);
        static::assertSame('The entity is broken.', $failure->getThrowable()->getMessage());
        static::assertNull($received->getAttachment(FailedReceptionAttachable::class));
    }

    /**
     * @return iterable<array-key, array<array-key, int>>
     */
    public function provideEmitCount(): iterable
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

    private function createActor(): ReceptionActor
    {
        return new ReceptionActor($this->createMock(LoggerInterface::class), new DeepObjectIteratorContract());
    }

    /**
     * A context that collects the entities marked as failed, like the context of the core.
     */
    private function createContext(): ReceiveContextInterface
    {
        $postProcessingBag = new PostProcessorDataBag();
        $context = $this->createMock(ReceiveContextInterface::class);
        $context->method('getPostProcessingBag')->willReturn($postProcessingBag);
        $context->method('markAsFailed')->willReturnCallback(
            static function (DatasetEntityContract $entity, \Throwable $throwable) use ($postProcessingBag): void {
                $postProcessingBag->add(new MarkAsFailedData($entity, $throwable));
            }
        );

        return $context;
    }
}
