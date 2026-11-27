<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Portal;

use Heptacom\HeptaConnect\Core\Portal\FlowComponentRegistry;
use Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass\EarlyPackage;
use Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass\LatePackage;
use Heptacom\HeptaConnect\Portal\Base\Builder\FlowComponent;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterContract;
use Heptacom\HeptaConnect\Portal\Base\Emission\EmitterCollection;
use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExplorerContract;
use Heptacom\HeptaConnect\Portal\Base\Exploration\ExplorerCollection;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\PackageCollection;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiverContract;
use Heptacom\HeptaConnect\Portal\Base\Reception\ReceiverCollection;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterContract;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\StatusReporterCollection;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\FirstEntity;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\SecondEntity;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerContract;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerCollection;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Portal\FlowComponentRegistry
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Builder\EmitterBuilder
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Builder\ExplorerBuilder
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Builder\HttpHandlerBuilder
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Builder\ReceiverBuilder
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Builder\StatusReporterBuilder
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\Emitter
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\Explorer
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\HttpHandler
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\Receiver
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\StatusReporter
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\FlowComponent
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Support\BuilderPriorityTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Support\TokenPriorityTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\EmitterToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\ExplorerToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\HttpHandlerToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\ReceiverToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\StatusReporterToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\EmitterCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Exploration\ExplorerCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PackageContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\PackageCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Reception\ReceiverCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\StatusReporting\StatusReporterCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerCollection
 */
final class FlowComponentRegistryTest extends TestCase
{
    private const FLOW_COMPONENTS_FILE = __DIR__ . '/../Fixture/_files/flow-component-registry/flow-components.php';

    /**
     * @var array<string, object>
     */
    private array $given = [];

    public function testFlowComponentsOfFilesAreSortedByPriorityBetweenTheGivenOnes(): void
    {
        $registry = $this->createRegistry([
            LatePackage::class => [self::FLOW_COMPONENTS_FILE],
            EarlyPackage::class => [],
        ]);

        // tokens registered outside the files must not end up in the registry
        FlowComponent::explorer('leftover');

        static::assertSame([
            'given -100',
            SecondEntity::class,
            'given 10',
            'given 100',
            FirstEntity::class,
        ], $this->describe($registry->getExplorers(), static fn (ExplorerContract $explorer): string => $explorer->supports()));
        static::assertSame([
            'given -100',
            SecondEntity::class,
            'given 10',
            'given 100',
            FirstEntity::class,
        ], $this->describe($registry->getEmitters(), static fn (EmitterContract $emitter): string => $emitter->supports()));
        static::assertSame([
            'given -100',
            SecondEntity::class,
            'given 10',
            'given 100',
            FirstEntity::class,
        ], $this->describe($registry->getReceivers(), static fn (ReceiverContract $receiver): string => $receiver->supports()));
        static::assertSame([
            'given -100',
            'file-prioritized',
            'given 10',
            'given 100',
            'file-default',
        ], $this->describe($registry->getStatusReporters(), static fn (StatusReporterContract $statusReporter): string => $statusReporter->supportsTopic()));
        static::assertSame([
            'given -100',
            'file/prioritized',
            'given 10',
            'given 100',
            'file/default',
        ], $this->describe($registry->getWebHttpHandlers(), static fn (HttpHandlerContract $httpHandler): string => $httpHandler->getPath()));
    }

    public function testFlowComponentsAreOnlyLoadedOnce(): void
    {
        $registry = $this->createRegistry([
            LatePackage::class => [self::FLOW_COMPONENTS_FILE],
        ]);

        $explorers = $registry->getExplorers();

        static::assertCount(5, $explorers);
        static::assertSame($explorers->asArray(), $registry->getExplorers()->asArray());
        static::assertCount(5, $registry->getEmitters());
        static::assertCount(5, $registry->getReceivers());
        static::assertCount(5, $registry->getStatusReporters());
        static::assertCount(5, $registry->getWebHttpHandlers());
    }

    /**
     * @dataProvider provideGetters
     */
    public function testEveryGetterLoadsTheFlowComponents(string $getter): void
    {
        $registry = $this->createRegistry([
            LatePackage::class => [self::FLOW_COMPONENTS_FILE],
        ]);

        static::assertCount(5, $registry->{$getter}());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public function provideGetters(): iterable
    {
        yield 'explorers' => ['getExplorers'];
        yield 'emitters' => ['getEmitters'];
        yield 'receivers' => ['getReceivers'];
        yield 'status reporters' => ['getStatusReporters'];
        yield 'web http handlers' => ['getWebHttpHandlers'];
    }

    public function testSourcesWithoutFilesNeedNoPackage(): void
    {
        $registry = $this->createRegistry([
            __NAMESPACE__ . '\\UnknownPackage' => [],
        ]);

        static::assertSame([
            'given -100',
            'given 10',
            'given 100',
        ], $this->describe($registry->getExplorers(), static fn (ExplorerContract $explorer): string => $explorer->supports()));
    }

    public function testFilesOfAnUnknownPackageAreRejected(): void
    {
        $registry = $this->createRegistry([
            __NAMESPACE__ . '\\UnknownPackage' => [self::FLOW_COMPONENTS_FILE],
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionCode(1693695453);
        $this->expectExceptionMessage('Unable to find source package "' . __NAMESPACE__ . '\\UnknownPackage" in built packages.');

        $registry->getEmitters();
    }

    public function testOrderedSourcesOnlyContainThePortal(): void
    {
        static::assertSame([PortalContract::class], $this->createRegistry([])->getOrderedSources());
    }

    /**
     * @param array<class-string, string[]> $flowBuilderFiles
     */
    private function createRegistry(array $flowBuilderFiles): FlowComponentRegistry
    {
        $this->given = [];
        $sourced = [];

        foreach ([
            'explorer' => [ExplorerContract::class, ExplorerCollection::class],
            'emitter' => [EmitterContract::class, EmitterCollection::class],
            'receiver' => [ReceiverContract::class, ReceiverCollection::class],
            'status-reporter' => [StatusReporterContract::class, StatusReporterCollection::class],
            'http-handler' => [HttpHandlerContract::class, HttpHandlerCollection::class],
        ] as $type => [$contract, $collectionClass]) {
            foreach ([10, 100, -100] as $priority) {
                $flowComponent = $this->createMock($contract);
                $this->given['given ' . $priority . ' ' . $type] = $flowComponent;
                $sourced[$type][$priority] = new $collectionClass([$flowComponent]);
            }
        }

        return new FlowComponentRegistry(
            new PackageCollection([new EarlyPackage(), new LatePackage()]),
            $sourced['explorer'],
            $sourced['emitter'],
            $sourced['receiver'],
            $sourced['status-reporter'],
            $sourced['http-handler'],
            $flowBuilderFiles
        );
    }

    /**
     * Names the given flow components by their label and the others by their identifier.
     *
     * @return string[]
     */
    private function describe(iterable $flowComponents, callable $identify): array
    {
        $result = [];

        foreach ($flowComponents as $flowComponent) {
            $label = \array_search($flowComponent, $this->given, true);
            $result[] = \is_string($label) ? \implode(' ', \array_slice(\explode(' ', $label), 0, 2)) : $identify($flowComponent);
        }

        return $result;
    }
}
