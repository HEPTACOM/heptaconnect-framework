<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Portal\ServiceContainerCompilerPass;

use Heptacom\HeptaConnect\Core\Portal\FlowComponentRegistry;
use Heptacom\HeptaConnect\Core\Portal\PortalStackServiceContainerBuilder;
use Heptacom\HeptaConnect\Core\Portal\ServiceContainerCompilerPass\BuildDefinitionForFlowComponentRegistryCompilerPass;
use Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass\EarlyPackage;
use Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass\LatePackage;
use Heptacom\HeptaConnect\Portal\Base\Emission\EmitterCollection;
use Heptacom\HeptaConnect\Portal\Base\Exploration\ExplorerCollection;
use Heptacom\HeptaConnect\Portal\Base\Portal\PackageCollection;
use Heptacom\HeptaConnect\Portal\Base\Reception\ReceiverCollection;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\StatusReporterCollection;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerCollection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * @covers \Heptacom\HeptaConnect\Core\Portal\ServiceContainerCompilerPass\BuildDefinitionForFlowComponentRegistryCompilerPass
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PackageContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\PackageCollection
 */
final class BuildDefinitionForFlowComponentRegistryCompilerPassTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // tags without priority or source must not be read in a way that raises a notice
        $this->iniSet('error_reporting', (string) \E_ALL);
    }

    public function testFlowComponentsAreGroupedByAscendingPriority(): void
    {
        $tag = PortalStackServiceContainerBuilder::EXPLORER_SOURCE_TAG;
        $container = $this->createContainer();
        $this->addTaggedService($container, 'explorer.prioritized', $tag, [
            'source' => EarlyPackage::class,
            'priority' => 10,
        ]);
        $this->addTaggedService($container, 'explorer.early', $tag, ['source' => EarlyPackage::class]);
        $this->addTaggedService($container, 'explorer.late', $tag, ['source' => LatePackage::class]);
        $this->addTaggedService($container, 'explorer.zero', $tag, ['priority' => 0]);
        $this->addTaggedService($container, 'explorer.prioritized-too', $tag, [
            'source' => LatePackage::class,
            'priority' => 10,
        ]);

        $this->process($container, ['flow-builder-files']);

        $definition = $container->getDefinition(FlowComponentRegistry::class);

        static::assertSame(FlowComponentRegistry::class, $definition->getClass());

        $arguments = $definition->getArguments();

        static::assertCount(7, $arguments);
        static::assertInstanceOf(Reference::class, $arguments[0]);
        static::assertSame(PackageCollection::class, (string) $arguments[0]);
        static::assertSame([
            -100 => ['explorer.early'],
            0 => ['explorer.zero'],
            10 => ['explorer.prioritized', 'explorer.prioritized-too'],
            100 => ['explorer.late'],
        ], self::getGroupedServiceIds(ExplorerCollection::class, $arguments[1]));
        static::assertSame([], $arguments[2]);
        static::assertSame([], $arguments[3]);
        static::assertSame([], $arguments[4]);
        static::assertSame([], $arguments[5]);
        static::assertSame(['flow-builder-files'], $arguments[6]);
    }

    public function testEveryFlowComponentTypeIsGroupedIntoItsCollection(): void
    {
        $container = $this->createContainer();
        $this->addTaggedService($container, 'explorer', PortalStackServiceContainerBuilder::EXPLORER_SOURCE_TAG, ['priority' => 1]);
        $this->addTaggedService($container, 'emitter', PortalStackServiceContainerBuilder::EMITTER_SOURCE_TAG, ['priority' => 2]);
        $this->addTaggedService($container, 'receiver', PortalStackServiceContainerBuilder::RECEIVER_SOURCE_TAG, ['priority' => 3]);
        $this->addTaggedService($container, 'status-reporter', PortalStackServiceContainerBuilder::STATUS_REPORTER_SOURCE_TAG, ['priority' => 4]);
        $this->addTaggedService($container, 'http-handler', PortalStackServiceContainerBuilder::WEB_HTTP_HANDLER_SOURCE_TAG, ['priority' => 5]);

        $this->process($container, []);

        $arguments = $container->getDefinition(FlowComponentRegistry::class)->getArguments();

        static::assertSame([1 => ['explorer']], self::getGroupedServiceIds(ExplorerCollection::class, $arguments[1]));
        static::assertSame([2 => ['emitter']], self::getGroupedServiceIds(EmitterCollection::class, $arguments[2]));
        static::assertSame([3 => ['receiver']], self::getGroupedServiceIds(ReceiverCollection::class, $arguments[3]));
        static::assertSame([4 => ['status-reporter']], self::getGroupedServiceIds(StatusReporterCollection::class, $arguments[4]));
        static::assertSame([5 => ['http-handler']], self::getGroupedServiceIds(HttpHandlerCollection::class, $arguments[5]));
        static::assertSame([], $arguments[6]);
    }

    public function testFlowComponentWithoutPriorityAndSourceIsRejected(): void
    {
        $tag = PortalStackServiceContainerBuilder::EMITTER_SOURCE_TAG;
        $container = $this->createContainer();
        $this->addTaggedService($container, 'emitter.without-source', $tag, []);

        $this->expectException(\Exception::class);
        $this->expectExceptionCode(1693671570);
        $this->expectExceptionMessage('Tag "' . $tag . '" of service "emitter.without-source" is missing "source" attribute.');

        $this->process($container, []);
    }

    public function testFlowComponentFromAnUnknownSourceIsRejected(): void
    {
        $container = $this->createContainer();
        $this->addTaggedService($container, 'receiver.unknown-source', PortalStackServiceContainerBuilder::RECEIVER_SOURCE_TAG, [
            'source' => \ArrayObject::class,
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionCode(1693698154);
        $this->expectExceptionMessage('Unable to find source package "ArrayObject" in built packages.');

        $this->process($container, []);
    }

    private function createContainer(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->set(PackageCollection::class, new PackageCollection([
            new LatePackage(),
            new EarlyPackage(),
        ]));

        return $container;
    }

    private function addTaggedService(ContainerBuilder $container, string $id, string $tag, array $attributes): void
    {
        $container->setDefinition($id, (new Definition(\ArrayObject::class))->addTag($tag, $attributes));
    }

    private function process(ContainerBuilder $container, array $flowBuilderFiles): void
    {
        (new BuildDefinitionForFlowComponentRegistryCompilerPass($flowBuilderFiles))->process($container);
    }

    /**
     * @return array<int, string[]>
     */
    private static function getGroupedServiceIds(string $collectionClass, array $groups): array
    {
        return \array_map(static function (Definition $group) use ($collectionClass): array {
            static::assertSame($collectionClass, $group->getClass());
            static::assertCount(1, $group->getArguments());

            return \array_map('strval', $group->getArgument(0));
        }, $groups);
    }
}
