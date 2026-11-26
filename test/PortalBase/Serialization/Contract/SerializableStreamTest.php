<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Serialization\Contract;

use Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\SerializableStream;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Exception\StreamCopyException;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\LimitedMemoryStreamWrapper;
use Http\Discovery\Psr17FactoryDiscovery;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\StreamInterface;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\SerializableStream
 * @covers \Heptacom\HeptaConnect\Portal\Base\Serialization\Exception\StreamCopyException
 */
final class SerializableStreamTest extends TestCase
{
    public function testCopyOfASeekableStreamKeepsItsPosition(): void
    {
        $stream = Psr17FactoryDiscovery::findStreamFactory()->createStream('foobar');
        $stream->seek(3);
        $serializable = new SerializableStream($stream);

        $copy = $serializable->copy();

        static::assertSame('bar', $copy->getContents());
        static::assertSame(3, $serializable->tell());
        static::assertSame('bar', $serializable->getContents());
        static::assertSame('foobar', (string) $serializable);
    }

    public function testCopyOfANonSeekableStreamBuffersItsContent(): void
    {
        $sockets = \stream_socket_pair(\STREAM_PF_UNIX, \STREAM_SOCK_STREAM, \STREAM_IPPROTO_IP);
        static::assertIsArray($sockets);
        \fwrite($sockets[0], 'foobar');
        \fclose($sockets[0]);
        $serializable = new SerializableStream(Psr17FactoryDiscovery::findStreamFactory()->createStreamFromResource($sockets[1]));

        $copy = $serializable->copy();

        static::assertSame('foobar', $copy->getContents());
        static::assertSame('foobar', $serializable->getContents());
        static::assertTrue($serializable->isSeekable());
    }

    public function testCopyFailsOnADetachedStream(): void
    {
        $stream = $this->createMock(StreamInterface::class);
        $stream->method('detach')->willReturn(null);

        $this->expectException(StreamCopyException::class);
        $this->expectExceptionCode(1636887426);
        $this->expectExceptionMessage('Copying stream failed');

        (new SerializableStream($stream))->copy();
    }

    public function testCopyFailsWithoutAPosition(): void
    {
        $resource = \fopen('/dev/null', 'rb');
        static::assertIsResource($resource);
        $stream = $this->createMock(StreamInterface::class);
        $stream->method('detach')->willReturn($resource);

        try {
            (new SerializableStream($stream))->copy();
            static::fail('A stream without position is expected to fail');
        } catch (StreamCopyException $exception) {
            static::assertSame(1636887427, $exception->getCode());
        } finally {
            \fclose($resource);
        }
    }

    public function testCopyFailsWithoutATemporaryStreamForTheCopy(): void
    {
        $serializable = new SerializableStream(Psr17FactoryDiscovery::findStreamFactory()->createStream('foobar'));

        static::assertSame(1636887428, $this->getCodeOfFailingCopy($serializable, 0));
    }

    public function testCopyFailsWithoutATemporaryStreamToBufferANonSeekableStream(): void
    {
        $sockets = \stream_socket_pair(\STREAM_PF_UNIX, \STREAM_SOCK_STREAM, \STREAM_IPPROTO_IP);
        static::assertIsArray($sockets);
        \fwrite($sockets[0], 'foobar');
        \fclose($sockets[0]);
        $serializable = new SerializableStream(Psr17FactoryDiscovery::findStreamFactory()->createStreamFromResource($sockets[1]));

        static::assertSame(1636887429, $this->getCodeOfFailingCopy($serializable, 1));
    }

    public function testStateChangesAreDelegated(): void
    {
        $stream = $this->createMock(StreamInterface::class);
        $stream->expects(static::once())->method('seek')->with(3, \SEEK_END);
        $stream->expects(static::once())->method('rewind');
        $stream->expects(static::once())->method('close');
        $serializable = new SerializableStream($stream);

        $serializable->seek(3, \SEEK_END);
        $serializable->rewind();
        $serializable->close();
    }

    private function getCodeOfFailingCopy(SerializableStream $serializable, int $allowedOpens): ?int
    {
        Psr17FactoryDiscovery::findStreamFactory();
        LimitedMemoryStreamWrapper::$allowedOpens = $allowedOpens;
        $errorReporting = \error_reporting(\E_ALL & ~\E_WARNING);
        \stream_wrapper_unregister('php');
        \stream_wrapper_register('php', LimitedMemoryStreamWrapper::class);

        try {
            $serializable->copy();
        } catch (StreamCopyException $exception) {
            return $exception->getCode();
        } finally {
            \stream_wrapper_restore('php');
            \error_reporting($errorReporting);
        }

        return null;
    }
}
