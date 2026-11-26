<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Storage;

use Heptacom\HeptaConnect\Core\Storage\Normalizer\Psr7RequestDenormalizer;
use Heptacom\HeptaConnect\Core\Storage\Normalizer\Psr7RequestNormalizer;
use Heptacom\HeptaConnect\Core\Storage\RequestStorage;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Action\FileReference\RequestGet\FileReferenceGetRequestCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\FileReference\RequestGet\FileReferenceGetRequestResult;
use Heptacom\HeptaConnect\Storage\Base\Action\FileReference\RequestPersist\FileReferencePersistRequestPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\FileReference\RequestPersist\FileReferencePersistRequestResult;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\FileReference\FileReferenceGetRequestActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\FileReference\FileReferencePersistRequestActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\FileReferenceRequestKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract;
use Http\Discovery\Psr17FactoryDiscovery;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Storage\Normalizer\Psr7RequestDenormalizer
 * @covers \Heptacom\HeptaConnect\Core\Storage\Normalizer\Psr7RequestNormalizer
 * @covers \Heptacom\HeptaConnect\Core\Storage\RequestStorage
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\FileReference\RequestGet\FileReferenceGetRequestCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\FileReference\RequestGet\FileReferenceGetRequestResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\FileReference\RequestPersist\FileReferencePersistRequestPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\FileReference\RequestPersist\FileReferencePersistRequestResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\FileReferenceRequestKeyCollection
 */
final class RequestStorageTest extends TestCase
{
    public function testStoredRequestIsLoaded(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $requestKey = $this->createMock(FileReferenceRequestKeyInterface::class);
        $getRequestAction = $this->createMock(FileReferenceGetRequestActionInterface::class);
        $getRequestAction->expects(static::once())
            ->method('getRequest')
            ->willReturnCallback(function (FileReferenceGetRequestCriteria $criteria) use ($portalNodeKey, $requestKey): iterable {
                static::assertSame($portalNodeKey, $criteria->getPortalNodeKey());
                static::assertSame([$requestKey], \iterable_to_array($criteria->getFileReferenceRequestKeys()));

                return [new FileReferenceGetRequestResult($portalNodeKey, $requestKey, (new Psr7RequestNormalizer())->normalize(
                    Psr17FactoryDiscovery::findRequestFactory()->createRequest('DELETE', 'https://heptaconnect.io/file')
                ))];
            });

        $request = $this->createRequestStorage($getRequestAction, $this->createMock(FileReferencePersistRequestActionInterface::class))
            ->load($portalNodeKey, $requestKey);

        static::assertSame('DELETE', $request->getMethod());
        static::assertSame('https://heptaconnect.io/file', (string) $request->getUri());
    }

    public function testLoadingAMissingRequestFails(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('withAlias')->willReturn($this->createMock(PortalNodeKeyInterface::class));
        $portalNodeKey->method('withoutAlias')->willReturn($this->createMock(PortalNodeKeyInterface::class));
        $requestKey = $this->createMock(FileReferenceRequestKeyInterface::class);
        $getRequestAction = $this->createMock(FileReferenceGetRequestActionInterface::class);
        $getRequestAction->method('getRequest')->willReturn([]);
        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $storageKeyGenerator->method('serialize')->willReturnCallback(
            static fn ($key): string => $key === $requestKey ? 'RequestKey' : ($key === $portalNodeKey->withAlias() ? 'alias' : 'PortalNode')
        );

        $requestStorage = $this->createRequestStorage(
            $getRequestAction,
            $this->createMock(FileReferencePersistRequestActionInterface::class),
            $storageKeyGenerator
        );

        static::expectException(\RuntimeException::class);
        static::expectExceptionCode(1647791094);
        static::expectExceptionMessage('Unable to find serialized request. FileReferenceRequestKey: RequestKey; PortalNodeKey: alias (PortalNode)');

        $requestStorage->load($portalNodeKey, $requestKey);
    }

    public function testRequestIsPersistedSerialized(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $requestKey = $this->createMock(FileReferenceRequestKeyInterface::class);
        $request = Psr17FactoryDiscovery::findRequestFactory()->createRequest('DELETE', 'https://heptaconnect.io/file');
        $persistRequestAction = $this->createMock(FileReferencePersistRequestActionInterface::class);
        $persistRequestAction->expects(static::once())
            ->method('persistRequest')
            ->willReturnCallback(function (FileReferencePersistRequestPayload $payload) use ($portalNodeKey, $requestKey, $request): FileReferencePersistRequestResult {
                static::assertSame($portalNodeKey, $payload->getPortalNodeKey());
                static::assertSame([
                    'default' => (new Psr7RequestNormalizer())->normalize($request),
                ], $payload->getSerializedRequests());

                $result = new FileReferencePersistRequestResult($portalNodeKey);
                $result->addFileReferenceRequestKey('default', $requestKey);

                return $result;
            });

        $requestStorage = $this->createRequestStorage($this->createMock(FileReferenceGetRequestActionInterface::class), $persistRequestAction);

        static::assertSame($requestKey, $requestStorage->persist($portalNodeKey, $request));
    }

    public function testPersistingFailsWithoutStorageKeyInTheResult(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $request = Psr17FactoryDiscovery::findRequestFactory()->createRequest('DELETE', 'https://heptaconnect.io/file');
        $persistRequestAction = $this->createMock(FileReferencePersistRequestActionInterface::class);
        $persistRequestAction->method('persistRequest')->willReturn(new FileReferencePersistRequestResult($portalNodeKey));

        $requestStorage = $this->createRequestStorage($this->createMock(FileReferenceGetRequestActionInterface::class), $persistRequestAction);

        static::expectException(\UnexpectedValueException::class);
        static::expectExceptionCode(1647791390);
        static::expectExceptionMessage('Persisting serialized request failed: ' . (new Psr7RequestNormalizer())->normalize($request));

        $requestStorage->persist($portalNodeKey, $request);
    }

    private function createRequestStorage(
        FileReferenceGetRequestActionInterface $getRequestAction,
        FileReferencePersistRequestActionInterface $persistRequestAction,
        ?StorageKeyGeneratorContract $storageKeyGenerator = null
    ): RequestStorage {
        return new RequestStorage(
            new Psr7RequestNormalizer(),
            new Psr7RequestDenormalizer(),
            $getRequestAction,
            $persistRequestAction,
            $storageKeyGenerator ?? $this->createMock(StorageKeyGeneratorContract::class)
        );
    }
}
