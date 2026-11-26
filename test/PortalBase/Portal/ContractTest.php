<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Portal;

use Heptacom\HeptaConnect\Dataset\Base\Contract\AttachableInterface;
use Heptacom\HeptaConnect\Dataset\Base\Contract\CollectionInterface;
use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PackageContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalExtensionContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\Exception\DelegatingLoaderLoadException;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\LocatablePackage;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\Portal;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PackageContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PathMethodsTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalExtensionContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Exception\DelegatingLoaderLoadException
 */
final class ContractTest extends TestCase
{
    private ?string $packageDirectory = null;

    protected function tearDown(): void
    {
        if (\is_string($this->packageDirectory)) {
            $configDirectory = $this->packageDirectory . \DIRECTORY_SEPARATOR . 'Resources' . \DIRECTORY_SEPARATOR . 'config';

            foreach ((array) \glob($configDirectory . \DIRECTORY_SEPARATOR . '*') as $file) {
                \unlink((string) $file);
            }

            \rmdir($configDirectory);
            \rmdir(\dirname($configDirectory));
            \rmdir($this->packageDirectory);
            $this->packageDirectory = null;
        }

        parent::tearDown();
    }

    public function testDefaultsOfPackages(): void
    {
        $package = new class() extends PackageContract {
        };

        static::assertSame([
            \Throwable::class,
            DatasetEntityContract::class,
            CollectionInterface::class,
            AttachableInterface::class,
        ], $package->getContainerExcludedClasses());
        static::assertSame([], $package->getAdditionalPackages());
        static::assertSame(1000, $package->getDefaultFlowComponentPriority());
    }

    public function testDefaultsOfPortals(): void
    {
        static::assertSame(0, (new Portal())->getDefaultFlowComponentPriority());
    }

    public function testDefaultsOfPortalExtensions(): void
    {
        $portalExtension = new class() extends PortalExtensionContract {
            public function supports(): string
            {
                return Portal::class;
            }
        };

        static::assertTrue($portalExtension->isActiveByDefault());
        static::assertSame(1000, $portalExtension->getDefaultFlowComponentPriority());
    }

    public function testBuildContainerLoadsServiceFilesOfEveryFormat(): void
    {
        $containerBuilder = new ContainerBuilder();
        $package = $this->createPackageWithServiceFiles([
            'services.yml' => "parameters:\n    from_yml: yml\n",
            'services.yaml' => "parameters:\n    from_yaml: yaml\n",
            'services.xml' => $this->getXmlServiceFile(),
            'services.php' => "<?php\n\n\$container->setParameter('from_php', 'php');\n",
        ]);

        self::buildContainerFromXml($package, $containerBuilder);

        static::assertSame([
            'from_yml' => 'yml',
            'from_yaml' => 'yaml',
            'from_xml' => 'xml',
            'from_php' => 'php',
        ], $containerBuilder->getParameterBag()->all());
    }

    public function testBuildContainerLoadsServiceFilesWhenOthersAreMissing(): void
    {
        $containerBuilder = new ContainerBuilder();
        $package = $this->createPackageWithServiceFiles([
            'services.xml' => $this->getXmlServiceFile(),
        ]);

        self::buildContainerFromXml($package, $containerBuilder);

        static::assertSame(['from_xml' => 'xml'], $containerBuilder->getParameterBag()->all());
    }

    public function testBuildContainerFailsOnInvalidServiceFiles(): void
    {
        $package = $this->createPackageWithServiceFiles([
            'services.yaml' => "parameters: [\n",
        ]);
        $path = $package->getContainerConfigurationPath() . \DIRECTORY_SEPARATOR . 'services.yaml';

        try {
            $package->buildContainer(new ContainerBuilder());
            static::fail('Building the container has to fail on an invalid service file');
        } catch (DelegatingLoaderLoadException $exception) {
            static::assertSame($path, $exception->getPath());
            static::assertSame(1674923696, $exception->getCode());
            static::assertSame('Exception when loading container service file from path ' . $path, $exception->getMessage());
            static::assertInstanceOf(\Throwable::class, $exception->getPrevious());
        }
    }

    public function testExtendingPortalContract(): void
    {
        $portal = new class() extends PortalContract {
        };
        static::assertCount(0, $portal->getConfigurationTemplate()->resolve());
    }

    public function testOverridingPathOfPortalContract(): void
    {
        $portal = new class() extends PortalContract {
            public function getPsr4(): array
            {
                return ['__NAMESPACE__' => '__DIR__'];
            }

            public function getContainerConfigurationPath(): string
            {
                return '__DIR__';
            }

            public function getFlowComponentsPath(): string
            {
                return '__DIR__';
            }

            public function getContainerExcludedClasses(): array
            {
                return \array_merge(parent::getContainerExcludedClasses(), [self::class]);
            }
        };

        static::assertEquals(['__NAMESPACE__' => '__DIR__'], $portal->getPsr4());
        static::assertEquals('__DIR__', $portal->getContainerConfigurationPath());
        static::assertEquals('__DIR__', $portal->getFlowComponentsPath());
    }

    public function testExtendingPortalExtensionContract(): void
    {
        $portalExt = new class() extends PortalExtensionContract {
            public function supports(): string
            {
                return self::class;
            }
        };
        static::assertCount(0, $portalExt->extendConfiguration(new OptionsResolver())->resolve());
    }

    public function testOverridingPathOfPortalExtensionContract(): void
    {
        $portalExt = new class() extends PortalExtensionContract {
            public function supports(): string
            {
                return self::class;
            }

            public function getPsr4(): array
            {
                return ['__NAMESPACE__' => '__DIR__'];
            }

            public function getContainerConfigurationPath(): string
            {
                return '__DIR__';
            }

            public function getFlowComponentsPath(): string
            {
                return '__DIR__';
            }

            public function isActiveByDefault(): bool
            {
                return false;
            }

            public function getContainerExcludedClasses(): array
            {
                return \array_merge(parent::getContainerExcludedClasses(), [self::class]);
            }
        };

        static::assertEquals(['__NAMESPACE__' => '__DIR__'], $portalExt->getPsr4());
        static::assertEquals('__DIR__', $portalExt->getContainerConfigurationPath());
        static::assertEquals('__DIR__', $portalExt->getFlowComponentsPath());
        static::assertFalse($portalExt->isActiveByDefault());
    }

    /**
     * @param array<string, string> $files
     */
    private function createPackageWithServiceFiles(array $files): LocatablePackage
    {
        $this->packageDirectory = \sys_get_temp_dir() . \DIRECTORY_SEPARATOR . \uniqid('heptaconnect-package-', true);
        $configDirectory = $this->packageDirectory . \DIRECTORY_SEPARATOR . 'Resources' . \DIRECTORY_SEPARATOR . 'config';
        \mkdir($configDirectory, 0777, true);

        foreach ($files as $name => $content) {
            \file_put_contents($configDirectory . \DIRECTORY_SEPARATOR . $name, $content);
        }

        $package = new LocatablePackage();
        $package->setPath($this->packageDirectory);

        return $package;
    }

    private function getXmlServiceFile(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" ?>
<container xmlns="http://symfony.com/schema/dic/services"
    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
    xsi:schemaLocation="http://symfony.com/schema/dic/services https://symfony.com/schema/dic/services/services-1.0.xsd">
    <parameters>
        <parameter key="from_xml">xml</parameter>
    </parameters>
</container>
XML;
    }

    private static function buildContainerFromXml(PackageContract $package, ContainerBuilder $containerBuilder): void
    {
        // the lowest symfony/config, that installs on PHP 8, calls libxml_disable_entity_loader, which PHP 8 deprecates
        $errorReporting = \error_reporting(\error_reporting() & ~\E_DEPRECATED);

        try {
            $package->buildContainer($containerBuilder);
        } finally {
            \error_reporting($errorReporting);
        }
    }
}
