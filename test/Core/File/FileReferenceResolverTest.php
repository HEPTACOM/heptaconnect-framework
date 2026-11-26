<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\File;

use Heptacom\HeptaConnect\Core\Bridge\File\FileContentsUrlProviderInterface;
use Heptacom\HeptaConnect\Core\Bridge\File\FileRequestUrlProviderInterface;
use Heptacom\HeptaConnect\Core\File\FileReferenceResolver;
use Heptacom\HeptaConnect\Core\File\Reference\ContentsFileReference;
use Heptacom\HeptaConnect\Core\File\Reference\PublicUrlFileReference;
use Heptacom\HeptaConnect\Core\File\Reference\RequestFileReference;
use Heptacom\HeptaConnect\Core\File\ResolvedReference\ResolvedContentsFileReference;
use Heptacom\HeptaConnect\Core\File\ResolvedReference\ResolvedPublicUrlFileReference;
use Heptacom\HeptaConnect\Core\File\ResolvedReference\ResolvedRequestFileReference;
use Heptacom\HeptaConnect\Core\Portal\PortalStackServiceContainerFactory;
use Heptacom\HeptaConnect\Core\Storage\Contract\RequestStorageContract;
use Heptacom\HeptaConnect\Dataset\Base\File\FileReferenceContract;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\DenormalizerInterface;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\NormalizationRegistryContract;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpClientContract;
use Heptacom\HeptaConnect\Storage\Base\Contract\FileReferenceRequestKeyInterface;
use Http\Discovery\Psr17FactoryDiscovery;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\File\FileReferenceResolver
 * @covers \Heptacom\HeptaConnect\Core\File\Reference\ContentsFileReference
 * @covers \Heptacom\HeptaConnect\Core\File\Reference\PublicUrlFileReference
 * @covers \Heptacom\HeptaConnect\Core\File\Reference\RequestFileReference
 * @covers \Heptacom\HeptaConnect\Core\File\ResolvedReference\ResolvedContentsFileReference
 * @covers \Heptacom\HeptaConnect\Core\File\ResolvedReference\ResolvedPublicUrlFileReference
 * @covers \Heptacom\HeptaConnect\Core\File\ResolvedReference\ResolvedRequestFileReference
 * @covers \Heptacom\HeptaConnect\Dataset\Base\File\FileReferenceContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\File\ResolvedFileReferenceContract
 */
final class FileReferenceResolverTest extends TestCase
{
    public function testPublicUrlIsDownloadedWithTheHttpClientOfThePortalNode(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $request = Psr17FactoryDiscovery::findRequestFactory()->createRequest('GET', 'https://heptaconnect.io/file.pdf');
        $requestFactory = $this->createMock(RequestFactoryInterface::class);
        $requestFactory->expects(static::once())
            ->method('createRequest')
            ->with('GET', 'https://heptaconnect.io/file.pdf')
            ->willReturn($request);

        $resolver = $this->createResolver(
            $this->createPortalStackServiceContainerFactory($portalNodeKey, $request, 'downloaded'),
            $this->createMock(NormalizationRegistryContract::class),
            $this->createMock(RequestStorageContract::class),
            $this->createMock(FileContentsUrlProviderInterface::class),
            $this->createMock(FileRequestUrlProviderInterface::class),
            $requestFactory
        );

        $resolved = $resolver->resolve(new PublicUrlFileReference($portalNodeKey, 'https://heptaconnect.io/file.pdf'));

        static::assertInstanceOf(ResolvedPublicUrlFileReference::class, $resolved);
        static::assertSame('https://heptaconnect.io/file.pdf', $resolved->getPublicUrl());
        static::assertSame('downloaded', $resolved->getContents());
    }

    public function testStoredRequestIsSentWithTheHttpClientOfThePortalNode(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $requestKey = $this->createMock(FileReferenceRequestKeyInterface::class);
        $request = Psr17FactoryDiscovery::findRequestFactory()->createRequest('POST', 'https://heptaconnect.io/file.pdf');
        $requestStorage = $this->createMock(RequestStorageContract::class);
        $requestStorage->method('load')->with($portalNodeKey, $requestKey)->willReturn($request);
        $fileRequestUrlProvider = $this->createMock(FileRequestUrlProviderInterface::class);
        $fileRequestUrlProvider->method('resolve')
            ->with($portalNodeKey, $requestKey)
            ->willReturn(Psr17FactoryDiscovery::findUriFactory()->createUri('https://heptaconnect.io/request'));

        $resolver = $this->createResolver(
            $this->createPortalStackServiceContainerFactory($portalNodeKey, $request, 'requested'),
            $this->createMock(NormalizationRegistryContract::class),
            $requestStorage,
            $this->createMock(FileContentsUrlProviderInterface::class),
            $fileRequestUrlProvider
        );

        $resolved = $resolver->resolve(new RequestFileReference($portalNodeKey, $requestKey));

        static::assertInstanceOf(ResolvedRequestFileReference::class, $resolved);
        static::assertSame('https://heptaconnect.io/request', $resolved->getPublicUrl());
        static::assertSame('requested', $resolved->getContents());
    }

    public function testContentsAreDenormalizedWithTheDenormalizerOfTheirNormalizationType(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $denormalizer = $this->createMock(DenormalizerInterface::class);
        $denormalizer->method('getType')->willReturn('test-stream');
        $denormalizer->method('denormalize')
            ->with('normalized', 'test-stream')
            ->willReturn(Psr17FactoryDiscovery::findStreamFactory()->createStream('contents'));
        $normalizationRegistry = $this->createMock(NormalizationRegistryContract::class);
        $normalizationRegistry->expects(static::once())
            ->method('getDenormalizer')
            ->with('test-stream')
            ->willReturn($denormalizer);
        $fileContentsUrlProvider = $this->createMock(FileContentsUrlProviderInterface::class);
        $fileContentsUrlProvider->method('resolve')
            ->with($portalNodeKey, 'normalized', 'text/plain')
            ->willReturn(Psr17FactoryDiscovery::findUriFactory()->createUri('https://heptaconnect.io/contents'));

        $resolver = $this->createResolver(
            $this->createMock(PortalStackServiceContainerFactory::class),
            $normalizationRegistry,
            $this->createMock(RequestStorageContract::class),
            $fileContentsUrlProvider,
            $this->createMock(FileRequestUrlProviderInterface::class)
        );

        $resolved = $resolver->resolve(new ContentsFileReference($portalNodeKey, 'normalized', 'test-stream', 'text/plain'));

        static::assertInstanceOf(ResolvedContentsFileReference::class, $resolved);
        static::assertSame('https://heptaconnect.io/contents', $resolved->getPublicUrl());
        static::assertSame('contents', $resolved->getContents());
    }

    public function testContentsCanNotBeResolvedWithoutDenormalizer(): void
    {
        $normalizationRegistry = $this->createMock(NormalizationRegistryContract::class);
        $normalizationRegistry->method('getDenormalizer')->willReturn(null);

        $resolver = $this->createResolver(
            $this->createMock(PortalStackServiceContainerFactory::class),
            $normalizationRegistry,
            $this->createMock(RequestStorageContract::class),
            $this->createMock(FileContentsUrlProviderInterface::class),
            $this->createMock(FileRequestUrlProviderInterface::class)
        );

        static::expectException(\LogicException::class);
        static::expectExceptionCode(1647788896);

        $resolver->resolve(new ContentsFileReference(
            $this->createMock(PortalNodeKeyInterface::class),
            'normalized',
            'test-stream',
            'text/plain'
        ));
    }

    public function testDenormalizedContentsHaveToBeAStream(): void
    {
        $denormalizer = $this->createMock(DenormalizerInterface::class);
        $denormalizer->method('denormalize')->willReturn('contents');
        $normalizationRegistry = $this->createMock(NormalizationRegistryContract::class);
        $normalizationRegistry->method('getDenormalizer')->willReturn($denormalizer);

        $resolver = $this->createResolver(
            $this->createMock(PortalStackServiceContainerFactory::class),
            $normalizationRegistry,
            $this->createMock(RequestStorageContract::class),
            $this->createMock(FileContentsUrlProviderInterface::class),
            $this->createMock(FileRequestUrlProviderInterface::class)
        );
        $resolved = $resolver->resolve(new ContentsFileReference(
            $this->createMock(PortalNodeKeyInterface::class),
            'normalized',
            'test-stream',
            'text/plain'
        ));

        static::expectException(\UnexpectedValueException::class);
        static::expectExceptionCode(1647789503);
        static::expectExceptionMessage('Denormalizing a normalized stream failed: normalized');

        $resolved->getContents();
    }

    public function testFileReferenceOfUnknownSourceIsNotSupported(): void
    {
        $resolver = $this->createResolver(
            $this->createMock(PortalStackServiceContainerFactory::class),
            $this->createMock(NormalizationRegistryContract::class),
            $this->createMock(RequestStorageContract::class),
            $this->createMock(FileContentsUrlProviderInterface::class),
            $this->createMock(FileRequestUrlProviderInterface::class)
        );
        $fileReference = new class($this->createMock(PortalNodeKeyInterface::class)) extends FileReferenceContract {
        };

        static::expectException(\InvalidArgumentException::class);
        static::expectExceptionCode(1647789133);
        static::expectExceptionMessage('FileReference of unsupported source: ' . \get_class($fileReference));

        $resolver->resolve($fileReference);
    }

    private function createResolver(
        PortalStackServiceContainerFactory $portalStackServiceContainerFactory,
        NormalizationRegistryContract $normalizationRegistry,
        RequestStorageContract $requestStorage,
        FileContentsUrlProviderInterface $fileContentsUrlProvider,
        FileRequestUrlProviderInterface $fileRequestUrlProvider,
        ?RequestFactoryInterface $requestFactory = null
    ): FileReferenceResolver {
        return new FileReferenceResolver(
            $fileContentsUrlProvider,
            $fileRequestUrlProvider,
            $normalizationRegistry,
            $requestStorage,
            $portalStackServiceContainerFactory,
            $requestFactory
        );
    }

    private function createPortalStackServiceContainerFactory(
        PortalNodeKeyInterface $portalNodeKey,
        RequestInterface $expectedRequest,
        string $responseBody
    ): PortalStackServiceContainerFactory {
        $httpClient = $this->createMock(HttpClientContract::class);
        $httpClient->expects(static::once())
            ->method('sendRequest')
            ->with($expectedRequest)
            ->willReturn(Psr17FactoryDiscovery::findResponseFactory()->createResponse()->withBody(
                Psr17FactoryDiscovery::findStreamFactory()->createStream($responseBody)
            ));
        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->with(HttpClientContract::class)->willReturn($httpClient);
        $result = $this->createMock(PortalStackServiceContainerFactory::class);
        $result->method('create')->with($portalNodeKey)->willReturn($container);

        return $result;
    }
}
