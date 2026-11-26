<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\File\Filesystem;

use Heptacom\HeptaConnect\Core\File\Filesystem\StreamUriSchemePathConverter;
use Heptacom\HeptaConnect\Portal\Base\File\Filesystem\Exception\UnexpectedFormatOfUriException;
use Http\Discovery\Psr17FactoryDiscovery;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\File\Filesystem\StreamUriSchemePathConverter
 * @covers \Heptacom\HeptaConnect\Portal\Base\File\Filesystem\Exception\UnexpectedFormatOfUriException
 */
final class StreamUriSchemePathConverterTest extends TestCase
{
    /**
     * @dataProvider provideUrisOfPaths
     */
    public function testConvertsPathToUri(string $path, string $uri): void
    {
        static::assertSame($uri, $this->createConverter()->convertToUri($path));
    }

    /**
     * @dataProvider provideInvalidPaths
     */
    public function testRejectsPathThatIsNoPlainPath(string $path, int $code): void
    {
        try {
            $this->createConverter()->convertToUri($path);
            static::fail('Expected an exception');
        } catch (UnexpectedFormatOfUriException $exception) {
            static::assertSame($code, $exception->getCode());
            static::assertSame($path, $exception->getArgument());
            static::assertSame('path', $exception->getFormat());
        }
    }

    /**
     * @dataProvider providePathsOfUris
     */
    public function testConvertsUriToPath(string $uri, string $path): void
    {
        static::assertSame($path, $this->createConverter()->convertToPath($uri));
    }

    /**
     * @dataProvider provideInvalidUris
     */
    public function testRejectsUriOfOtherFormat(string $uri, int $code): void
    {
        try {
            $this->createConverter()->convertToPath($uri);
            static::fail('Expected an exception');
        } catch (UnexpectedFormatOfUriException $exception) {
            static::assertSame($code, $exception->getCode());
            static::assertSame($uri, $exception->getArgument());
            static::assertSame('scheme://path', $exception->getFormat());
        }
    }

    public function provideUrisOfPaths(): iterable
    {
        yield ['file.txt', 'hc-scheme://file.txt'];
        yield ['/file.txt', 'hc-scheme://file.txt'];
        yield ['directory/sub/File.TXT', 'hc-scheme://directory/sub/File.TXT'];
        yield ['//host/file.txt', 'hc-scheme://host/file.txt'];
        yield ['//host', 'hc-scheme://host'];
        yield ['', 'hc-scheme://'];
    }

    public function provideInvalidPaths(): iterable
    {
        yield [':123/file.txt', 1666942800];
        yield ['http://host/file.txt', 1666942801];
        yield ['//host:123/file.txt', 1666942802];
        yield ['file.txt?query=1', 1666942803];
        yield ['file.txt#fragment', 1666942804];
    }

    public function providePathsOfUris(): iterable
    {
        yield ['hc-scheme://file.txt', 'file.txt'];
        yield ['hc-scheme://directory/sub/File.TXT', 'directory/sub/File.TXT'];
        yield ['hc-scheme://directory/', 'directory/'];
    }

    public function provideInvalidUris(): iterable
    {
        yield ['hc-scheme://host:99999/file.txt', 1666942810];
        yield ['http://host/file.txt', 1666942811];
        yield ['hc-scheme://host:123/file.txt', 1666942812];
        yield ['hc-scheme://host/file.txt?query=1', 1666942813];
        yield ['hc-scheme://host/file.txt#fragment', 1666942814];
    }

    private function createConverter(): StreamUriSchemePathConverter
    {
        return new StreamUriSchemePathConverter(Psr17FactoryDiscovery::findUriFactory(), 'hc-scheme');
    }
}
