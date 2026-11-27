<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test;

use Heptacom\HeptaConnect\Core\Component\Composer\Contract\PackageConfigurationLoaderInterface;
use Heptacom\HeptaConnect\Core\Component\Composer\PackageConfiguration;
use Heptacom\HeptaConnect\Core\Component\Composer\PackageConfigurationCollection;
use Heptacom\HeptaConnect\Core\Component\Composer\PackageConfigurationLoader;
use Heptacom\HeptaConnect\Core\Component\LogMessage;
use Heptacom\HeptaConnect\Core\Portal\ComposerPortalLoader;
use Heptacom\HeptaConnect\Core\Portal\Exception\ClassNotFoundOnInstantionException;
use Heptacom\HeptaConnect\Core\Portal\PortalFactory;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarPortal;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarPortalExtension;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalContract;
use HeptacomFixture\Portal\A\Portal;
use HeptacomFixture\Portal\Extension\PortalExtension;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Component\Composer\PackageConfiguration
 * @covers \Heptacom\HeptaConnect\Core\Component\Composer\PackageConfigurationClassMap
 * @covers \Heptacom\HeptaConnect\Core\Component\Composer\PackageConfigurationCollection
 * @covers \Heptacom\HeptaConnect\Core\Component\Composer\PackageConfigurationLoader
 * @covers \Heptacom\HeptaConnect\Core\Component\LogMessage
 * @covers \Heptacom\HeptaConnect\Core\Portal\ComposerPortalLoader
 * @covers \Heptacom\HeptaConnect\Core\Portal\Contract\PortalFactoryContract
 * @covers \Heptacom\HeptaConnect\Core\Portal\Exception\AbstractInstantiationException
 * @covers \Heptacom\HeptaConnect\Core\Portal\PortalFactory
 * @covers \Heptacom\HeptaConnect\Dataset\Base\ScalarCollection\StringCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PackageContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\PortalCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\PortalExtensionCollection
 */
final class ComposerPortalLoaderTest extends TestCase
{
    public function testInstantiateFromComposer(): void
    {
        require_once __DIR__ . '/../../test-composer-integration/portal-package/src/Portal.php';
        require_once __DIR__ . '/../../test-composer-integration/portal-package-extension/src/PortalExtension.php';

        $poolItem = $this->createMock(CacheItemInterface::class);
        $poolItem->method('isHit')->willReturn(false);
        $cachePool = $this->createMock(CacheItemPoolInterface::class);
        $cachePool->method('getItem')->willReturn($poolItem);

        $loader = new ComposerPortalLoader(
            new PackageConfigurationLoader(__DIR__ . '/../../test-composer-integration/composer.json', $cachePool),
            new PortalFactory(),
            $this->createMock(LoggerInterface::class)
        );
        $portals = [...$loader->getPortals()];
        $portalExtensions = $loader->getPortalExtensions();

        static::assertCount(1, $portals);
        static::assertCount(1, $portalExtensions);

        /** @var PortalContract $portal */
        foreach ($portals as $portal) {
            static::assertInstanceOf(Portal::class, $portal);
        }

        foreach ($portalExtensions as $portalExtension) {
            static::assertInstanceOf(PortalExtension::class, $portalExtension);
        }
    }

    public function testPortalsAndExtensionsOfEveryPackageAreInstantiated(): void
    {
        $singleEntries = new PackageConfiguration();
        $singleEntries->setConfiguration([
            'portals' => FooBarPortal::class,
            'portalExtensions' => FooBarPortalExtension::class,
        ]);
        $listedEntries = new PackageConfiguration();
        $listedEntries->setConfiguration([
            'portals' => [FooBarPortal::class, __NAMESPACE__ . '\\MissingPortal'],
            'portalExtensions' => [__NAMESPACE__ . '\\MissingPortalExtension', FooBarPortalExtension::class],
        ]);
        $packageConfigurationLoader = $this->createMock(PackageConfigurationLoaderInterface::class);
        $packageConfigurationLoader->expects(static::once())
            ->method('getPackageConfigurations')
            ->willReturn(new PackageConfigurationCollection([
                $singleEntries,
                new PackageConfiguration(),
                $listedEntries,
            ]));
        $logs = [];
        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('critical')->willReturnCallback(static function ($message, array $context = []) use (&$logs): void {
            $logs[] = [(string) $message, $context];
        });

        $loader = new ComposerPortalLoader($packageConfigurationLoader, new PortalFactory(), $logger);

        static::assertSame(
            [FooBarPortal::class, FooBarPortal::class],
            \array_map('get_class', $loader->getPortals()->asArray())
        );
        static::assertSame(
            [FooBarPortalExtension::class, FooBarPortalExtension::class],
            \array_map('get_class', $loader->getPortalExtensions()->asArray())
        );
        static::assertCount(2, $logs);
        static::assertSame(LogMessage::PORTAL_LOAD_ERROR(), $logs[0][0]);
        static::assertSame(['portal', 'exception'], \array_keys($logs[0][1]));
        static::assertSame(__NAMESPACE__ . '\\MissingPortal', $logs[0][1]['portal']);
        static::assertInstanceOf(ClassNotFoundOnInstantionException::class, $logs[0][1]['exception']);
        static::assertSame(LogMessage::PORTAL_EXTENSION_LOAD_ERROR(), $logs[1][0]);
        static::assertSame(['portalExtension', 'exception'], \array_keys($logs[1][1]));
        static::assertSame(__NAMESPACE__ . '\\MissingPortalExtension', $logs[1][1]['portalExtension']);
        static::assertInstanceOf(ClassNotFoundOnInstantionException::class, $logs[1][1]['exception']);
    }
}
