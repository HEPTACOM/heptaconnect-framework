<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Portal;

use Heptacom\HeptaConnect\Core\Portal\Contract\PortalRegistryInterface;
use Heptacom\HeptaConnect\Core\Portal\Contract\PortalStackServiceContainerBuilderInterface;
use Heptacom\HeptaConnect\Core\Portal\PortalStackServiceContainerFactory;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarPortal;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarPortalExtension;
use Heptacom\HeptaConnect\Portal\Base\Portal\PortalExtensionCollection;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * @covers \Heptacom\HeptaConnect\Core\Portal\PortalStackServiceContainerFactory
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PackageContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\PortalExtensionCollection
 */
final class PortalStackServiceContainerFactoryTest extends TestCase
{
    public function testContainersAreBuiltOncePerPortalNode(): void
    {
        $this->iniSet('error_reporting', (string) \E_ALL);

        $firstKey = $this->createMock(PortalNodeKeyInterface::class);
        $secondKey = $this->createMock(PortalNodeKeyInterface::class);
        $portal = new FooBarPortal();
        $portalExtensions = new PortalExtensionCollection([new FooBarPortalExtension()]);

        $portalRegistry = $this->createMock(PortalRegistryInterface::class);
        $portalRegistry->method('getPortal')->willReturn($portal);
        $portalRegistry->method('getPortalExtensions')->willReturn($portalExtensions);
        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $storageKeyGenerator->method('serialize')->willReturnCallback(
            static fn (PortalNodeKeyInterface $key): string => $key === $firstKey ? 'first' : 'second'
        );
        $builder = $this->createMock(PortalStackServiceContainerBuilderInterface::class);
        $builder->expects(static::exactly(2))
            ->method('build')
            ->with(static::identicalTo($portal), static::identicalTo($portalExtensions))
            ->willReturnCallback(static fn (): ContainerBuilder => new ContainerBuilder());

        $factory = new PortalStackServiceContainerFactory($portalRegistry, $builder, $storageKeyGenerator);
        $firstContainer = $factory->create($firstKey);
        $secondContainer = $factory->create($secondKey);

        static::assertInstanceOf(ContainerBuilder::class, $firstContainer);
        static::assertTrue($firstContainer->isCompiled());
        static::assertInstanceOf(ContainerBuilder::class, $secondContainer);
        static::assertTrue($secondContainer->isCompiled());
        static::assertNotSame($firstContainer, $secondContainer);
        static::assertSame($firstContainer, $factory->create($firstKey));
        static::assertSame($secondContainer, $factory->create($secondKey));
    }
}
