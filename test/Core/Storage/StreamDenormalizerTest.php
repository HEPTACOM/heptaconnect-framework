<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Storage;

use Heptacom\HeptaConnect\Core\Storage\Contract\StreamPathContract;
use Heptacom\HeptaConnect\Core\Storage\Normalizer\StreamDenormalizer;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\SerializableStream;
use Http\Discovery\Psr17FactoryDiscovery;
use League\Flysystem\Adapter\NullAdapter;
use League\Flysystem\Filesystem;
use League\Flysystem\FilesystemInterface;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\StreamFactoryInterface;
use Symfony\Component\Serializer\Exception\UnexpectedValueException;

/**
 * @covers \Heptacom\HeptaConnect\Core\Storage\Contract\StreamPathContract
 * @covers \Heptacom\HeptaConnect\Core\Storage\Normalizer\StreamDenormalizer
 * @covers \Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\SerializableStream
 */
final class StreamDenormalizerTest extends TestCase
{
    public function testNullStream(): void
    {
        $denorm = new StreamDenormalizer(new Filesystem(new NullAdapter()), new StreamPathContract());

        static::assertFalse($denorm->supportsDenormalization(null, $denorm->getType()));
        static::expectException(UnexpectedValueException::class);
        static::expectExceptionCode(1634868818);
        static::expectExceptionMessage('data is null');
        $denorm->denormalize(null, $denorm->getType());
    }

    public function testEmptyStreamReference(): void
    {
        $denorm = new StreamDenormalizer(new Filesystem(new NullAdapter()), new StreamPathContract());

        static::assertFalse($denorm->supportsDenormalization('', $denorm->getType()));
        static::expectException(UnexpectedValueException::class);
        static::expectExceptionCode(1634868819);
        static::expectExceptionMessage('data is empty');
        $denorm->denormalize('', $denorm->getType());
    }

    public function testStoredFileIsReadAsStream(): void
    {
        $resource = \fopen('php://temp', 'w+b');
        \fwrite($resource, 'contents');
        \rewind($resource);
        $filesystem = $this->createMock(FilesystemInterface::class);
        $filesystem->expects(static::once())
            ->method('readStream')
            ->with((new StreamPathContract())->buildPath('abcdef'))
            ->willReturn($resource);
        $streamFactory = $this->createMock(StreamFactoryInterface::class);
        $streamFactory->expects(static::once())
            ->method('createStreamFromResource')
            ->with($resource)
            ->willReturnCallback(static fn ($resource) => Psr17FactoryDiscovery::findStreamFactory()->createStreamFromResource($resource));

        $denorm = new StreamDenormalizer($filesystem, new StreamPathContract(), $streamFactory);
        $stream = $denorm->denormalize('abcdef', $denorm->getType());

        static::assertInstanceOf(SerializableStream::class, $stream);
        static::assertSame('contents', (string) $stream);
    }

    public function testUnreadableFileFails(): void
    {
        $filesystem = $this->createMock(FilesystemInterface::class);
        $filesystem->method('readStream')->willReturn(false);
        $denorm = new StreamDenormalizer($filesystem, new StreamPathContract());

        static::expectException(UnexpectedValueException::class);
        static::expectExceptionCode(1637101289);

        $denorm->denormalize('abcdef', $denorm->getType());
    }

    public function testOtherTypesAreNotSupported(): void
    {
        $filesystem = $this->createMock(FilesystemInterface::class);
        $filesystem->method('has')->willReturn(true);
        $denorm = new StreamDenormalizer($filesystem, new StreamPathContract());

        static::assertSame('stream', $denorm->getType());
        static::assertFalse($denorm->supportsDenormalization('abcdef', 'serializable'));
        static::assertFalse($denorm->supportsDenormalization('', 'serializable'));
    }
}
