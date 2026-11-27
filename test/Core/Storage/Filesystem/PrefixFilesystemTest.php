<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Storage\Filesystem;

use Heptacom\HeptaConnect\Core\Storage\Filesystem\PrefixAdapter;
use Heptacom\HeptaConnect\Core\Storage\Filesystem\PrefixFilesystem;
use League\Flysystem\AdapterInterface;
use League\Flysystem\Filesystem;
use League\Flysystem\FilesystemInterface;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Storage\Filesystem\AbstractFilesystem
 * @covers \Heptacom\HeptaConnect\Core\Storage\Filesystem\PrefixAdapter
 * @covers \Heptacom\HeptaConnect\Core\Storage\Filesystem\PrefixFilesystem
 */
final class PrefixFilesystemTest extends TestCase
{
    public function testPathsArePrefixed(): void
    {
        $decorated = $this->createMock(FilesystemInterface::class);
        $decorated->expects(static::once())->method('has')->with('prefix/file.txt')->willReturn(true);
        $decorated->expects(static::once())->method('read')->with('prefix/file.txt')->willReturn('contents');

        $filesystem = new PrefixFilesystem($decorated, '/prefix/');

        static::assertTrue($filesystem->has('file.txt'));
        static::assertSame('contents', $filesystem->read('file.txt'));
    }

    public function testListedAndInspectedPathsAreStrippedFromThePrefix(): void
    {
        $decorated = $this->createMock(FilesystemInterface::class);
        $decorated->method('listContents')->with('prefix/', true)->willReturn([
            ['dirname' => 'prefix', 'path' => 'prefix/file.txt'],
            ['dirname' => 'prefix/directory', 'path' => 'prefix/directory/file.txt'],
        ]);
        $decorated->method('getMetadata')->willReturnMap([
            ['prefix/file.txt', ['dirname' => 'prefix', 'path' => 'prefix/file.txt', 'size' => 8]],
            ['prefix/missing.txt', false],
        ]);

        $filesystem = new PrefixFilesystem($decorated, 'prefix');

        static::assertSame([
            ['dirname' => '', 'path' => 'file.txt'],
            ['dirname' => 'directory', 'path' => 'directory/file.txt'],
        ], $filesystem->listContents('', true));
        static::assertSame(['dirname' => '', 'path' => 'file.txt', 'size' => 8], $filesystem->getMetadata('file.txt'));
        static::assertFalse($filesystem->getMetadata('missing.txt'));
    }

    public function testPrefixIsStrippedLiterally(): void
    {
        $filesystem = new PrefixFilesystem($this->createMock(FilesystemInterface::class), 'node(1)');

        static::assertSame('file.txt', $filesystem->stripPath('node(1)/file.txt'));
        static::assertSame('node1/file.txt', $filesystem->stripPath('node1/file.txt'));
    }

    public function testAdapterIsPrefixed(): void
    {
        $adapter = $this->createMock(AdapterInterface::class);
        $adapter->expects(static::once())->method('has')->with('prefix/file.txt')->willReturn(true);
        $prefixedAdapter = (new PrefixFilesystem(new Filesystem($adapter), 'prefix'))->getAdapter();

        static::assertInstanceOf(PrefixAdapter::class, $prefixedAdapter);
        static::assertTrue($prefixedAdapter->has('file.txt'));
    }

    public function testAdapterIsRequiredFromTheDecoratedFilesystem(): void
    {
        $filesystem = new PrefixFilesystem($this->createMock(FilesystemInterface::class), 'prefix');

        static::expectException(\LogicException::class);
        static::expectExceptionCode(1795670234);

        $filesystem->getAdapter();
    }

    public function testPrefixMustNotBeEmpty(): void
    {
        static::expectException(\InvalidArgumentException::class);

        new PrefixFilesystem($this->createMock(FilesystemInterface::class), '');
    }
}
