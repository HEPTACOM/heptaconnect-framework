<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Component\Composer;

use Heptacom\HeptaConnect\Core\Component\Composer\PackageConfigurationClassMap;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Component\Composer\PackageConfigurationClassMap
 * @covers \Heptacom\HeptaConnect\Dataset\Base\ScalarCollection\StringCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 */
final class PackageConfigurationClassMapTest extends TestCase
{
    public function testClassesAndFilesCanBeLookedUp(): void
    {
        $classMap = new PackageConfigurationClassMap();
        $classMap->addClass('Fixture\\First', '/src/First.php');
        $classMap->addClass('Fixture\\Second', '/src/Second.php');

        static::assertSame(2, $classMap->count());
        static::assertSame('/src/First.php', $classMap->getFileForClass('Fixture\\First'));
        static::assertSame('/src/Second.php', $classMap->getFileForClass('Fixture\\Second'));
        static::assertSame('Fixture\\First', $classMap->getClassForFile('/src/First.php'));
        static::assertSame('Fixture\\Second', $classMap->getClassForFile('/src/Second.php'));
        static::assertNull($classMap->getClassForFile('/src/Unknown.php'));
        static::assertSame(['Fixture\\First', 'Fixture\\Second'], \iterable_to_array($classMap->getClasses()));
        static::assertSame(['/src/First.php', '/src/Second.php'], \iterable_to_array($classMap->getFiles()));
    }

    public function testLookingUpAnUnknownClassGivesNullWithoutNotice(): void
    {
        $classMap = new PackageConfigurationClassMap();
        $errorReporting = \error_reporting(\E_ALL);

        try {
            static::assertNull($classMap->getFileForClass('Fixture\\Unknown'));
        } finally {
            \error_reporting($errorReporting);
        }
    }

    public function testAddingAClassAgainReplacesItsFile(): void
    {
        $classMap = new PackageConfigurationClassMap();
        $classMap->addClass('Fixture\\First', '/src/First.php');
        $classMap->addClass('Fixture\\First', '/lib/First.php');

        static::assertSame(1, $classMap->count());
        static::assertSame('/lib/First.php', $classMap->getFileForClass('Fixture\\First'));
    }

    public function testClearRemovesAllClasses(): void
    {
        $classMap = new PackageConfigurationClassMap();
        $classMap->addClass('Fixture\\First', '/src/First.php');
        $classMap->clear();

        static::assertSame(0, $classMap->count());
        static::assertNull($classMap->getFileForClass('Fixture\\First'));
        static::assertSame([], \iterable_to_array($classMap->getClasses()));
    }
}
