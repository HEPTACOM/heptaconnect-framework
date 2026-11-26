<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\File\Filesystem;

use Heptacom\HeptaConnect\Core\File\Filesystem\RewritePathStreamWrapper;
use Heptacom\HeptaConnect\Core\Test\Fixture\FaultyStreamWrapper;
use Heptacom\HeptaConnect\Core\Test\Fixture\PathEchoStreamWrapper;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\File\Filesystem\RewritePathStreamWrapper
 */
final class RewritePathStreamWrapperTest extends TestCase
{
    private const SCHEME = 'heptaconnect-rewrite-path-test';

    private string $directory;

    private int $errorReporting;

    /**
     * @var string[]
     */
    private array $registeredSchemes = [];

    /**
     * @var string[]
     */
    private array $warnings = [];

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

        // the wrapper reports failures as user warnings, other errors shall fail like in the wrapped stream
        $this->errorReporting = \error_reporting(\E_ALL);
        \set_error_handler(function (int $level, string $message): bool {
            if ((\error_reporting() & $level) === 0) {
                return false;
            }

            if ($level === \E_USER_WARNING) {
                $this->warnings[] = $message;

                return true;
            }

            throw new \ErrorException($message, 0, $level);
        });
    }

    protected function tearDown(): void
    {
        \restore_error_handler();
        \error_reporting($this->errorReporting);
        \stream_wrapper_unregister(self::SCHEME);

        foreach ($this->registeredSchemes as $scheme) {
            \stream_wrapper_unregister($scheme);
        }

        $this->removeDirectory($this->directory);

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

    public function testFileOperationsArePassedToTheRewrittenPath(): void
    {
        $handle = \fopen($this->url('file.txt'), 'w+b');

        static::assertIsResource($handle);
        static::assertSame(11, \fwrite($handle, 'hello world'));
        static::assertTrue(\fflush($handle));
        static::assertTrue(\flock($handle, \LOCK_EX));
        static::assertTrue(\flock($handle, \LOCK_UN));
        static::assertSame(0, \fseek($handle, 6));
        static::assertSame('world', \fread($handle, 100));
        static::assertTrue(\feof($handle));
        static::assertTrue(\ftruncate($handle, 5));
        static::assertSame(5, \fstat($handle)['size']);
        static::assertFalse(\stream_set_timeout($handle, 1));
        static::assertTrue(\fclose($handle));

        static::assertStringEqualsFile($this->directory . '/file.txt', 'hello');
        static::assertSame(5, \stat($this->url('file.txt'))['size']);
        static::assertSame(5, \filesize($this->url('file.txt')));
        static::assertTrue(\is_file($this->url('file.txt')));
        static::assertFileDoesNotExist($this->url('missing.txt'));
        static::assertSame([], $this->warnings);
    }

    public function testOpeningAMissingFileFails(): void
    {
        static::assertFalse(@\fopen($this->url('missing.txt'), 'rb'));
        static::assertSame([], $this->warnings);
    }

    public function testOpenedFileIsCastAndInvalidSizesAreRefused(): void
    {
        $wrapper = new RewritePathStreamWrapper();
        $openedPath = null;

        static::assertTrue($wrapper->stream_open($this->url('file.txt'), 'w+b', 0, $openedPath));
        static::assertIsResource($wrapper->stream_cast(\STREAM_CAST_AS_STREAM));
        static::assertSame(5, $wrapper->stream_write('hello'));
        static::assertFalse($wrapper->stream_truncate(-1));
        static::assertTrue($wrapper->stream_seek(0, \SEEK_SET));
        static::assertFalse($wrapper->stream_read(0));
        static::assertSame('hello', $wrapper->stream_read(5));
        static::assertTrue($wrapper->stream_truncate(0));
        static::assertSame(0, $wrapper->stream_stat()['size']);
        $wrapper->stream_close();

        static::assertSame([], $this->warnings);
    }

    public function testRewindingAnOpenedDirectoryIsReported(): void
    {
        $wrapper = new RewritePathStreamWrapper();

        static::assertTrue($wrapper->dir_opendir($this->url('.'), 0));
        static::assertTrue($wrapper->dir_rewinddir());
        static::assertTrue($wrapper->dir_closedir());
        static::assertSame([], $this->warnings);
    }

    public function testFileOperationsFailSilentlyWithoutOpenedFile(): void
    {
        $wrapper = new RewritePathStreamWrapper();

        static::assertFalse($wrapper->stream_cast(\STREAM_CAST_AS_STREAM));
        static::assertFalse($wrapper->stream_eof());
        static::assertFalse($wrapper->stream_flush());
        static::assertFalse($wrapper->stream_lock(\LOCK_SH));
        static::assertFalse($wrapper->stream_read(1));
        static::assertFalse($wrapper->stream_seek(0));
        static::assertFalse($wrapper->stream_set_option(\STREAM_OPTION_BLOCKING, 1, 0));
        static::assertFalse($wrapper->stream_stat());
        static::assertSame(0, $wrapper->stream_tell());
        static::assertFalse($wrapper->stream_truncate(0));
        static::assertSame(0, $wrapper->stream_write('data'));
        $wrapper->stream_close();

        static::assertFalse($wrapper->dir_readdir());
        static::assertFalse($wrapper->dir_rewinddir());
        static::assertFalse($wrapper->dir_closedir());
        static::assertSame([], $this->warnings);
    }

    public function testFailuresOfTheRewrittenFileAreReportedAsWarnings(): void
    {
        $scheme = $this->registerWrapper(RewritePathStreamWrapper::class, [
            'protocol' => [
                'set' => $this->registerWrapper(FaultyStreamWrapper::class, []),
            ],
        ]);
        $wrapper = new RewritePathStreamWrapper();
        $openedPath = null;

        static::assertTrue($wrapper->stream_open($scheme . '://file', 'r+b', 0, $openedPath));

        $this->assertWarnedFailure('faulty stream_eof', false, static fn () => $wrapper->stream_eof());
        $this->assertWarnedFailure('faulty stream_flush', false, static fn () => $wrapper->stream_flush());
        $this->assertWarnedFailure('faulty stream_lock', false, static fn () => $wrapper->stream_lock(\LOCK_SH));
        $this->assertWarnedFailure('faulty stream_read', false, static fn () => $wrapper->stream_read(1));
        $this->assertWarnedFailure('faulty stream_seek', false, static fn () => $wrapper->stream_seek(1));
        $this->assertWarnedFailure('faulty stream_stat', false, static fn () => $wrapper->stream_stat());
        $this->assertWarnedFailure('faulty stream_truncate', false, static fn () => $wrapper->stream_truncate(1));
        $this->assertWarnedFailure('faulty stream_write', 0, static fn () => $wrapper->stream_write('data'));
        $this->assertWarnedFailure('faulty stream_close', null, static fn () => $wrapper->stream_close());
    }

    public function testFailuresOfTheRewrittenDirectoryAreReportedAsWarnings(): void
    {
        $scheme = $this->registerWrapper(RewritePathStreamWrapper::class, [
            'protocol' => [
                'set' => $this->registerWrapper(FaultyStreamWrapper::class, []),
            ],
        ]);
        $wrapper = new RewritePathStreamWrapper();

        static::assertTrue($wrapper->dir_opendir($scheme . '://directory', 0));

        $this->assertWarnedFailure('faulty dir_readdir', false, static fn () => $wrapper->dir_readdir());
        $this->assertWarnedFailure('faulty dir_rewinddir', false, static fn () => $wrapper->dir_rewinddir());
        $this->assertWarnedFailure('faulty dir_closedir', false, static fn () => $wrapper->dir_closedir());
    }

    public function testFailuresOfTheRewrittenNodeAreReportedAsWarnings(): void
    {
        $scheme = $this->registerWrapper(RewritePathStreamWrapper::class, [
            'protocol' => [
                'set' => $this->registerWrapper(FaultyStreamWrapper::class, []),
            ],
        ]);
        $wrapper = new RewritePathStreamWrapper();
        $openedPath = null;

        $this->assertWarnedFailure('faulty stream_open', false, static fn () => $wrapper->stream_open($scheme . '://broken', 'rb', 0, $openedPath));
        $this->assertWarnedFailure('faulty dir_opendir', false, static fn () => $wrapper->dir_opendir($scheme . '://broken', 0));
        $this->assertWarnedFailure('faulty url_stat', false, static fn () => $wrapper->url_stat($scheme . '://broken', 0));
        $this->assertWarnedFailure('faulty stream_metadata', false, static fn () => $wrapper->stream_metadata($scheme . '://file', \STREAM_META_TOUCH, []));
        $this->assertWarnedFailure('faulty mkdir', false, static fn () => $wrapper->mkdir($scheme . '://directory', 0777, 0));
        $this->assertWarnedFailure('faulty rename', false, static fn () => $wrapper->rename($scheme . '://file', $scheme . '://other'));
        $this->assertWarnedFailure('faulty rmdir', false, static fn () => $wrapper->rmdir($scheme . '://directory', 0));
        $this->assertWarnedFailure('faulty unlink', false, static fn () => $wrapper->unlink($scheme . '://file'));

        $this->warnings = [];

        static::assertFalse($wrapper->url_stat($scheme . '://broken', \STREAM_URL_STAT_QUIET));
        static::assertSame([], $this->warnings);
    }

    public function testTouchSetsModificationAndAccessTime(): void
    {
        $file = $this->directory . '/touched.txt';

        static::assertTrue(\touch($this->url('touched.txt'), 1000000000, 1100000000));
        \clearstatcache();
        static::assertSame(1000000000, \filemtime($file));
        static::assertSame(1100000000, \fileatime($file));

        $before = \time();
        $wrapper = new RewritePathStreamWrapper();

        static::assertTrue($wrapper->stream_metadata($this->url('touched.txt'), \STREAM_META_TOUCH, [1200000000]));
        \clearstatcache();
        static::assertSame(1200000000, \filemtime($file));
        static::assertGreaterThanOrEqual($before, \fileatime($file));

        static::assertTrue(\touch($this->url('created.txt')));
        \clearstatcache();
        static::assertGreaterThanOrEqual($before, \filemtime($this->directory . '/created.txt'));
        static::assertSame([], $this->warnings);
    }

    public function testChangesPermissionsAndOwnership(): void
    {
        $file = $this->directory . '/file.txt';
        \touch($file);

        static::assertTrue(\chmod($this->url('file.txt'), 0600));
        \clearstatcache();
        static::assertSame(0600, \fileperms($file) & 0777);
        static::assertTrue(\chown($this->url('file.txt'), \fileowner($file)));
        static::assertTrue(\chgrp($this->url('file.txt'), \filegroup($file)));
        static::assertSame([], $this->warnings);
    }

    public function testMetadataWithUnexpectedValueTypesFails(): void
    {
        $url = $this->url('file.txt');
        \touch($this->directory . '/file.txt');
        $wrapper = new RewritePathStreamWrapper();

        static::assertFalse($wrapper->stream_metadata($url, \STREAM_META_OWNER_NAME, 1));
        static::assertFalse($wrapper->stream_metadata($url, \STREAM_META_OWNER, 'root'));
        static::assertFalse($wrapper->stream_metadata($url, \STREAM_META_GROUP_NAME, 1));
        static::assertFalse($wrapper->stream_metadata($url, \STREAM_META_GROUP, 'wheel'));
        static::assertSame([
            'Parameter is expected to be string',
            'Parameter is expected to be int',
            'Parameter is expected to be string',
            'Parameter is expected to be int',
        ], $this->warnings);

        $this->warnings = [];

        static::assertFalse($wrapper->stream_metadata($url, 0, null));
        static::assertSame([], $this->warnings);
    }

    public function testMkdirCreatesDirectories(): void
    {
        static::assertTrue(\mkdir($this->url('a/b/c'), 0777, true));
        static::assertDirectoryExists($this->directory . '/a/b/c');
        static::assertTrue(\mkdir($this->url('a/d')));
        static::assertDirectoryExists($this->directory . '/a/d');
        static::assertTrue(\mkdir($this->url('a')));
        static::assertSame([], $this->warnings);

        static::assertFalse(\mkdir($this->url('x/y')));
        static::assertDirectoryDoesNotExist($this->directory . '/x');
        static::assertSame(['Unable to create directory: ' . $this->url('x/y')], $this->warnings);
    }

    public function testRenamesAndRemovesFilesAndDirectories(): void
    {
        \file_put_contents($this->directory . '/from.txt', 'content');
        \mkdir($this->directory . '/directory');

        static::assertTrue(\rename($this->url('from.txt'), $this->url('to.txt')));
        static::assertFileDoesNotExist($this->directory . '/from.txt');
        static::assertStringEqualsFile($this->directory . '/to.txt', 'content');
        static::assertFalse(\rename($this->url('from.txt'), $this->url('again.txt')));
        static::assertFileDoesNotExist($this->directory . '/again.txt');

        static::assertTrue(\unlink($this->url('to.txt')));
        static::assertFileDoesNotExist($this->directory . '/to.txt');
        static::assertFalse(\unlink($this->url('to.txt')));

        static::assertTrue(\rmdir($this->url('directory')));
        static::assertDirectoryDoesNotExist($this->directory . '/directory');
        static::assertFalse(\rmdir($this->url('directory')));
        static::assertSame([], $this->warnings);
    }

    public function testListsDirectories(): void
    {
        $scheme = $this->registerWrapper(RewritePathStreamWrapper::class, [
            'protocol' => [
                'set' => 'file',
            ],
        ]);
        $url = $scheme . '://' . $this->directory . '/list';
        \mkdir($this->directory . '/list');
        \touch($this->directory . '/list/a.txt');
        \touch($this->directory . '/list/b.txt');

        static::assertSame(['.', '..', 'a.txt', 'b.txt'], \scandir($url));

        $handle = \opendir($url);
        $first = \readdir($handle);
        \readdir($handle);
        \rewinddir($handle);
        static::assertSame($first, \readdir($handle));
        \closedir($handle);

        $wrapper = new RewritePathStreamWrapper();

        static::assertTrue($wrapper->dir_opendir($url, 0));
        static::assertTrue($wrapper->dir_closedir());
        static::assertFalse($wrapper->dir_closedir());
        static::assertFalse(@\opendir($url . '/missing'));
        static::assertSame([], $this->warnings);
    }

    public function testOptionsAreReadFromTheGivenContext(): void
    {
        $scheme = $this->registerWrapper(RewritePathStreamWrapper::class, []);
        $context = \stream_context_create([
            $scheme => [
                'protocol' => [
                    'set' => 'file',
                ],
            ],
        ]);
        $url = $scheme . '://' . $this->directory . '/context.txt';

        static::assertSame(4, \file_put_contents($url, 'data', 0, $context));
        static::assertSame('data', \file_get_contents($url, false, $context));
        static::assertSame([], $this->warnings);
    }

    public function testProtocolIsReplaced(): void
    {
        $echo = $this->registerWrapper(PathEchoStreamWrapper::class, []);
        $scheme = $this->registerWrapper(RewritePathStreamWrapper::class, [
            'protocol' => [
                'set' => $echo,
            ],
        ]);

        static::assertSame($echo . '://path/file.txt', \file_get_contents($scheme . '://path/file.txt'));
        static::assertSame($echo . '://nested://url', \file_get_contents($scheme . '://nested://url'));
    }

    public function testProtocolIsPrepended(): void
    {
        $scheme = 'hc-test-' . \bin2hex(\random_bytes(6));
        $this->registerWrapperAs('echo-' . $scheme, PathEchoStreamWrapper::class, []);
        $this->registerWrapperAs($scheme, RewritePathStreamWrapper::class, [
            'protocol' => [
                'prepend' => 'echo-',
            ],
        ]);

        static::assertSame('echo-' . $scheme . '://file.txt', \file_get_contents($scheme . '://file.txt'));
    }

    public function testProtocolIsAppended(): void
    {
        $scheme = 'hc-test-' . \bin2hex(\random_bytes(6));
        $this->registerWrapperAs($scheme . '-echo', PathEchoStreamWrapper::class, []);
        $this->registerWrapperAs($scheme, RewritePathStreamWrapper::class, [
            'protocol' => [
                'append' => '-echo',
            ],
        ]);

        static::assertSame($scheme . '-echo://file.txt', \file_get_contents($scheme . '://file.txt'));
    }

    public function testPathIsReplaced(): void
    {
        $echo = $this->registerWrapper(PathEchoStreamWrapper::class, []);
        $scheme = $this->registerWrapper(RewritePathStreamWrapper::class, [
            'protocol' => [
                'set' => $echo,
            ],
            'path' => [
                'set' => 'fixed/file.txt',
                'prepend' => 'ignored/',
                'append' => '.ignored',
            ],
        ]);

        static::assertSame($echo . '://fixed/file.txt', \file_get_contents($scheme . '://any/file.txt'));
    }

    public function testPathIsPrependedAndAppended(): void
    {
        $echo = $this->registerWrapper(PathEchoStreamWrapper::class, []);
        $scheme = $this->registerWrapper(RewritePathStreamWrapper::class, [
            'protocol' => [
                'set' => $echo,
            ],
            'path' => [
                'prepend' => 'base-',
                'append' => '.txt',
            ],
        ]);

        static::assertSame($echo . '://base-file.txt', \file_get_contents($scheme . '://file'));
        static::assertSame($echo . '://base-/file.txt', \file_get_contents($scheme . ':///file'));
    }

    public function testPathIsPrependedWithoutAppending(): void
    {
        $echo = $this->registerWrapper(PathEchoStreamWrapper::class, []);
        $scheme = $this->registerWrapper(RewritePathStreamWrapper::class, [
            'protocol' => [
                'set' => $echo,
            ],
            'path' => [
                'prepend' => 'base/',
            ],
        ]);

        static::assertSame($echo . '://base/file', \file_get_contents($scheme . '://file'));
    }

    public function testPathIsAppendedWithoutPrepending(): void
    {
        $echo = $this->registerWrapper(PathEchoStreamWrapper::class, []);
        $scheme = $this->registerWrapper(RewritePathStreamWrapper::class, [
            'protocol' => [
                'set' => $echo,
            ],
            'path' => [
                'append' => '.txt',
            ],
        ]);

        static::assertSame($echo . '://file.txt', \file_get_contents($scheme . '://file'));
    }

    public function testPathIsPrependedWithSafeSeparator(): void
    {
        $echo = $this->registerWrapper(PathEchoStreamWrapper::class, []);
        $scheme = $this->registerWrapper(RewritePathStreamWrapper::class, [
            'protocol' => [
                'set' => $echo,
            ],
            'path' => [
                'prepend' => 'base//',
                'prepend_safe_separator' => true,
            ],
        ]);

        static::assertSame($echo . '://base/file', \file_get_contents($scheme . ':///file'));
        static::assertSame($echo . '://base/file', \file_get_contents($scheme . '://file'));
    }

    public function testDirectoryEntriesAreStrippedFromPrependedPath(): void
    {
        $echo = $this->registerWrapper(PathEchoStreamWrapper::class, [
            'entries' => ['/base/a.txt', '/base/b'],
        ]);
        $scheme = $this->registerWrapper(RewritePathStreamWrapper::class, [
            'protocol' => [
                'set' => $echo,
            ],
            'path' => [
                'prepend' => '/base/',
            ],
        ]);

        static::assertSame(['a.txt', 'b'], \scandir($scheme . '://'));
        static::assertSame([], $this->warnings);
    }

    public function testDirectoryEntriesAreStrippedFromPrependedPathWithSafeSeparator(): void
    {
        $echo = $this->registerWrapper(PathEchoStreamWrapper::class, [
            'entries' => ['/bäse/ä.txt', '/bäse/b'],
        ]);
        $scheme = $this->registerWrapper(RewritePathStreamWrapper::class, [
            'protocol' => [
                'set' => $echo,
            ],
            'path' => [
                'prepend' => '/bäse',
                'prepend_safe_separator' => true,
            ],
        ]);

        static::assertSame(['/b', '/ä.txt'], \scandir($scheme . '://'));
        static::assertSame([], $this->warnings);
    }

    public function testDirectoryEntriesAreStrippedFromAppendedPath(): void
    {
        $echo = $this->registerWrapper(PathEchoStreamWrapper::class, [
            'entries' => ['ä.tüt', 'other.md'],
        ]);
        $scheme = $this->registerWrapper(RewritePathStreamWrapper::class, [
            'protocol' => [
                'set' => $echo,
            ],
            'path' => [
                'append' => '.tüt',
            ],
        ]);

        static::assertSame(['other.md', 'ä'], \scandir($scheme . '://'));
        static::assertSame([], $this->warnings);
    }

    private function assertWarnedFailure(string $expectedWarning, $expectedResult, \Closure $operation): void
    {
        $this->warnings = [];

        static::assertSame($expectedResult, $operation());
        static::assertContains($expectedWarning, $this->warnings);
    }

    private function url(string $path): string
    {
        return self::SCHEME . '://' . $path;
    }

    private function registerWrapper(string $class, array $options): string
    {
        $scheme = 'hc-test-' . \bin2hex(\random_bytes(6));
        $this->registerWrapperAs($scheme, $class, $options);

        return $scheme;
    }

    private function registerWrapperAs(string $scheme, string $class, array $options): void
    {
        \stream_wrapper_register($scheme, $class);
        $this->registeredSchemes[] = $scheme;

        if ($options !== []) {
            \stream_context_set_default([
                $scheme => $options,
            ]);
        }
    }

    private function removeDirectory(string $directory): void
    {
        foreach (\scandir($directory) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $directory . '/' . $entry;

            if (\is_dir($path) && !\is_link($path)) {
                $this->removeDirectory($path);
            } else {
                \unlink($path);
            }
        }

        \rmdir($directory);
    }
}
