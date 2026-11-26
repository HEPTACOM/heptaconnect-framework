<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Support;

use Heptacom\HeptaConnect\Core\Support\Psr17FactoryRegistry;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Support\Psr17FactoryRegistry
 */
final class Psr17FactoryRegistryTest extends TestCase
{
    public function testGivenFactoriesAreUsed(): void
    {
        $requestFactory = $this->createMock(RequestFactoryInterface::class);
        $responseFactory = $this->createMock(ResponseFactoryInterface::class);
        $serverRequestFactory = $this->createMock(ServerRequestFactoryInterface::class);
        $streamFactory = $this->createMock(StreamFactoryInterface::class);
        $uploadedFileFactory = $this->createMock(UploadedFileFactoryInterface::class);
        $uriFactory = $this->createMock(UriFactoryInterface::class);

        $registry = new Psr17FactoryRegistry(
            $requestFactory,
            $responseFactory,
            $serverRequestFactory,
            $streamFactory,
            $uploadedFileFactory,
            $uriFactory
        );

        static::assertSame($requestFactory, $registry->getRequestFactory());
        static::assertSame($responseFactory, $registry->getResponseFactory());
        static::assertSame($serverRequestFactory, $registry->getServerRequestFactory());
        static::assertSame($streamFactory, $registry->getStreamFactory());
        static::assertSame($uploadedFileFactory, $registry->getUploadedFileFactory());
        static::assertSame($uriFactory, $registry->getUriFactory());
    }

    public function testMissingFactoriesAreDiscovered(): void
    {
        $registry = new Psr17FactoryRegistry();

        static::assertInstanceOf(RequestFactoryInterface::class, $registry->getRequestFactory());
        static::assertInstanceOf(ResponseFactoryInterface::class, $registry->getResponseFactory());
        static::assertInstanceOf(ServerRequestFactoryInterface::class, $registry->getServerRequestFactory());
        static::assertInstanceOf(StreamFactoryInterface::class, $registry->getStreamFactory());
        static::assertInstanceOf(UploadedFileFactoryInterface::class, $registry->getUploadedFileFactory());
        static::assertInstanceOf(UriFactoryInterface::class, $registry->getUriFactory());
    }
}
