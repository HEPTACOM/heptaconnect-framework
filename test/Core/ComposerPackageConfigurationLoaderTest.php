<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test;

use Composer\Repository\FilesystemRepository;
use Heptacom\HeptaConnect\Core\Component\Composer\PackageConfiguration;
use Heptacom\HeptaConnect\Core\Component\Composer\PackageConfigurationCollection;
use Heptacom\HeptaConnect\Core\Component\Composer\PackageConfigurationLoader;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\NullAdapter;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\ScalarCollection\StringCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Core\Component\Composer\PackageConfiguration
 * @covers \Heptacom\HeptaConnect\Core\Component\Composer\PackageConfigurationClassMap
 * @covers \Heptacom\HeptaConnect\Core\Component\Composer\PackageConfigurationCollection
 * @covers \Heptacom\HeptaConnect\Core\Component\Composer\PackageConfigurationLoader
 */
final class ComposerPackageConfigurationLoaderTest extends TestCase
{
    private const CACHE_KEY_PREFIX = 'Heptacom-HeptaConnect-Core-Component-Composer-PackageConfigurationLoader-';

    private string $workingDirectory;

    private string $projectDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $workingDirectory = \getcwd();
        static::assertIsString($workingDirectory);

        $this->workingDirectory = $workingDirectory;
        $this->projectDirectory = \sys_get_temp_dir() . '/heptaconnect-package-configuration-loader-' . \bin2hex(\random_bytes(8));
    }

    protected function tearDown(): void
    {
        \chdir($this->workingDirectory);
        $this->removeDirectory($this->projectDirectory);

        parent::tearDown();
    }

    public function testLoadingPlugin(): void
    {
        $loader = new PackageConfigurationLoader(__DIR__ . '/../../test-composer-integration/composer.json', new NullAdapter());
        $configs = $loader->getPackageConfigurations();

        static::assertCount(5, \iterable_to_array($configs));
        static::assertCount(1, \iterable_to_array($configs->filter(
            fn (PackageConfiguration $pkg): bool => $pkg->getName() === 'heptacom-fixture/heptaconnect-portal-a'
        )));
        static::assertCount(1, \iterable_to_array($configs->filter(
            fn (PackageConfiguration $pkg): bool => $pkg->getName() === 'heptacom-fixture/heptaconnect-portal-extension-a'
        )));
        static::assertCount(3, \iterable_to_array($configs->filter(
            fn (PackageConfiguration $pkg): bool => $pkg->getTags()->filter(
                fn (string $tag): bool => \str_contains($tag, 'portal')
            )->valid()
        )));
        static::assertCount(0, \iterable_to_array($configs->filter(
            fn (PackageConfiguration $pkg): bool => $pkg->getTags()->filter(
                fn (string $tag): bool => !\str_starts_with($tag, 'heptaconnect-')
            )->valid()
        )));
        static::assertCount(2, \iterable_to_array($configs->filter(
            fn (PackageConfiguration $pkg): bool => \count(\array_filter(
                \array_keys($pkg->getConfiguration()),
                fn (string $configKey): bool => \str_contains($configKey, 'portal')
            )) > 0
        )));
        static::assertCount(5, \iterable_to_array($configs->filter(
            fn (PackageConfiguration $pkg): bool => $pkg->getAutoloadedFiles()->count() > 0
        )), 'When this fails it could be that the composer install in the test-integration is missing');
    }

    public function testLoadedConfigurationsAreCachedByTheHashOfTheComposerJson(): void
    {
        $composerJson = __DIR__ . '/../../test-composer-integration/composer.json';
        $cache = new ArrayAdapter(0, false);

        $configs = (new PackageConfigurationLoader($composerJson, $cache))->getPackageConfigurations();
        $cacheItem = $cache->getItem(self::CACHE_KEY_PREFIX . \md5_file($composerJson));

        static::assertTrue($cacheItem->isHit());
        static::assertSame($configs, $cacheItem->get());
    }

    public function testCachedConfigurationsAreUsedWithoutLoadingComposer(): void
    {
        $composerJson = $this->projectDirectory . '/missing/composer.json';
        $configs = new PackageConfigurationCollection([new PackageConfiguration()]);
        $cache = new ArrayAdapter(0, false);
        $cacheItem = $cache->getItem(self::CACHE_KEY_PREFIX . \md5($composerJson));
        $cacheItem->set($configs);
        $cache->save($cacheItem);

        static::assertSame($configs, (new PackageConfigurationLoader($composerJson, $cache))->getPackageConfigurations());
    }

    public function testLockedPackagesAndRootPackageWithHeptaconnectKeywordsAreLoaded(): void
    {
        $this->createProject(
            [
                $this->createPackageDefinition('fixture/unresolvable', 'Fixture\\Unresolvable\\', ['heptaconnect-package']) + [
                    'version_normalized' => '2.0.0.0',
                ],
                $this->createPackageDefinition('fixture/dependency', 'Fixture\\Dependency\\', ['heptaconnect-package', 'other'], [
                    'heptaconnect' => ['key' => 'value'],
                ]),
                $this->createPackageDefinition('fixture/unrelated', 'Fixture\\Unrelated\\', ['other']),
            ],
            [
                $this->createPackageDefinition('fixture/dev', 'Fixture\\Dev\\', ['heptaconnect-dev']),
            ]
        );

        $configs = (new PackageConfigurationLoader($this->projectDirectory . '/composer.json', new NullAdapter()))
            ->getPackageConfigurations();

        static::assertSame([
            'fixture/dependency' => [
                'tags' => ['heptaconnect-package'],
                'configuration' => ['key' => 'value'],
                'classes' => [
                    'Fixture\\Dependency\\DependencyClass' => $this->projectDirectory . '/vendor/fixture/dependency/fixture-src/DependencyClass.php',
                ],
            ],
            'fixture/root' => [
                'tags' => ['heptaconnect-portal'],
                'configuration' => ['portals' => ['Fixture\\Root\\Portal']],
                'classes' => [
                    'Fixture\\Root\\RootClass' => $this->projectDirectory . '/fixture-src/RootClass.php',
                ],
            ],
        ], $this->describeConfigurations($configs));
    }

    public function testDevPackagesAreLoadedInDevMode(): void
    {
        if (!\method_exists(FilesystemRepository::class, 'getDevMode')) {
            static::markTestSkipped('This composer version does not know about the dev mode of the installed packages');
        }

        $this->createProject(
            [],
            [
                $this->createPackageDefinition('fixture/unresolvable', 'Fixture\\Unresolvable\\', ['heptaconnect-package']) + [
                    'version_normalized' => '2.0.0.0',
                ],
                $this->createPackageDefinition('fixture/dev', 'Fixture\\Dev\\', ['heptaconnect-dev']),
            ],
            true
        );

        $configs = (new PackageConfigurationLoader($this->projectDirectory . '/composer.json', new NullAdapter()))
            ->getPackageConfigurations();

        static::assertSame(['fixture/dev', 'fixture/root'], \array_keys($this->describeConfigurations($configs)));
    }

    /**
     * @dataProvider provideMalformedLockData
     */
    public function testMalformedLockedPackagesAreIgnored($packages, $devPackages): void
    {
        $devMode = \method_exists(FilesystemRepository::class, 'getDevMode');

        $this->createProject($packages, $devPackages, $devMode);

        $configs = (new PackageConfigurationLoader($this->projectDirectory . '/composer.json', new NullAdapter()))
            ->getPackageConfigurations();

        static::assertSame(['fixture/root'], \array_keys($this->describeConfigurations($configs)));
    }

    /**
     * @return iterable<string, array{0: mixed, 1: mixed}>
     */
    public function provideMalformedLockData(): iterable
    {
        yield 'no lists' => ['invalid', 'invalid'];
        yield 'lists with invalid entries' => [['invalid'], ['invalid']];
    }

    public function testNonListHeptaconnectExtraIsUsedAsList(): void
    {
        $this->createProject([], [], false, ['heptaconnect' => 'single']);

        $configs = (new PackageConfigurationLoader($this->projectDirectory . '/composer.json', new NullAdapter()))
            ->getPackageConfigurations();

        static::assertSame(['single'], $this->describeConfigurations($configs)['fixture/root']['configuration']);
    }

    public function testRootPackageWithoutVendorDirectoryIsAutoloadedFromTheWorkingDirectory(): void
    {
        $this->createProject(null, null);
        $this->removeDirectory($this->projectDirectory . '/vendor');
        $this->writeClass($this->projectDirectory . '/working-directory/fixture-src/WorkingDirectoryClass.php', 'Fixture\\Root', 'WorkingDirectoryClass');
        \chdir($this->projectDirectory . '/working-directory');

        $configs = (new PackageConfigurationLoader($this->projectDirectory . '/composer.json', new NullAdapter()))
            ->getPackageConfigurations();

        static::assertSame([
            'Fixture\\Root\\WorkingDirectoryClass' => $this->projectDirectory . '/working-directory/fixture-src/WorkingDirectoryClass.php',
        ], $this->describeConfigurations($configs)['fixture/root']['classes']);
    }

    public function testComposerJsonOfTheWorkingDirectoryIsLoadedWithoutCaching(): void
    {
        $this->createProject(null, null);
        \chdir($this->projectDirectory);
        $cache = $this->createMock(ArrayAdapter::class);
        $cache->expects(static::never())->method('getItem');
        $cache->expects(static::never())->method('save');

        $configs = (new PackageConfigurationLoader(null, $cache))->getPackageConfigurations();

        static::assertSame([
            'Fixture\\Root\\RootClass' => $this->projectDirectory . '/fixture-src/RootClass.php',
        ], $this->describeConfigurations($configs)['fixture/root']['classes']);
    }

    private function createProject($packages, $devPackages, bool $devMode = false, ?array $rootExtra = null): void
    {
        $this->writeJson($this->projectDirectory . '/composer.json', [
            'name' => 'fixture/root',
            'version' => '1.0.0',
            'keywords' => ['other', 'heptaconnect-portal'],
            'autoload' => [
                'psr-4' => [
                    'Fixture\\Root\\' => 'fixture-src/',
                ],
            ],
            'extra' => $rootExtra ?? [
                'heptaconnect' => [
                    'portals' => ['Fixture\\Root\\Portal'],
                ],
            ],
        ]);
        $this->writeClass($this->projectDirectory . '/fixture-src/RootClass.php', 'Fixture\\Root', 'RootClass');
        $this->writeFile($this->projectDirectory . '/vendor/.gitkeep', '');

        if ($packages !== null) {
            $this->writeJson($this->projectDirectory . '/composer.lock', [
                'packages' => $packages,
                'packages-dev' => $devPackages,
            ]);
        }

        if ($devMode) {
            $this->writeJson($this->projectDirectory . '/vendor/composer/installed.json', [
                'packages' => [],
                'dev' => true,
                'dev-package-names' => [],
            ]);
        }

        foreach ([$packages, $devPackages] as $definitions) {
            foreach (\is_array($definitions) ? $definitions : [] as $definition) {
                if (!\is_array($definition)) {
                    continue;
                }

                $packageDirectory = $this->projectDirectory . '/vendor/' . $definition['name'];
                $namespace = \rtrim(\array_keys($definition['autoload']['psr-4'])[0], '\\');
                $className = \ucfirst(\explode('/', $definition['name'])[1]);

                $this->writeClass($packageDirectory . '/fixture-src/' . $className . 'Class.php', $namespace, $className . 'Class');
                $this->writeClass($packageDirectory . '/tests/' . $className . 'Test.php', $namespace, $className . 'Test');
            }
        }
    }

    private function createPackageDefinition(string $name, string $namespace, array $keywords, array $extra = []): array
    {
        return [
            'name' => $name,
            'version' => '1.0.0',
            'type' => 'library',
            'keywords' => $keywords,
            'autoload' => [
                'psr-4' => [
                    $namespace => 'fixture-src/',
                ],
            ],
            'extra' => $extra,
        ];
    }

    private function describeConfigurations(PackageConfigurationCollection $configs): array
    {
        $result = [];

        /** @var PackageConfiguration $config */
        foreach ($configs as $config) {
            $classes = [];

            foreach ($config->getAutoloadedFiles()->getClasses() as $class) {
                $file = (string) $config->getAutoloadedFiles()->getFileForClass($class);
                $classes[$class] = \str_replace((string) \realpath($this->projectDirectory), $this->projectDirectory, (string) \realpath($file));
            }

            $result[$config->getName()] = [
                'tags' => \array_values(\iterable_to_array($config->getTags())),
                'configuration' => $config->getConfiguration(),
                'classes' => $classes,
            ];
        }

        return $result;
    }

    private function writeJson(string $path, array $content): void
    {
        $this->writeFile($path, (string) \json_encode($content, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES));
    }

    private function writeClass(string $path, string $namespace, string $className): void
    {
        $this->writeFile($path, \sprintf("<?php\n\nnamespace %s;\n\nclass %s\n{\n}\n", $namespace, $className));
    }

    private function writeFile(string $path, string $content): void
    {
        if (!\is_dir(\dirname($path))) {
            \mkdir(\dirname($path), 0777, true);
        }

        \file_put_contents($path, $content);
    }

    private function removeDirectory(string $directory): void
    {
        if (!\is_dir($directory)) {
            return;
        }

        $entries = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        /** @var \SplFileInfo $entry */
        foreach ($entries as $entry) {
            if ($entry->isDir()) {
                \rmdir($entry->getPathname());
            } else {
                \unlink($entry->getPathname());
            }
        }

        \rmdir($directory);
    }
}
