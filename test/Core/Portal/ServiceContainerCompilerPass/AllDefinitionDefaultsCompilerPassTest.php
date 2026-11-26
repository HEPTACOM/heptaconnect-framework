<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Portal\ServiceContainerCompilerPass;

use Heptacom\HeptaConnect\Core\Portal\ServiceContainerCompilerPass\AllDefinitionDefaultsCompilerPass;
use Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass\LoggerAwareService;
use Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass\ProfilerAwareService;
use Heptacom\HeptaConnect\Portal\Base\Profiling\ProfilerContract;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Alias;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * @covers \Heptacom\HeptaConnect\Core\Portal\ServiceContainerCompilerPass\AllDefinitionDefaultsCompilerPass
 */
final class AllDefinitionDefaultsCompilerPassTest extends TestCase
{
    public function testDefinitionsArePublicAutoconfiguredAndAutowiredByDefault(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('plain', new Definition(\ArrayObject::class));
        $container->setDefinition('123', new Definition());

        (new AllDefinitionDefaultsCompilerPass())->process($container);

        foreach (['plain', '123'] as $id) {
            $definition = $container->getDefinition($id);

            static::assertTrue($definition->isPublic(), $id);
            static::assertTrue($definition->isAutoconfigured(), $id);
            static::assertTrue($definition->isAutowired(), $id);
            static::assertSame([], $definition->getMethodCalls(), $id);
        }
    }

    public function testExplicitDefinitionSettingsAreKept(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('configured', (new Definition(\ArrayObject::class))
            ->setPublic(false)
            ->setAutoconfigured(false)
            ->setAutowired(false));

        (new AllDefinitionDefaultsCompilerPass())->process($container);

        $definition = $container->getDefinition('configured');

        static::assertFalse($definition->isPublic());
        static::assertFalse($definition->isAutoconfigured());
        static::assertFalse($definition->isAutowired());
    }

    public function testLoggerAndProfilerAreInjectedIntoAwareServices(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('logger-aware', new Definition(LoggerAwareService::class));
        $container->setDefinition(ProfilerAwareService::class, new Definition());

        (new AllDefinitionDefaultsCompilerPass())->process($container);

        static::assertSame([
            ['setLogger', [LoggerInterface::class]],
        ], self::getMethodCalls($container->getDefinition('logger-aware')));
        static::assertSame([
            ['setProfiler', [ProfilerContract::class]],
        ], self::getMethodCalls($container->getDefinition(ProfilerAwareService::class)));
    }

    public function testAliasesArePublic(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('service', new Definition(\ArrayObject::class));
        $container->setAlias('alias', new Alias('service', false));

        (new AllDefinitionDefaultsCompilerPass())->process($container);

        static::assertTrue($container->getAlias('alias')->isPublic());
    }

    /**
     * Returns the method calls with references replaced by their service ids.
     */
    private static function getMethodCalls(Definition $definition): array
    {
        return \array_map(static fn (array $call): array => [
            $call[0],
            \array_map(static function ($argument) {
                static::assertInstanceOf(Reference::class, $argument);

                return (string) $argument;
            }, $call[1]),
        ], $definition->getMethodCalls());
    }
}
