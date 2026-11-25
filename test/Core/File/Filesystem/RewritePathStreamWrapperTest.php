<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\File\Filesystem;

use Heptacom\HeptaConnect\Core\File\Filesystem\RewritePathStreamWrapper;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\File\Filesystem\RewritePathStreamWrapper
 */
final class RewritePathStreamWrapperTest extends TestCase
{
    private const SCHEME = 'heptaconnect-rewrite-path-test';

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = \sys_get_temp_dir() . '/' . \uniqid('heptaconnect-rewrite-path-', true);
        \mkdir($this->directory);
        \file_put_contents($this->directory . '/target.txt', 'content');
        \symlink($this->directory . '/target.txt', $this->directory . '/link.txt');

        \stream_wrapper_register(self::SCHEME, RewritePathStreamWrapper::class);
        \stream_context_set_default([
            self::SCHEME => [
                'protocol' => ['set' => 'file'],
                'path' => ['prepend' => $this->directory, 'prepend_safe_separator' => true],
            ],
        ]);
    }

    protected function tearDown(): void
    {
        \stream_wrapper_unregister(self::SCHEME);
        \unlink($this->directory . '/link.txt');
        \unlink($this->directory . '/target.txt');
        \rmdir($this->directory);

        parent::tearDown();
    }

    public function testALinkIsReportedAsLink(): void
    {
        static::assertTrue(\is_link(self::SCHEME . '://link.txt'));
        static::assertSame('link', \filetype(self::SCHEME . '://link.txt'));
    }

    public function testAFileIsNoLink(): void
    {
        static::assertFalse(\is_link(self::SCHEME . '://target.txt'));
        static::assertSame('file', \filetype(self::SCHEME . '://target.txt'));
    }

    public function testAPathWithoutFileIsNoLink(): void
    {
        static::assertFalse(\is_link(self::SCHEME . '://missing.txt'));
    }

    public function testTheLinkIsStatedItselfAndItsTargetIsFollowedOtherwise(): void
    {
        $link = \lstat(self::SCHEME . '://link.txt');
        $target = \stat(self::SCHEME . '://link.txt');

        static::assertIsArray($link);
        static::assertIsArray($target);
        static::assertSame(\lstat($this->directory . '/link.txt')['ino'], $link['ino']);
        static::assertSame(\stat($this->directory . '/target.txt')['ino'], $target['ino']);
        static::assertSame(\strlen('content'), $target['size']);
    }
}
