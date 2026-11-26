<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Component\Composer;

use Heptacom\HeptaConnect\Core\Component\Composer\PackageConfiguration;
use Heptacom\HeptaConnect\Core\Component\Composer\PackageConfigurationClassMap;
use Heptacom\HeptaConnect\Core\Component\Composer\PackageConfigurationCollection;
use Heptacom\HeptaConnect\Dataset\Base\ScalarCollection\StringCollection;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Component\Composer\PackageConfiguration
 * @covers \Heptacom\HeptaConnect\Core\Component\Composer\PackageConfigurationClassMap
 * @covers \Heptacom\HeptaConnect\Core\Component\Composer\PackageConfigurationCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\ScalarCollection\StringCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 */
final class PackageConfigurationTest extends TestCase
{
    public function testPropertiesCanBeReadBack(): void
    {
        $tags = new StringCollection(['heptaconnect-portal']);
        $classMap = new PackageConfigurationClassMap();
        $configuration = new PackageConfiguration();
        $configuration->setName('fixture/package');
        $configuration->setTags($tags);
        $configuration->setConfiguration(['portals' => []]);
        $configuration->setAutoloadedFiles($classMap);

        static::assertSame('fixture/package', $configuration->getName());
        static::assertSame($tags, $configuration->getTags());
        static::assertSame(['portals' => []], $configuration->getConfiguration());
        static::assertSame($classMap, $configuration->getAutoloadedFiles());
    }

    public function testCollectionOnlyAcceptsPackageConfigurations(): void
    {
        $configuration = new PackageConfiguration();
        $collection = new PackageConfigurationCollection([$configuration, new \stdClass(), 'package']);

        static::assertSame([$configuration], \iterable_to_array($collection));
    }
}
