<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Exploration;

use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Dataset\Base\Contract\PrimaryKeyAwareInterface;
use Heptacom\HeptaConnect\Dataset\Base\Support\PrimaryKeyTrait;
use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExploreContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExplorerContract;
use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExplorerStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Exploration\ExplorerStack;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\FirstEntity;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\AttachmentCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\PrimaryKeyTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExplorerContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Exploration\ExplorerStack
 */
final class ContractTest extends TestCase
{
    public function testExtendingExplorerContract(): void
    {
        $explorer = new class() extends ExplorerContract {
            public function explore(ExploreContextInterface $context, ExplorerStackInterface $stack): iterable
            {
                yield from [];
            }

            public function supports(): string
            {
                return FirstEntity::class;
            }
        };
        static::assertEquals(FirstEntity::class, $explorer->supports());
        $exploreResult = \iterable_to_array($explorer->explore(
            $this->createMock(ExploreContextInterface::class),
            $this->createMock(ExplorerStackInterface::class)
        ));
        static::assertCount(0, $exploreResult);
    }

    public function testSkippingExplorerContract(): void
    {
        $explorer = new class() extends ExplorerContract {
            protected function run(ExploreContextInterface $context): iterable
            {
                yield 'good';
                yield 'bad';
            }

            public function supports(): string
            {
                return FirstEntity::class;
            }
        };
        $decoratingExplorer = new class() extends ExplorerContract {
            public function supports(): string
            {
                return FirstEntity::class;
            }

            protected function isAllowed(string $externalId, ?DatasetEntityContract $entity, ExploreContextInterface $context): bool
            {
                return $externalId === 'good';
            }
        };
        static::assertEquals(FirstEntity::class, $explorer->supports());
        static::assertEquals(FirstEntity::class, $decoratingExplorer->supports());

        $context = $this->createMock(ExploreContextInterface::class);

        $exploreResult = \iterable_to_array((new ExplorerStack([$decoratingExplorer, $explorer]))->next($context));
        static::assertCount(1, $exploreResult);
        $exploreResult = \iterable_to_array((new ExplorerStack([$explorer]))->next($context));
        static::assertCount(2, $exploreResult);
    }

    public function testExploreCurrentKeepsKeysAndStopsAtUnsupportedValues(): void
    {
        $explorer = new class() extends ExplorerContract {
            public function supports(): string
            {
                return FirstEntity::class;
            }

            protected function run(ExploreContextInterface $context): iterable
            {
                yield 'first' => 'a';
                yield 'second' => null;
                yield 'third' => 'b';
            }
        };
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('critical')
            ->with('FlowComponent explorer encountered exception in exploreCurrent(): ');

        static::assertSame(['first' => 'a'], \iterable_to_array($explorer->explore(
            $this->createExploreContext($logger),
            $this->createExplorerStack([])
        )));
    }

    public function testExploreNextKeepsKeysAndStopsAtUnsupportedValues(): void
    {
        $explorer = new class() extends ExplorerContract {
            public function supports(): string
            {
                return FirstEntity::class;
            }
        };
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('critical')
            ->with('FlowComponent explorer encountered exception in exploreNext(): ');

        static::assertSame(['first' => 'a', 'second' => 42], \iterable_to_array($explorer->explore(
            $this->createExploreContext($logger),
            $this->createExplorerStack([
                'first' => 'a',
                'second' => 42,
                'third' => 1.5,
                'fourth' => 'b',
            ])
        )));
    }

    public function testExploreNextChecksAllowanceByPrimaryKey(): void
    {
        $explorer = new class() extends ExplorerContract {
            /**
             * @var array[]
             */
            public array $checks = [];

            public function supports(): string
            {
                return FirstEntity::class;
            }

            protected function isAllowed(string $externalId, ?DatasetEntityContract $entity, ExploreContextInterface $context): bool
            {
                $this->checks[] = [$externalId, $entity];

                return $externalId !== 'denied' && parent::isAllowed($externalId, $entity, $context);
            }
        };
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::never())->method('critical');
        $allowed = new FirstEntity();
        $allowed->setPrimaryKey('allowed');
        $denied = new FirstEntity();
        $denied->setPrimaryKey('denied');
        $withoutPrimaryKey = new FirstEntity();

        $explored = \iterable_to_array($explorer->explore($this->createExploreContext($logger), $this->createExplorerStack([
            $allowed,
            $denied,
            $withoutPrimaryKey,
            'denied',
            7,
        ])), false);

        static::assertSame([$allowed, 7], $explored);
        static::assertSame([
            ['allowed', $allowed],
            ['denied', $denied],
            ['denied', null],
            ['7', null],
        ], $explorer->checks);
    }

    public function testExploreNextOnlyChecksAllowanceOfDatasetEntities(): void
    {
        $explorer = new class() extends ExplorerContract {
            public function supports(): string
            {
                return PrimaryKeyAwareInterface::class;
            }
        };
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::never())->method('critical');
        $primaryKeyAware = new class() implements PrimaryKeyAwareInterface {
            use PrimaryKeyTrait;
        };
        $primaryKeyAware->setPrimaryKey('no-entity');

        static::assertSame(['after' => 'a'], \iterable_to_array($explorer->explore(
            $this->createExploreContext($logger),
            $this->createExplorerStack([
                'before' => $primaryKeyAware,
                'after' => 'a',
            ])
        )));
    }

    /**
     * @return ExploreContextInterface&MockObject
     */
    private function createExploreContext(LoggerInterface $logger): ExploreContextInterface
    {
        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->willReturnCallback(
            static fn (string $id) => $id === LoggerInterface::class ? $logger : null
        );
        $context = $this->createMock(ExploreContextInterface::class);
        $context->method('getContainer')->willReturn($container);

        return $context;
    }

    private function createExplorerStack(array $explored): ExplorerStackInterface
    {
        $stack = $this->createMock(ExplorerStackInterface::class);
        $stack->method('next')->willReturn($explored);

        return $stack;
    }
}
