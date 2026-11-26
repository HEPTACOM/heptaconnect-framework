<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Storage;

use Heptacom\HeptaConnect\Core\Component\LogMessage;
use Heptacom\HeptaConnect\Core\Storage\Contract\StreamPathContract;
use Heptacom\HeptaConnect\Core\Storage\Normalizer\StreamNormalizer;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\SerializableStream;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Exception\InvalidArgumentException;
use Http\Discovery\Psr17FactoryDiscovery;
use League\Flysystem\Adapter\NullAdapter;
use League\Flysystem\Filesystem;
use League\Flysystem\FilesystemInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Component\LogMessage
 * @covers \Heptacom\HeptaConnect\Core\Storage\Contract\StreamPathContract
 * @covers \Heptacom\HeptaConnect\Core\Storage\Normalizer\StreamNormalizer
 * @covers \Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\SerializableStream
 */
final class StreamNormalizerTest extends TestCase
{
    public function testLogging(): void
    {
        $logger = new class() extends AbstractLogger {
            private array $messages = [];

            private array $contexts = [];

            public function getMessages(): array
            {
                return $this->messages;
            }

            public function getContexts(): array
            {
                return $this->contexts;
            }

            public function log($level, $message, array $context = []): void
            {
                $this->messages[] = $message;
                $this->contexts[] = $context;
            }
        };

        $streamFactory = Psr17FactoryDiscovery::findStreamFactory();
        $stream = new SerializableStream($streamFactory->createStream(''));
        $norm = new StreamNormalizer(new Filesystem(new NullAdapter()), new StreamPathContract(), $logger);

        static::assertTrue($norm->supportsNormalization($stream, $norm->getType()));
        $norm->normalize($stream, $norm->getType(), [
            'mediaId' => '2928b1b2191f4ad7905c3a893ca39aaa',
        ]);

        static::assertContains('2928b1b2191f4ad7905c3a893ca39aaa', $logger->getContexts()[0]);
        static::assertContains(LogMessage::STORAGE_STREAM_NORMALIZER_CONVERTS_HINT_TO_FILENAME(), $logger->getMessages());
    }

    public function testOnlySerializableStreamsAreSupported(): void
    {
        $stream = Psr17FactoryDiscovery::findStreamFactory()->createStream('contents');
        $norm = new StreamNormalizer(new Filesystem(new NullAdapter()), new StreamPathContract(), $this->createMock(LoggerInterface::class));

        static::assertSame('stream', $norm->getType());
        static::assertTrue($norm->supportsNormalization(new SerializableStream($stream)));
        static::assertFalse($norm->supportsNormalization($stream));
        static::assertFalse($norm->supportsNormalization('contents'));

        static::expectException(InvalidArgumentException::class);
        static::expectExceptionCode(1637432853);

        $norm->normalize($stream);
    }

    public function testStreamIsStoredUnderAFilenameDerivedFromTheMediaId(): void
    {
        $filename = '29d64dff9739554ea7fa15a4e79c2bf0';
        $path = (new StreamPathContract())->buildPath($filename);
        $storedContents = null;
        $filesystem = $this->createMock(FilesystemInterface::class);
        $filesystem->expects(static::once())
            ->method('putStream')
            ->with($path, static::isType('resource'))
            ->willReturnCallback(static function (string $path, $resource) use (&$storedContents): bool {
                $storedContents = \stream_get_contents($resource);

                return true;
            });
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('debug')
            ->with(LogMessage::STORAGE_STREAM_NORMALIZER_CONVERTS_HINT_TO_FILENAME(), [
                'filename' => $filename,
                'path' => $path,
                'mediaId' => 'media-1',
                'code' => 1635462690,
            ]);

        $contents = Psr17FactoryDiscovery::findStreamFactory()->createStream('contents');
        // nyholm/psr7 1.0 leaves a created stream at its end
        $contents->rewind();
        $stream = new SerializableStream($contents);
        $norm = new StreamNormalizer($filesystem, new StreamPathContract(), $logger);

        static::assertSame($filename, $norm->normalize($stream, null, ['mediaId' => 'media-1']));
        static::assertSame('contents', $storedContents);
    }

    public function testStreamWithoutMediaIdIsStoredUnderARandomFilename(): void
    {
        $paths = [];
        $filesystem = $this->createMock(FilesystemInterface::class);
        $filesystem->method('putStream')
            ->willReturnCallback(static function (string $path) use (&$paths): bool {
                $paths[] = $path;

                return true;
            });
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::exactly(2))
            ->method('debug')
            ->with(static::anything(), static::callback(static fn (array $context): bool => $context['mediaId'] === null));

        $streamFactory = Psr17FactoryDiscovery::findStreamFactory();
        $norm = new StreamNormalizer($filesystem, new StreamPathContract(), $logger);
        $errorReporting = \error_reporting(\E_ALL);

        try {
            $first = $norm->normalize(new SerializableStream($streamFactory->createStream('contents')));
            $second = $norm->normalize(new SerializableStream($streamFactory->createStream('contents')));
        } finally {
            \error_reporting($errorReporting);
        }

        static::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $first);
        static::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $second);
        static::assertNotSame($first, $second);
        static::assertSame([
            (new StreamPathContract())->buildPath($first),
            (new StreamPathContract())->buildPath($second),
        ], $paths);
    }
}
