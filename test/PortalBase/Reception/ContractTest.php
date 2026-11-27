<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Reception;

use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection;
use Heptacom\HeptaConnect\Portal\Base\Portal\Exception\UnsupportedDatasetEntityException;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiveContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiverContract;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiverStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Reception\ReceiverStack;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\FirstEntity;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\SecondEntity;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\AttachmentCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\DatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\PrimaryKeyTrait
 * @covers \Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiverContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Reception\ReceiverStack
 */
final class ContractTest extends TestCase
{
    public function testExtendingReceiverContract(): void
    {
        $receiver = new class() extends ReceiverContract {
            public function receive(
                TypedDatasetEntityCollection $entities,
                ReceiveContextInterface $context,
                ReceiverStackInterface $stack
            ): iterable {
                yield from [];
            }

            public function supports(): string
            {
                return DatasetEntityContract::class;
            }
        };
        $receiveResult = \iterable_to_array($receiver->receive(
            new TypedDatasetEntityCollection(DatasetEntityContract::class, []),
            $this->createMock(ReceiveContextInterface::class),
            $this->createMock(ReceiverStackInterface::class)
        ));
        static::assertCount(0, $receiveResult);
        static::assertSame($receiver->supports(), DatasetEntityContract::class);
    }

    public function testAttachmentReadingReceiverContract(): void
    {
        $receiver = new class() extends ReceiverContract {
            public function supports(): string
            {
                return FirstEntity::class;
            }
        };
        $decoratingReceiver = new class() extends ReceiverContract {
            public function receive(
                TypedDatasetEntityCollection $entities,
                ReceiveContextInterface $context,
                ReceiverStackInterface $stack
            ): iterable {
                $key = 0;

                foreach ($this->receiveNextForExtends($stack, $entities, $context) as $entity) {
                    yield ++$key => $entity;
                }
            }

            public function supports(): string
            {
                return FirstEntity::class;
            }
        };
        static::assertSame(FirstEntity::class, $receiver->supports());
        static::assertSame(FirstEntity::class, $decoratingReceiver->supports());

        $context = $this->createMock(ReceiveContextInterface::class);
        $entities = new TypedDatasetEntityCollection(FirstEntity::class, [new FirstEntity()]);

        $singleStack = [$receiver];
        $stackResult = \iterable_to_array((new ReceiverStack($singleStack))->next($entities, $context));
        static::assertCount(\count($singleStack), $stackResult);

        $decoratedStack = [$receiver, $decoratingReceiver];
        $stackResult = \iterable_to_array((new ReceiverStack($decoratedStack))->next($entities, $context));
        static::assertCount(\count($decoratedStack), $stackResult);
    }

    public function testBatchRunsEveryEntityAndMarksFailuresAsFailed(): void
    {
        $exception = new \RuntimeException('Run failed');
        $receiver = $this->createRecordingReceiver($exception);
        $failing = $this->createFirstEntity('failing');
        $working = $this->createFirstEntity('working');
        $entities = new TypedDatasetEntityCollection(FirstEntity::class, [$failing, $working]);
        $context = $this->createMock(ReceiveContextInterface::class);
        $context->expects(static::once())
            ->method('markAsFailed')
            ->with($failing, $exception);
        $stack = $this->createMock(ReceiverStackInterface::class);
        $stack->expects(static::once())->method('next')->with($entities, $context)->willReturn([]);

        $received = \iterable_to_array($receiver->receive($entities, $context, $stack), false);

        static::assertSame([$failing, $working], $received);
        static::assertSame(['batch', 'run failing', 'run working'], $receiver->calls);
    }

    public function testUnsupportedEntitiesAreMarkedAsFailed(): void
    {
        $receiver = $this->createRecordingReceiver(new \RuntimeException());
        $first = new SecondEntity();
        $second = new SecondEntity();
        $entities = new TypedDatasetEntityCollection(SecondEntity::class, [$first, $second]);
        $failed = [];
        $context = $this->createMock(ReceiveContextInterface::class);
        $context->expects(static::exactly(2))
            ->method('markAsFailed')
            ->willReturnCallback(static function (DatasetEntityContract $entity, \Throwable $throwable) use (&$failed): void {
                static::assertInstanceOf(UnsupportedDatasetEntityException::class, $throwable);
                $failed[] = $entity;
            });
        $stack = $this->createMock(ReceiverStackInterface::class);
        $stack->method('next')->willReturn([]);

        static::assertSame([], \iterable_to_array($receiver->receive($entities, $context, $stack)));
        static::assertSame([$first, $second], $failed);
        static::assertSame([], $receiver->calls);
    }

    public function testReceiveNextForExtendsRunsTheResultsOfTheNextReceiver(): void
    {
        $exception = new \RuntimeException('Run failed');
        $receiver = $this->createRecordingReceiver($exception, true);
        $failing = $this->createFirstEntity('failing');
        $working = $this->createFirstEntity('working');
        $entities = new TypedDatasetEntityCollection(FirstEntity::class, [$failing, $working]);
        $context = $this->createMock(ReceiveContextInterface::class);
        $context->expects(static::once())
            ->method('markAsFailed')
            ->with($failing, $exception);
        $stack = $this->createMock(ReceiverStackInterface::class);
        $stack->expects(static::once())
            ->method('next')
            ->with($entities, $context)
            ->willReturnCallback(static function (TypedDatasetEntityCollection $entities): iterable {
                yield from $entities;
            });

        $received = \iterable_to_array($receiver->receive($entities, $context, $stack), false);

        static::assertSame([$failing, $working], $received);
        static::assertSame(['run failing', 'run working'], $receiver->calls);
    }

    public function testReceiveNextForExtendsMarksUnsupportedEntitiesAsFailed(): void
    {
        $receiver = $this->createRecordingReceiver(new \RuntimeException(), true);
        $first = new SecondEntity();
        $second = new SecondEntity();
        $entities = new TypedDatasetEntityCollection(SecondEntity::class, [$first, $second]);
        $failed = [];
        $context = $this->createMock(ReceiveContextInterface::class);
        $context->expects(static::exactly(2))
            ->method('markAsFailed')
            ->willReturnCallback(static function (DatasetEntityContract $entity, \Throwable $throwable) use (&$failed): void {
                static::assertInstanceOf(UnsupportedDatasetEntityException::class, $throwable);
                $failed[] = $entity;
            });
        $stack = $this->createMock(ReceiverStackInterface::class);
        $stack->expects(static::never())->method('next');

        static::assertSame([], \iterable_to_array($receiver->receive($entities, $context, $stack)));
        static::assertSame([$first, $second], $failed);
        static::assertSame([], $receiver->calls);
    }

    private function createRecordingReceiver(\Throwable $exception, bool $extendsNext = false): ReceiverContract
    {
        return new class($exception, $extendsNext) extends ReceiverContract {
            /**
             * @var string[]
             */
            public array $calls = [];

            private \Throwable $exception;

            private bool $extendsNext;

            public function __construct(\Throwable $exception, bool $extendsNext)
            {
                $this->exception = $exception;
                $this->extendsNext = $extendsNext;
            }

            public function receive(
                TypedDatasetEntityCollection $entities,
                ReceiveContextInterface $context,
                ReceiverStackInterface $stack
            ): iterable {
                if ($this->extendsNext) {
                    return $this->receiveNextForExtends($stack, $entities, $context);
                }

                return parent::receive($entities, $context, $stack);
            }

            public function supports(): string
            {
                return FirstEntity::class;
            }

            protected function batch(TypedDatasetEntityCollection $entities, ReceiveContextInterface $context): void
            {
                $this->calls[] = 'batch';

                parent::batch($entities, $context);
            }

            protected function run(DatasetEntityContract $entity, ReceiveContextInterface $context): void
            {
                $this->calls[] = 'run ' . $entity->getPrimaryKey();

                parent::run($entity, $context);

                if ($entity->getPrimaryKey() === 'failing') {
                    throw $this->exception;
                }
            }
        };
    }

    private function createFirstEntity(string $primaryKey): FirstEntity
    {
        $entity = new FirstEntity();
        $entity->setPrimaryKey($primaryKey);

        return $entity;
    }
}
