<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\File;

use Heptacom\HeptaConnect\Core\File\FileReferenceFactory;
use Heptacom\HeptaConnect\Core\File\Reference\ContentsFileReference;
use Heptacom\HeptaConnect\Core\File\Reference\PublicUrlFileReference;
use Heptacom\HeptaConnect\Core\File\Reference\RequestFileReference;
use Heptacom\HeptaConnect\Core\Storage\Contract\RequestStorageContract;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\NormalizationRegistryContract;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\NormalizerInterface;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\SerializableStream;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\FileReferenceRequestKeyInterface;
use Http\Discovery\Psr17FactoryDiscovery;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\File\FileReferenceFactory
 * @covers \Heptacom\HeptaConnect\Core\File\Reference\ContentsFileReference
 * @covers \Heptacom\HeptaConnect\Core\File\Reference\PublicUrlFileReference
 * @covers \Heptacom\HeptaConnect\Core\File\Reference\RequestFileReference
 * @covers \Heptacom\HeptaConnect\Dataset\Base\File\FileReferenceContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\SerializableStream
 */
final class FileReferenceFactoryTest extends TestCase
{
    public function testPublicUrlIsReferenced(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $factory = $this->createFactory($portalNodeKey, $this->createMock(NormalizationRegistryContract::class));

        $reference = $factory->fromPublicUrl('https://heptaconnect.io/file.pdf');

        static::assertInstanceOf(PublicUrlFileReference::class, $reference);
        static::assertSame($portalNodeKey, $reference->getPortalNodeKey());
        static::assertSame('https://heptaconnect.io/file.pdf', $reference->getPublicUrl());
    }

    public function testRequestIsPersistedAndReferencedByItsKey(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $request = Psr17FactoryDiscovery::findRequestFactory()->createRequest('GET', 'https://heptaconnect.io/file.pdf');
        $requestKey = $this->createMock(FileReferenceRequestKeyInterface::class);
        $requestStorage = $this->createMock(RequestStorageContract::class);
        $requestStorage->expects(static::once())
            ->method('persist')
            ->with($portalNodeKey, $request)
            ->willReturn($requestKey);

        $factory = new FileReferenceFactory(
            $portalNodeKey,
            Psr17FactoryDiscovery::findStreamFactory(),
            $this->createMock(NormalizationRegistryContract::class),
            $requestStorage
        );

        $reference = $factory->fromRequest($request);

        static::assertInstanceOf(RequestFileReference::class, $reference);
        static::assertSame($portalNodeKey, $reference->getPortalNodeKey());
        static::assertSame($requestKey, $reference->getRequestId());
    }

    public function testContentsAreNormalizedFromTheirStart(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $normalizer = $this->createMock(NormalizerInterface::class);
        $normalizer->method('getType')->willReturn('test-stream');
        $normalizer->method('normalize')
            ->willReturnCallback(static fn (SerializableStream $stream): string => 'normalized:' . $stream->getContents());
        $normalizationRegistry = $this->createMock(NormalizationRegistryContract::class);
        $normalizationRegistry->method('getNormalizer')
            ->with(static::isInstanceOf(SerializableStream::class))
            ->willReturn($normalizer);

        $factory = $this->createFactory($portalNodeKey, $normalizationRegistry);
        $reference = $factory->fromContents('contents', 'text/plain');

        static::assertInstanceOf(ContentsFileReference::class, $reference);
        static::assertSame($portalNodeKey, $reference->getPortalNodeKey());
        static::assertSame('normalized:contents', $reference->getNormalizedStream());
        static::assertSame('test-stream', $reference->getNormalizationType());
        static::assertSame('text/plain', $reference->getMimeType());
        static::assertSame('application/octet-stream', $factory->fromContents('contents')->getMimeType());
    }

    public function testContentsCanNotBeReferencedWithoutStreamNormalizer(): void
    {
        $normalizationRegistry = $this->createMock(NormalizationRegistryContract::class);
        $normalizationRegistry->method('getNormalizer')->willReturn(null);

        $factory = $this->createFactory($this->createMock(PortalNodeKeyInterface::class), $normalizationRegistry);

        static::expectException(\LogicException::class);
        static::expectExceptionCode(1647788744);

        $factory->fromContents('contents');
    }

    public function testContentsCanNotBeReferencedWhenTheyAreNotNormalizedToAString(): void
    {
        $normalizer = $this->createMock(NormalizerInterface::class);
        $normalizer->method('normalize')->willReturn(['contents']);
        $normalizationRegistry = $this->createMock(NormalizationRegistryContract::class);
        $normalizationRegistry->method('getNormalizer')->willReturn($normalizer);

        $factory = $this->createFactory($this->createMock(PortalNodeKeyInterface::class), $normalizationRegistry);

        static::expectException(\LogicException::class);
        static::expectExceptionCode(1648315863);

        $factory->fromContents('contents');
    }

    private function createFactory(
        PortalNodeKeyInterface $portalNodeKey,
        NormalizationRegistryContract $normalizationRegistry
    ): FileReferenceFactory {
        // the created stream points behind its contents, like after writing them
        $streamFactory = new class() implements StreamFactoryInterface {
            public function createStream(string $content = ''): StreamInterface
            {
                $result = Psr17FactoryDiscovery::findStreamFactory()->createStream($content);
                $result->seek(0, \SEEK_END);

                return $result;
            }

            public function createStreamFromFile(string $filename, string $mode = 'r'): StreamInterface
            {
                return Psr17FactoryDiscovery::findStreamFactory()->createStreamFromFile($filename, $mode);
            }

            public function createStreamFromResource($resource): StreamInterface
            {
                return Psr17FactoryDiscovery::findStreamFactory()->createStreamFromResource($resource);
            }
        };

        return new FileReferenceFactory(
            $portalNodeKey,
            $streamFactory,
            $normalizationRegistry,
            $this->createMock(RequestStorageContract::class)
        );
    }
}
