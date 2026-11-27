<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Portal\Contract;

use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\LocatablePackage;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\Portal;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PackageContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PathMethodsTrait
 */
final class PathMethodsTraitTest extends TestCase
{
    private string $packageDirectory;

    private string $sourceDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->packageDirectory = \sys_get_temp_dir() . \DIRECTORY_SEPARATOR . \uniqid('heptaconnect-path-methods-', true);
        $this->sourceDirectory = $this->packageDirectory . \DIRECTORY_SEPARATOR . 'src';
        \mkdir($this->sourceDirectory, 0777, true);
    }

    protected function tearDown(): void
    {
        $composerJson = $this->packageDirectory . \DIRECTORY_SEPARATOR . 'composer.json';

        if (\is_file($composerJson)) {
            \unlink($composerJson);
        }

        \rmdir($this->sourceDirectory);
        \rmdir($this->packageDirectory);

        parent::tearDown();
    }

    public function testPathsAreBasedOnTheDirectoryOfThePackageClass(): void
    {
        $fixtureDirectory = \dirname(__DIR__, 2) . \DIRECTORY_SEPARATOR . 'Fixture';
        $portal = new Portal();

        static::assertSame([
            'Heptacom\\HeptaConnect\\Portal\\Base\\Test\\Fixture\\' => $fixtureDirectory . \DIRECTORY_SEPARATOR,
        ], $portal->getPsr4());
        static::assertSame(
            $fixtureDirectory . \DIRECTORY_SEPARATOR . 'Resources' . \DIRECTORY_SEPARATOR . 'config',
            $portal->getContainerConfigurationPath()
        );
        static::assertSame(
            $fixtureDirectory . \DIRECTORY_SEPARATOR . 'Resources' . \DIRECTORY_SEPARATOR . 'flow-component',
            $portal->getFlowComponentsPath()
        );
    }

    public function testPathsAreBasedOnAnOverriddenPath(): void
    {
        $package = $this->createPackage();

        static::assertSame($this->getFallbackPsr4(), $package->getPsr4());
        static::assertSame(
            $this->sourceDirectory . \DIRECTORY_SEPARATOR . 'Resources' . \DIRECTORY_SEPARATOR . 'config',
            $package->getContainerConfigurationPath()
        );
        static::assertSame(
            $this->sourceDirectory . \DIRECTORY_SEPARATOR . 'Resources' . \DIRECTORY_SEPARATOR . 'flow-component',
            $package->getFlowComponentsPath()
        );
    }

    public function testPsr4DirectoryEndsWithExactlyOneSeparator(): void
    {
        $package = new LocatablePackage();
        $package->setPath($this->sourceDirectory . \DIRECTORY_SEPARATOR);

        static::assertSame($this->getFallbackPsr4(), $package->getPsr4());
    }

    /**
     * @dataProvider provideComposerJsonListingThePackage
     */
    public function testPsr4IsReadFromComposerJsonThatListsThePackage(array $heptaconnect): void
    {
        $this->writeComposerJson([
            'name' => 'vendor/package',
            'autoload' => [
                'psr-4' => [
                    'Vendor\\Package\\' => 'src/',
                    'Vendor\\Package\\Library\\' => 'lib/',
                ],
            ],
            'extra' => [
                'heptaconnect' => $heptaconnect,
            ],
        ]);

        static::assertSame([
            'Vendor\\Package\\' => $this->packageDirectory . \DIRECTORY_SEPARATOR . 'src/',
            'Vendor\\Package\\Library\\' => $this->packageDirectory . \DIRECTORY_SEPARATOR . 'lib/',
        ], $this->getPsr4WithoutErrors($this->createPackage()));
    }

    /**
     * @return iterable<string, array{array}>
     */
    public function provideComposerJsonListingThePackage(): iterable
    {
        yield 'listed as portal' => [[
            'portals' => [Portal::class, LocatablePackage::class],
        ]];

        yield 'listed as portal extension' => [[
            'portalExtensions' => [Portal::class, LocatablePackage::class],
        ]];

        yield 'listed as portal next to other entries' => [[
            'portals' => [42, LocatablePackage::class],
            'portalExtensions' => [Portal::class],
        ]];

        yield 'listed as portal with a key' => [[
            'portals' => ['main' => LocatablePackage::class],
        ]];

        yield 'listed as portal extension with a key' => [[
            'portalExtensions' => ['extension' => LocatablePackage::class],
        ]];
    }

    /**
     * @dataProvider provideComposerJsonNotListingThePackage
     */
    public function testPsr4FallsBackToTheNamespaceWhenComposerJsonDoesNotListThePackage(string $composerJson): void
    {
        \file_put_contents($this->packageDirectory . \DIRECTORY_SEPARATOR . 'composer.json', $composerJson);

        static::assertSame($this->getFallbackPsr4(), $this->getPsr4WithoutErrors($this->createPackage()));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public function provideComposerJsonNotListingThePackage(): iterable
    {
        $autoload = [
            'psr-4' => [
                'Vendor\\Package\\' => 'src/',
            ],
        ];
        $listed = [
            'portals' => [LocatablePackage::class],
        ];

        yield 'invalid JSON' => ['{'];
        yield 'no object' => ['"vendor/package"'];
        yield 'no extra' => [$this->encode(['autoload' => $autoload])];
        yield 'extra is no object' => [$this->encode(['autoload' => $autoload, 'extra' => 'heptaconnect'])];
        yield 'no heptaconnect extra' => [$this->encode(['autoload' => $autoload, 'extra' => ['other' => []]])];
        yield 'heptaconnect extra is no object' => [$this->encode([
            'autoload' => $autoload,
            'extra' => ['heptaconnect' => LocatablePackage::class],
        ])];
        yield 'no packages' => [$this->encode(['autoload' => $autoload, 'extra' => ['heptaconnect' => []]])];
        yield 'packages are no lists' => [$this->encode([
            'autoload' => $autoload,
            'extra' => [
                'heptaconnect' => [
                    'portals' => LocatablePackage::class,
                    'portalExtensions' => LocatablePackage::class,
                ],
            ],
        ])];
        yield 'other packages' => [$this->encode([
            'autoload' => $autoload,
            'extra' => [
                'heptaconnect' => [
                    'portals' => [Portal::class],
                    'portalExtensions' => [Portal::class],
                ],
            ],
        ])];
        yield 'no autoload' => [$this->encode(['extra' => ['heptaconnect' => $listed]])];
        yield 'no psr-4 autoload' => [$this->encode([
            'autoload' => ['classmap' => ['src/']],
            'extra' => ['heptaconnect' => $listed],
        ])];
        yield 'psr-4 autoload is no object' => [$this->encode([
            'autoload' => ['psr-4' => 'src/'],
            'extra' => ['heptaconnect' => $listed],
        ])];
    }

    /**
     * Notices are not reported by default in PHP 7.4, but an error handler still receives them.
     */
    private function getPsr4WithoutErrors(LocatablePackage $package): array
    {
        $errors = [];

        \set_error_handler(static function (int $level, string $message) use (&$errors): bool {
            $errors[] = $message;

            return true;
        });

        try {
            $psr4 = $package->getPsr4();
        } finally {
            \restore_error_handler();
        }

        static::assertSame([], $errors);

        return $psr4;
    }

    private function createPackage(): LocatablePackage
    {
        $package = new LocatablePackage();
        $package->setPath($this->sourceDirectory);

        return $package;
    }

    /**
     * @return array<string, string>
     */
    private function getFallbackPsr4(): array
    {
        return [
            'Heptacom\\HeptaConnect\\Portal\\Base\\Test\\Fixture\\' => $this->sourceDirectory . \DIRECTORY_SEPARATOR,
        ];
    }

    private function writeComposerJson(array $composerJson): void
    {
        \file_put_contents($this->packageDirectory . \DIRECTORY_SEPARATOR . 'composer.json', $this->encode($composerJson));
    }

    private function encode(array $composerJson): string
    {
        return (string) \json_encode($composerJson, \JSON_THROW_ON_ERROR);
    }
}
