<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Exploration;

use Heptacom\HeptaConnect\Core\Component\LogMessage;
use Heptacom\HeptaConnect\Core\Exploration\Contract\ExplorationActorInterface;
use Heptacom\HeptaConnect\Core\Exploration\Contract\ExploreContextFactoryInterface;
use Heptacom\HeptaConnect\Core\Exploration\Contract\ExplorerStackBuilderFactoryInterface;
use Heptacom\HeptaConnect\Core\Exploration\Contract\ExplorerStackBuilderInterface;
use Heptacom\HeptaConnect\Core\Exploration\Exception\NoExplorerForEntityTypesException;
use Heptacom\HeptaConnect\Core\Exploration\ExploreService;
use Heptacom\HeptaConnect\Core\Job\Contract\JobDispatcherContract;
use Heptacom\HeptaConnect\Core\Job\JobCollection;
use Heptacom\HeptaConnect\Core\Job\Type\Exploration;
use Heptacom\HeptaConnect\Core\Portal\FlowComponentRegistry;
use Heptacom\HeptaConnect\Core\Portal\PortalStackServiceContainerFactory;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExploreContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExplorerContract;
use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExplorerStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Exploration\ExplorerCollection;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\FirstEntity;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\SecondEntity;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Component\LogMessage
 * @covers \Heptacom\HeptaConnect\Core\Exploration\Exception\NoExplorerForEntityTypesException
 * @covers \Heptacom\HeptaConnect\Core\Exploration\ExploreService
 * @covers \Heptacom\HeptaConnect\Core\Job\Contract\JobContract
 * @covers \Heptacom\HeptaConnect\Core\Job\JobCollection
 * @covers \Heptacom\HeptaConnect\Core\Job\Type\AbstractJobType
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Exploration\ExplorerCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct
 */
final class ExploreServiceTest extends TestCase
{
    private PortalNodeKeyInterface $portalNodeKey;

    protected function setUp(): void
    {
        parent::setUp();

        $this->portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
    }

    /**
     * @dataProvider provideRequestedTypes
     */
    public function testExplorationJobsAreDispatchedPerSupportedType(?array $requestedTypes, array $expectedTypes): void
    {
        $dispatched = [];
        $jobDispatcher = $this->createMock(JobDispatcherContract::class);
        $jobDispatcher->expects(static::once())
            ->method('dispatch')
            ->willReturnCallback(static function (JobCollection $jobs) use (&$dispatched): void {
                foreach ($jobs as $job) {
                    $dispatched[] = [
                        \get_class($job),
                        $job->getMappingComponent()->getPortalNodeKey(),
                        $job->getMappingComponent()->getEntityType(),
                        $job->getMappingComponent()->getExternalId(),
                    ];
                }
            });

        $service = $this->createService(
            $this->createMock(ExploreContextFactoryInterface::class),
            $this->createMock(ExplorationActorInterface::class),
            $this->createMock(ExplorerStackBuilderFactoryInterface::class),
            $this->createMock(LoggerInterface::class),
            $jobDispatcher
        );
        $service->dispatchExploreJob($this->portalNodeKey, $requestedTypes);

        static::assertSame(\array_map(fn (string $type): array => [
            Exploration::class,
            $this->portalNodeKey,
            $type,
            $type . '_NO_ID',
        ], $expectedTypes), $dispatched);
    }

    /**
     * @dataProvider provideRequestedTypes
     */
    public function testExplorationIsPerformedPerSupportedType(?array $requestedTypes, array $expectedTypes): void
    {
        $context = $this->createMock(ExploreContextInterface::class);
        $contextFactory = $this->createMock(ExploreContextFactoryInterface::class);
        $contextFactory->expects(static::once())->method('factory')->with($this->portalNodeKey)->willReturn($context);

        $stacks = [];
        $stackBuilderFactory = $this->createMock(ExplorerStackBuilderFactoryInterface::class);
        $stackBuilderFactory->expects(static::exactly(\count($expectedTypes)))
            ->method('createExplorerStackBuilder')
            ->willReturnCallback(function (PortalNodeKeyInterface $portalNodeKey, string $type) use (&$stacks): ExplorerStackBuilderInterface {
                static::assertSame($this->portalNodeKey, $portalNodeKey);
                $stacks[$type] = $this->createMock(ExplorerStackInterface::class);

                return $this->createStackBuilder($type === SecondEntity::class ? null : $stacks[$type]);
            });

        $explored = [];
        $explorationActor = $this->createMock(ExplorationActorInterface::class);
        $explorationActor->method('performExploration')->willReturnCallback(
            static function (string $type, ExplorerStackInterface $stack, ExploreContextInterface $exploreContext) use (&$explored, &$stacks, $context): void {
                static::assertSame($stacks[$type], $stack);
                static::assertSame($context, $exploreContext);
                $explored[] = $type;
            }
        );

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(\in_array(SecondEntity::class, $expectedTypes, true) ? static::once() : static::never())
            ->method('critical')
            ->with(LogMessage::EXPLORE_NO_EXPLORER_FOR_TYPE(), ['type' => SecondEntity::class]);

        $service = $this->createService(
            $contextFactory,
            $explorationActor,
            $stackBuilderFactory,
            $logger,
            $this->createMock(JobDispatcherContract::class)
        );
        $exception = null;

        try {
            $service->explore($this->portalNodeKey, $requestedTypes);
        } catch (NoExplorerForEntityTypesException $caught) {
            $exception = $caught;
        }

        static::assertSame(\array_values(\array_diff($expectedTypes, [SecondEntity::class])), $explored);

        if (\in_array(SecondEntity::class, $expectedTypes, true)) {
            static::assertInstanceOf(NoExplorerForEntityTypesException::class, $exception);
            static::assertSame([SecondEntity::class], $exception->getEntityTypes());
            static::assertSame($this->portalNodeKey, $exception->getPortalNodeKey());
            static::assertSame(1795775343, $exception->getCode());
        } else {
            static::assertNull($exception);
        }
    }

    public function testRequestedTypesWithoutExplorerAreReportedAfterTheOthersAreExplored(): void
    {
        $unknownType = \get_class(new class() extends DatasetEntityContract {
        });
        $stack = $this->createMock(ExplorerStackInterface::class);
        $stackBuilderFactory = $this->createMock(ExplorerStackBuilderFactoryInterface::class);
        $stackBuilderFactory->method('createExplorerStackBuilder')->willReturn($this->createStackBuilder($stack));

        $explored = [];
        $explorationActor = $this->createMock(ExplorationActorInterface::class);
        $explorationActor->method('performExploration')->willReturnCallback(
            static function (string $type) use (&$explored): void {
                $explored[] = $type;
            }
        );

        $service = $this->createService(
            $this->createMock(ExploreContextFactoryInterface::class),
            $explorationActor,
            $stackBuilderFactory,
            $this->createMock(LoggerInterface::class),
            $this->createMock(JobDispatcherContract::class)
        );

        try {
            $service->explore($this->portalNodeKey, [FirstEntity::class, $unknownType, $unknownType]);
            static::fail('The type without explorer is expected to be reported');
        } catch (NoExplorerForEntityTypesException $exception) {
            static::assertSame([$unknownType], $exception->getEntityTypes());
            static::assertSame('The portal node has no explorer for the entity types ' . $unknownType, $exception->getMessage());
        }

        static::assertSame([FirstEntity::class], $explored);
    }

    public static function provideRequestedTypes(): iterable
    {
        yield 'all types' => [null, [FooBarEntity::class, SecondEntity::class, FirstEntity::class]];
        yield 'some types' => [[FirstEntity::class, SecondEntity::class], [SecondEntity::class, FirstEntity::class]];
        yield 'no types' => [[], []];
    }

    private function createService(
        ExploreContextFactoryInterface $contextFactory,
        ExplorationActorInterface $explorationActor,
        ExplorerStackBuilderFactoryInterface $stackBuilderFactory,
        LoggerInterface $logger,
        JobDispatcherContract $jobDispatcher
    ): ExploreService {
        $registry = $this->createMock(FlowComponentRegistry::class);
        $registry->method('getExplorers')->willReturn(new ExplorerCollection([
            $this->createExplorer(FooBarEntity::class),
            $this->createExplorer(SecondEntity::class),
            $this->createExplorer(FooBarEntity::class),
            $this->createExplorer(FirstEntity::class),
        ]));
        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->with(FlowComponentRegistry::class)->willReturn($registry);
        $containerFactory = $this->createMock(PortalStackServiceContainerFactory::class);
        $containerFactory->method('create')->with($this->portalNodeKey)->willReturn($container);

        return new ExploreService(
            $contextFactory,
            $explorationActor,
            $stackBuilderFactory,
            $containerFactory,
            $logger,
            $jobDispatcher
        );
    }

    private function createExplorer(string $type): ExplorerContract
    {
        $explorer = $this->createMock(ExplorerContract::class);
        $explorer->method('supports')->willReturn($type);

        return $explorer;
    }

    private function createStackBuilder(?ExplorerStackInterface $stack): ExplorerStackBuilderInterface
    {
        $stackBuilder = $this->createMock(ExplorerStackBuilderInterface::class);
        $stackBuilder->expects(static::once())->method('pushSource')->willReturnSelf();
        $stackBuilder->expects(static::once())->method('pushDecorators')->willReturnSelf();
        $stackBuilder->method('isEmpty')->willReturn(!$stack instanceof ExplorerStackInterface);

        if ($stack instanceof ExplorerStackInterface) {
            $stackBuilder->method('build')->willReturn($stack);
        } else {
            $stackBuilder->expects(static::never())->method('build');
        }

        return $stackBuilder;
    }
}
