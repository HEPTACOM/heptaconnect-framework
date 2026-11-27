<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Storage\Filesystem;

use Heptacom\HeptaConnect\Core\Storage\Filesystem\PrefixAdapter;
use League\Flysystem\AdapterInterface;
use League\Flysystem\Config;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Storage\Filesystem\PrefixAdapter
 */
final class PrefixAdapterTest extends TestCase
{
    public function testPathsArePrefixed(): void
    {
        $config = new Config();
        $decorated = $this->createMock(AdapterInterface::class);
        $decorated->expects(static::once())->method('write')->with('prefix/file.txt', 'contents', $config)->willReturn(['path' => 'prefix/file.txt']);
        $decorated->expects(static::once())->method('has')->with('prefix/file.txt')->willReturn(true);
        $decorated->expects(static::once())->method('rename')->with('prefix/file.txt', 'prefix/other.txt')->willReturn(true);

        $adapter = new PrefixAdapter($decorated, '/prefix/');

        static::assertSame(['path' => 'prefix/file.txt'], $adapter->write('file.txt', 'contents', $config));
        static::assertTrue($adapter->has('/file.txt'));
        static::assertTrue($adapter->rename('file.txt', 'other.txt'));
    }

    public function testListedPathsAreStrippedFromThePrefix(): void
    {
        $decorated = $this->createMock(AdapterInterface::class);
        $decorated->expects(static::once())
            ->method('listContents')
            ->with('prefix/', false)
            ->willReturn([
                ['type' => 'dir', 'path' => 'prefix/directory'],
                ['type' => 'file', 'path' => 'prefix/file.txt'],
            ]);

        $adapter = new PrefixAdapter($decorated, 'prefix');

        static::assertSame([
            ['type' => 'dir', 'path' => 'directory'],
            ['type' => 'file', 'path' => 'file.txt'],
        ], $adapter->listContents());
    }

    public function testPrefixMustNotBeEmpty(): void
    {
        static::expectException(\InvalidArgumentException::class);

        new PrefixAdapter($this->createMock(AdapterInterface::class), '');
    }
}
