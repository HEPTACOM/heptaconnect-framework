<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Portal\ServiceContainerCompilerPass;

use Heptacom\HeptaConnect\Core\Portal\ServiceContainerCompilerPass\RemoveAutoPrototypedDefinitionsCompilerPass;
use Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass\AbstractService;
use Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass\ExcludedInterface;
use Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass\ExcludedService;
use Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass\PrivateConstructorService;
use Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass\PublicConstructorService;
use Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass\WithoutConstructorService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

/**
 * @covers \Heptacom\HeptaConnect\Core\Portal\ServiceContainerCompilerPass\RemoveAutoPrototypedDefinitionsCompilerPass
 */
final class RemoveAutoPrototypedDefinitionsCompilerPassTest extends TestCase
{
    public function testOnlyPrototypedDefinitionsOfInstantiableClassesAreKept(): void
    {
        $missingClass = __NAMESPACE__ . '\\MissingClass';
        $container = new ContainerBuilder();

        foreach ([
            AbstractService::class,
            PrivateConstructorService::class,
            PublicConstructorService::class,
            WithoutConstructorService::class,
            ExcludedService::class,
            $missingClass,
        ] as $id) {
            $container->setDefinition($id, new Definition());
        }

        $container->setDefinition('service.with-class', new Definition(PublicConstructorService::class));
        $container->setDefinition('service.not-prototyped', new Definition(AbstractService::class));

        $pass = new RemoveAutoPrototypedDefinitionsCompilerPass([
            'service.without-definition',
            AbstractService::class,
            PrivateConstructorService::class,
            PublicConstructorService::class,
            WithoutConstructorService::class,
            ExcludedService::class,
            $missingClass,
            'service.with-class',
        ], [
            ExcludedInterface::class,
        ]);
        $pass->process($container);

        static::assertFalse($container->hasDefinition(AbstractService::class));
        static::assertFalse($container->hasDefinition(PrivateConstructorService::class));
        static::assertTrue($container->hasDefinition(PublicConstructorService::class));
        static::assertTrue($container->hasDefinition(WithoutConstructorService::class));
        static::assertFalse($container->hasDefinition(ExcludedService::class));
        static::assertFalse($container->hasDefinition($missingClass));
        static::assertTrue($container->hasDefinition('service.with-class'));
        static::assertTrue($container->hasDefinition('service.not-prototyped'));
        static::assertFalse($container->hasDefinition('service.without-definition'));
    }

    public function testAliasesOfExcludedClassesAreRemoved(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition(ExcludedService::class, new Definition());
        $container->setDefinition(WithoutConstructorService::class, new Definition());
        $container->setAlias(ExcludedInterface::class, ExcludedService::class);
        $container->setAlias('other', WithoutConstructorService::class);

        $pass = new RemoveAutoPrototypedDefinitionsCompilerPass([], [
            AbstractService::class,
            ExcludedInterface::class,
        ]);
        $pass->process($container);

        static::assertFalse($container->hasAlias(ExcludedInterface::class));
        static::assertTrue($container->hasAlias('other'));
        static::assertTrue($container->hasDefinition(ExcludedService::class));
    }
}
