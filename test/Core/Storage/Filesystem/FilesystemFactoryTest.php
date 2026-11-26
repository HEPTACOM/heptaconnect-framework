<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Storage\Filesystem;

use Heptacom\HeptaConnect\Core\Storage\Filesystem\FilesystemFactory;
use Heptacom\HeptaConnect\Core\Storage\Filesystem\PrefixFilesystem;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract;
use League\Flysystem\FilesystemInterface;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Storage\Filesystem\AbstractFilesystem
 * @covers \Heptacom\HeptaConnect\Core\Storage\Filesystem\FilesystemFactory
 * @covers \Heptacom\HeptaConnect\Core\Storage\Filesystem\PrefixFilesystem
 */
final class FilesystemFactoryTest extends TestCase
{
    public function testFilesystemIsPrefixedWithTheSanitizedPortalNodeKey(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $withoutAlias = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('withoutAlias')->willReturn($withoutAlias);
        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $storageKeyGenerator->method('serialize')->with($withoutAlias)->willReturn('PortalNode:a1-b2');
        $decorated = $this->createMock(FilesystemInterface::class);
        $decorated->expects(static::once())->method('has')->with('PortalNode_a1_b2/file.txt')->willReturn(true);

        $filesystem = (new FilesystemFactory($storageKeyGenerator, $decorated))->factory($portalNodeKey);

        static::assertInstanceOf(PrefixFilesystem::class, $filesystem);
        static::assertTrue($filesystem->has('file.txt'));
    }
}
