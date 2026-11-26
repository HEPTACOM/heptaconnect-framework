<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Storage\Filesystem;

use Heptacom\HeptaConnect\Core\Storage\Filesystem\AbstractFilesystem;
use League\Flysystem\AdapterInterface;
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
