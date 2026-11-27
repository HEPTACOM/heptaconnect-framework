<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Emission;

use Heptacom\HeptaConnect\Dataset\Base\Contract\AttachableInterface;
use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Dataset\Base\DatasetEntityCollection;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterContract;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Emission\EmitterStack;
use Heptacom\HeptaConnect\Portal\Base\Portal\Exception\UnsupportedDatasetEntityException;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\FirstEntity;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\SecondEntity;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\AttachmentCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\DatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\EmitterCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\EmitterStack
 */
final class ContractTest extends TestCase
{
    public function testExtendingEmitterContract(): void
    {
        $emitter = new class() extends EmitterContract {
            public function emit(iterable $externalIds, EmitContextInterface $context, EmitterStackInterface $stack): iterable
            {
                yield from [];
            }

            public function supports(): string
            {
                return DatasetEntityContract::class;
            }
        };
        static::assertSame(DatasetEntityContract::class, $emitter->supports());
        $emitResult = \iterable_to_array($emitter->emit(
            [],
            $this->createMock(EmitContextInterface::class),
            $this->createMock(EmitterStackInterface::class)
        ));
        static::assertCount(0, $emitResult);
    }

    public function testAttachingEmitterContract(): void
    {
        $emitter = new class() extends EmitterContract {
            protected function run(string $externalId, EmitContextInterface $context): ?DatasetEntityContract
            {
                $good = new FirstEntity();
                $good->setPrimaryKey('good');

                return $good;
            }

            public function supports(): string
            {
                return FirstEntity::class;
            }
        };
        $decoratingEmitter = new class() extends EmitterContract {
            protected function extend(DatasetEntityContract $entity, EmitContextInterface $context): DatasetEntityContract
            {
                $entity->attach(new class() implements AttachableInterface {
                });

                return $entity;
            }

            public function supports(): string
            {
                return FirstEntity::class;
            }
        };
        static::assertSame(FirstEntity::class, $emitter->supports());
        static::assertSame(FirstEntity::class, $decoratingEmitter->supports());

        $context = $this->createMock(EmitContextInterface::class);
        $container = $this->createMock(ContainerInterface::class);
        $logger = $this->createMock(LoggerInterface::class);
        $externalIds = ['good'];

        $container->method('get')->willReturn($logger);

        $emitted = new DatasetEntityCollection((new EmitterStack([$emitter], $emitter->supports()))->next($externalIds, $context));
        $decoratedEmitted = new DatasetEntityCollection(
            (new EmitterStack([$decoratingEmitter, $emitter], $emitter->supports()))
                ->next($externalIds, $context)
        );

        static::assertCount(1, $emitted);
        static::assertCount(0, $emitted->first()->getAttachments());
        static::assertCount(1, $decoratedEmitted);
        static::assertCount(1, $decoratedEmitted->first()->getAttachments());
    }

    public function testRunMethodExtensionWhenImplemented(): void
    {
        $emitter = new class() extends EmitterContract {
            protected function run(string $externalId, EmitContextInterface $context): ?DatasetEntityContract
            {
                return null;
            }

            public function supports(): string
            {
                return FirstEntity::class;
            }
        };

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())->method('error');

        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->willReturnCallback(function (string $id) use ($logger) {
            switch ($id) {
                case LoggerInterface::class:
                    return $logger;
            }

            return null;
        });

        $context = $this->createMock(EmitContextInterface::class);
        $context->method('getContainer')->willReturn($container);

        $externalIds = ['foo'];

        \iterable_to_array((new EmitterStack([$emitter], $emitter->supports()))->next($externalIds, $context));
    }

    public function testRunMethodExtensionWhenNotImplemented(): void
    {
        $emitter = new class() extends EmitterContract {
            public function supports(): string
            {
                return FirstEntity::class;
            }
        };

        $context = $this->createMock(EmitContextInterface::class);
        $context->expects(static::never())->method('markAsFailed');
        $externalIds = ['foo'];

        \iterable_to_array((new EmitterStack([$emitter], $emitter->supports()))->next($externalIds, $context));
    }

    public function testEmitCurrentLogsAndSkipsEmptyExternalIds(): void
    {
        $emitter = new class() extends EmitterContract {
            public function supports(): string
            {
                return FirstEntity::class;
            }
        };
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('error')
            ->with(\sprintf('Empty primary key was passed to emitter "%s". Skipping.', \get_class($emitter)));
        $context = $this->createEmitContext($logger, false);
        $context->expects(static::never())->method('markAsFailed');

        static::assertSame([], \iterable_to_array($emitter->emit(['a', null], $context, $this->createEmitterStack([]))));
    }

    public function testEmitCurrentKeepsFilteringLazyExternalIdsAfterSkippedEntities(): void
    {
        $emitter = new class() extends EmitterContract {
            public function emit(iterable $externalIds, EmitContextInterface $context, EmitterStackInterface $stack): iterable
            {
                return $this->emitCurrent(new \ArrayIterator(\iterable_to_array($externalIds)), $context);
            }

            public function supports(): string
            {
                return FirstEntity::class;
            }
        };
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('error')
            ->with(\sprintf('Empty primary key was passed to emitter "%s". Skipping.', \get_class($emitter)));
        $context = $this->createEmitContext($logger, false);

        static::assertSame([], \iterable_to_array($emitter->emit(['a', null], $context, $this->createEmitterStack([]))));
    }

    public function testEmitCurrentLogsUnsupportedEntities(): void
    {
        $emitter = new class() extends EmitterContract {
            public function supports(): string
            {
                return FirstEntity::class;
            }

            protected function run(string $externalId, EmitContextInterface $context): ?DatasetEntityContract
            {
                $entity = new SecondEntity();
                $entity->setPrimaryKey($externalId);

                return $entity;
            }
        };
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('error')
            ->with(\sprintf(
                'Emitter "%s" returned object of unsupported type. Expected "%s" but got "%s".',
                \get_class($emitter),
                FirstEntity::class,
                SecondEntity::class
            ));
        $context = $this->createEmitContext($logger, false);

        static::assertSame([], \iterable_to_array($emitter->emit(['a'], $context, $this->createEmitterStack([]))));
    }

    public function testEmitCurrentUsesAnOverriddenBatch(): void
    {
        $emitter = new class() extends EmitterContract {
            public function supports(): string
            {
                return FirstEntity::class;
            }

            protected function batch(iterable $externalIds, EmitContextInterface $context): iterable
            {
                yield from parent::batch($externalIds, $context);

                $entity = new FirstEntity();
                $entity->setPrimaryKey('batch');

                yield $entity;
            }
        };
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('error')
            ->with(\sprintf(
                'Emitter "%s" returned object of unsupported type. Expected "%s" but got "%s".',
                \get_class($emitter),
                FirstEntity::class,
                'null'
            ));
        $context = $this->createEmitContext($logger, false);

        $emitted = \iterable_to_array($emitter->emit(['a'], $context, $this->createEmitterStack([])), false);

        static::assertCount(1, $emitted);
        static::assertSame('batch', $emitted[0]->getPrimaryKey());
    }

    public function testEmitCurrentMarksFailedRunsAsFailed(): void
    {
        $exception = new \RuntimeException('Run failed');
        $emitter = new class($exception) extends EmitterContract {
            private \Throwable $exception;

            public function __construct(\Throwable $exception)
            {
                $this->exception = $exception;
            }

            public function supports(): string
            {
                return FirstEntity::class;
            }

            protected function run(string $externalId, EmitContextInterface $context): ?DatasetEntityContract
            {
                if ($externalId === 'failing') {
                    throw $this->exception;
                }

                $entity = new FirstEntity();
                $entity->setPrimaryKey($externalId);

                return $entity;
            }
        };
        $context = $this->createEmitContext($this->createMock(LoggerInterface::class), false);
        $context->expects(static::once())
            ->method('markAsFailed')
            ->with('failing', FirstEntity::class, $exception);

        $emitted = \iterable_to_array($emitter->emit(['failing', 'working'], $context, $this->createEmitterStack([])), false);

        static::assertCount(1, $emitted);
        static::assertSame('working', $emitted[0]->getPrimaryKey());
    }

    public function testEmitNextKeepsKeysAndSkipsEntitiesWithoutPrimaryKey(): void
    {
        $emitter = new class() extends EmitterContract {
            public function supports(): string
            {
                return FirstEntity::class;
            }
        };
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('error')
            ->with(\sprintf('Emitter "%s" returned an entity with empty primary key. Skipping.', \get_class($emitter)));
        $context = $this->createEmitContext($logger, true);
        $context->expects(static::never())->method('markAsFailed');
        $entity = $this->createFirstEntity('b');

        $emitted = \iterable_to_array($emitter->emit(['a', 'b'], $context, $this->createEmitterStack([
            'without-key' => new FirstEntity(),
            'with-key' => $entity,
        ])));

        static::assertSame(['with-key' => $entity], $emitted);
    }

    public function testEmitNextMarksUnsupportedExtensionsAsFailed(): void
    {
        $emitter = new class() extends EmitterContract {
            public function supports(): string
            {
                return FirstEntity::class;
            }

            protected function extend(DatasetEntityContract $entity, EmitContextInterface $context): DatasetEntityContract
            {
                return $entity->getPrimaryKey() === 'unsupported' ? new SecondEntity() : $entity;
            }
        };
        $context = $this->createEmitContext($this->createMock(LoggerInterface::class), true);
        $context->expects(static::once())
            ->method('markAsFailed')
            ->with('unsupported', FirstEntity::class, static::callback(
                static fn (\Throwable $throwable): bool => $throwable instanceof UnsupportedDatasetEntityException
                    && $throwable->getMessage() === \sprintf(
                        'Emitter "%s" returned object of unsupported type. Expected "%s" but got "%s".',
                        \get_class($emitter),
                        FirstEntity::class,
                        SecondEntity::class
                    )
            ));
        $entity = $this->createFirstEntity('supported');

        $emitted = \iterable_to_array($emitter->emit([], $context, $this->createEmitterStack([
            $this->createFirstEntity('unsupported'),
            $entity,
        ])), false);

        static::assertSame([$entity], $emitted);
    }

    public function testEmitNextMarksFailedExtensionsAsFailed(): void
    {
        $exception = new \RuntimeException('Extension failed');
        $emitter = new class($exception) extends EmitterContract {
            private \Throwable $exception;

            public function __construct(\Throwable $exception)
            {
                $this->exception = $exception;
            }

            public function supports(): string
            {
                return FirstEntity::class;
            }

            protected function extend(DatasetEntityContract $entity, EmitContextInterface $context): DatasetEntityContract
            {
                if ($entity->getPrimaryKey() === 'failing') {
                    throw $this->exception;
                }

                return parent::extend($entity, $context);
            }
        };
        $context = $this->createEmitContext($this->createMock(LoggerInterface::class), true);
        $context->expects(static::once())
            ->method('markAsFailed')
            ->with('failing', FirstEntity::class, $exception);
        $entity = $this->createFirstEntity('working');

        $emitted = \iterable_to_array($emitter->emit([], $context, $this->createEmitterStack([
            $this->createFirstEntity('failing'),
            $entity,
        ])), false);

        static::assertSame([$entity], $emitted);
    }

    public function testSkippingWorksWithoutLogger(): void
    {
        $emitter = new class() extends EmitterContract {
            public function supports(): string
            {
                return FirstEntity::class;
            }

            protected function run(string $externalId, EmitContextInterface $context): ?DatasetEntityContract
            {
                return null;
            }
        };
        $context = $this->createEmitContext(null, false);

        static::assertSame([], \iterable_to_array($emitter->emit(['a', null], $context, $this->createEmitterStack([
            new FirstEntity(),
        ]))));
    }

    /**
     * @return EmitContextInterface&MockObject
     */
    private function createEmitContext(?LoggerInterface $logger, bool $isDirectEmission): EmitContextInterface
    {
        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->willReturnCallback(
            static fn (string $id) => $id === LoggerInterface::class ? $logger : null
        );
        $context = $this->createMock(EmitContextInterface::class);
        $context->method('getContainer')->willReturn($container);
        $context->method('isDirectEmission')->willReturn($isDirectEmission);

        return $context;
    }

    /**
     * @param DatasetEntityContract[] $entities
     */
    private function createEmitterStack(array $entities): EmitterStackInterface
    {
        $stack = $this->createMock(EmitterStackInterface::class);
        $stack->method('next')->willReturn($entities);

        return $stack;
    }

    private function createFirstEntity(string $primaryKey): FirstEntity
    {
        $entity = new FirstEntity();
        $entity->setPrimaryKey($primaryKey);

        return $entity;
    }
}
