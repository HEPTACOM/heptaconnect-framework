<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Storage\Filesystem;

use Heptacom\HeptaConnect\Core\Storage\Filesystem\AbstractFilesystem;
use League\Flysystem\AdapterInterface;
use League\Flysystem\Config;
use League\Flysystem\Filesystem;
use League\Flysystem\FilesystemInterface;
use League\Flysystem\PluginInterface;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Storage\Filesystem\AbstractFilesystem
 */
final class AbstractFilesystemTest extends TestCase
{
    public function testAdapterOfTheDecoratedFilesystemIsUsed(): void
    {
        $adapter = $this->createMock(AdapterInterface::class);
        static::assertSame($adapter, $this->createFilesystem(new Filesystem($adapter))->getAdapter());
    }

    public function testConfigOfTheDecoratedFilesystemIsUsed(): void
    {
        $config = new Config(['visibility' => 'public']);
        $decorated = new Filesystem($this->createMock(AdapterInterface::class), $config);

        static::assertSame($config, $this->createFilesystem($decorated)->getConfig());
    }

    public function testAdapterOfAFilesystemWithoutAdapterIsRejected(): void
    {
        $filesystem = $this->createFilesystem($this->createMock(FilesystemInterface::class));

        $this->expectException(\LogicException::class);
        $this->expectExceptionCode(1795670234);

        $filesystem->getAdapter();
    }

    public function testConfigOfAFilesystemWithoutConfigIsRejected(): void
    {
        $filesystem = $this->createFilesystem($this->createMock(FilesystemInterface::class));

        $this->expectException(\LogicException::class);
        $this->expectExceptionCode(1795670235);

        $filesystem->getConfig();
    }

    public function testPluginsAreNotAllowed(): void
    {
        $filesystem = $this->createFilesystem($this->createMock(FilesystemInterface::class));

        static::expectException(\RuntimeException::class);

        $filesystem->addPlugin($this->createMock(PluginInterface::class));
    }

    private function createFilesystem(FilesystemInterface $decorated): AbstractFilesystem
    {
        return new class($decorated) extends AbstractFilesystem {
            public function preparePath(string $path): string
            {
                return $path;
            }

            public function stripPath(string $path): string
            {
                return $path;
            }
        };
    }
}
