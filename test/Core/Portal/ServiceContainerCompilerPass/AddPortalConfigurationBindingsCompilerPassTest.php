<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Portal\ServiceContainerCompilerPass;

use Heptacom\HeptaConnect\Core\Portal\PortalConfiguration;
use Heptacom\HeptaConnect\Core\Portal\PortalStackServiceContainerBuilder;
use Heptacom\HeptaConnect\Core\Portal\ServiceContainerCompilerPass\AddPortalConfigurationBindingsCompilerPass;
use Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass\ConfigurationBoundService;
use Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass\ConfigurationBoundServiceWithoutConstructor;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\ConfigurationContract;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Argument\BoundArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

/**
 * @covers \Heptacom\HeptaConnect\Core\Portal\PortalConfiguration
 * @covers \Heptacom\HeptaConnect\Core\Portal\ServiceContainerCompilerPass\AddPortalConfigurationBindingsCompilerPass
 */
final class AddPortalConfigurationBindingsCompilerPassTest extends TestCase
{
    private const CONFIGURATION = [
        'foo_bar' => [
            'baz-qux' => 'nested value',
        ],
        'count' => 3,
        'rate' => 1.5,
        'flag' => true,
        'list' => ['a'],
        'optional' => 'optional value',
        'object' => 'object value',
        'logger' => 'logger value',
        'iterable' => 'iterable value',
        'untyped' => 'untyped value',
        'call_value' => 'call value',
    ];

    public function testConfigurationValuesBecomeContainerParameters(): void
    {
        $container = new ContainerBuilder();

        $this->process($container);

        static::assertSame('nested value', $container->getParameter('portal_config.foo_bar.baz-qux'));
        static::assertSame(['baz-qux' => 'nested value'], $container->getParameter('portal_config.foo_bar'));
        static::assertSame(3, $container->getParameter('portal_config.count'));
        static::assertSame(1.5, $container->getParameter('portal_config.rate'));
        static::assertTrue($container->getParameter('portal_config.flag'));
        static::assertSame(['a'], $container->getParameter('portal_config.list'));
        static::assertSame('a', $container->getParameter('portal_config.list.0'));
        static::assertSame('call value', $container->getParameter('portal_config.call_value'));
    }

    public function testScalarConfigurationArgumentsOfPortalServicesAreBound(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('untagged', (new Definition(ConfigurationBoundService::class))
            ->setBindings(['$configCount' => new BoundArgument('kept')]));
        $container->setDefinition('tagged', (new Definition(ConfigurationBoundService::class))
            ->addTag(PortalStackServiceContainerBuilder::SERVICE_FROM_A_PORTAL_TAG)
            ->addMethodCall('notExisting', ['value'])
            ->addMethodCall('setConfigCallValue', ['value']));
        $container->setDefinition('tagged.without-constructor', (new Definition(ConfigurationBoundServiceWithoutConstructor::class))
            ->addTag(PortalStackServiceContainerBuilder::SERVICE_FROM_A_PORTAL_TAG)
            ->addMethodCall('setConfigCallValue', ['value']));
        $container->setDefinition('tagged.without-calls', (new Definition(ConfigurationBoundServiceWithoutConstructor::class))
            ->addTag(PortalStackServiceContainerBuilder::SERVICE_FROM_A_PORTAL_TAG));

        $this->process($container);

        static::assertSame([
            '$configCount' => 'kept',
        ], self::getBindingValues($container->getDefinition('untagged')));
        static::assertSame([
            '$configCallValue' => '%portal_config.call_value%',
            '$configCount' => '%portal_config.count%',
            '$configFlag' => '%portal_config.flag%',
            '$configFooBarBazQux' => '%portal_config.foo_bar.baz-qux%',
            '$configList' => '%portal_config.list%',
            '$configOptional' => '%portal_config.optional%',
            '$configRate' => '%portal_config.rate%',
        ], self::getBindingValues($container->getDefinition('tagged')));
        static::assertSame([
            '$configCallValue' => '%portal_config.call_value%',
        ], self::getBindingValues($container->getDefinition('tagged.without-constructor')));
        static::assertSame([], self::getBindingValues($container->getDefinition('tagged.without-calls')));
    }

    public function testPortalServicesWithoutUsableClassAreSkipped(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('tagged.without-class', (new Definition())
            ->addTag(PortalStackServiceContainerBuilder::SERVICE_FROM_A_PORTAL_TAG)
            ->addMethodCall('setConfigCallValue', ['value']));
        $container->setDefinition('tagged.missing-class', (new Definition(__NAMESPACE__ . '\\MissingClass'))
            ->addTag(PortalStackServiceContainerBuilder::SERVICE_FROM_A_PORTAL_TAG)
            ->addMethodCall('setConfigCallValue', ['value']));

        $this->process($container);

        static::assertSame([], self::getBindingValues($container->getDefinition('tagged.without-class')));
        static::assertSame([], self::getBindingValues($container->getDefinition('tagged.missing-class')));
    }

    public function testNothingIsChangedWithoutConfigurationKeys(): void
    {
        $configuration = $this->createMock(ConfigurationContract::class);
        $configuration->method('keys')->willReturn([]);
        $configuration->expects(static::never())->method('get');

        $container = new ContainerBuilder();
        $container->setDefinition('tagged', (new Definition(ConfigurationBoundService::class))
            ->addTag(PortalStackServiceContainerBuilder::SERVICE_FROM_A_PORTAL_TAG)
            ->setBindings(['$configCount' => new BoundArgument('kept')]));
        $parameters = $container->getParameterBag()->all();

        (new AddPortalConfigurationBindingsCompilerPass($configuration))->process($container);

        static::assertSame($parameters, $container->getParameterBag()->all());
        static::assertSame([
            '$configCount' => 'kept',
        ], self::getBindingValues($container->getDefinition('tagged')));
    }

    private function process(ContainerBuilder $container): void
    {
        (new AddPortalConfigurationBindingsCompilerPass(new PortalConfiguration(self::CONFIGURATION)))->process($container);
    }

    /**
     * @return array<string, mixed>
     */
    private static function getBindingValues(Definition $definition): array
    {
        $result = [];

        foreach ($definition->getBindings() as $key => $binding) {
            static::assertInstanceOf(BoundArgument::class, $binding);
            $result[$key] = $binding->getValues()[0];
        }

        \ksort($result);

        return $result;
    }
}
