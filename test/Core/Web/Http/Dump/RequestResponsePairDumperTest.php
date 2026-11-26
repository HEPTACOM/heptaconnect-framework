<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Web\Http\Dump;

use Heptacom\HeptaConnect\Core\Bridge\File\HttpHandlerDumpPathProviderInterface;
use Heptacom\HeptaConnect\Core\Web\Http\Contract\HttpHandleServiceInterface;
use Heptacom\HeptaConnect\Core\Web\Http\Dump\ServerRequestCycleDumper;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\Psr7MessageFormatterContract;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerStackIdentifier;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\ServerRequestCycle;
use Http\Discovery\Psr17FactoryDiscovery;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\MessageInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\Dump\ServerRequestCycleDumper
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerStackIdentifier
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\ServerRequestCycle
 */
final class RequestResponsePairDumperTest extends TestCase
{
    private const DUMP_DIR = __DIR__ . '/../../../Fixture/_files/http_handle_dump_dir';

    protected function setUp(): void
    {
        parent::setUp();

        foreach ($this->getDumpedFiles() as $file) {
            \unlink(static::DUMP_DIR . '/' . $file);
        }
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        foreach ($this->getDumpedFiles() as $file) {
            \unlink(static::DUMP_DIR . '/' . $file);
        }
    }

    public function testMessagesGetDumped(): void
    {
        $pathProvider = $this->createPathProvider();

        $formatter = $this->createMessageFormatter();

        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('withoutAlias')->willReturnSelf();

        $requestFactory = Psr17FactoryDiscovery::findServerRequestFactory();
        $responseFactory = Psr17FactoryDiscovery::findResponseFactory();

        $dumper = new ServerRequestCycleDumper($pathProvider, $formatter);
        $dumper->dump(
            new HttpHandlerStackIdentifier($portalNodeKey, 'foo-bar'),
            new ServerRequestCycle(
                $requestFactory->createServerRequest('GET', 'http://127.0.0.1/folder/foo-bar'),
                $responseFactory->createResponse(404)
            )
        );

        static::assertCount(2, $this->getDumpedFiles());
    }

    public function testOriginalRequestGetsDumpedInstead(): void
    {
        $pathProvider = $this->createPathProvider();

        $formatter = $this->createMessageFormatter();

        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('withoutAlias')->willReturnSelf();

        $requestFactory = Psr17FactoryDiscovery::findServerRequestFactory();
        $responseFactory = Psr17FactoryDiscovery::findResponseFactory();

        $dumper = new ServerRequestCycleDumper($pathProvider, $formatter);
        $dumper->dump(
            new HttpHandlerStackIdentifier($portalNodeKey, 'foo-bar'),
            new ServerRequestCycle(
                $requestFactory
                    ->createServerRequest('GET', 'http://127.0.0.1/folder/foo-bar')
                    ->withAttribute(
                        HttpHandleServiceInterface::REQUEST_ATTRIBUTE_ORIGINAL_REQUEST,
                        $requestFactory->createServerRequest('GET', 'http://foo-bar.test/complex-path')
                    ),
                $responseFactory->createResponse(404)
            )
        );

        static::assertCount(2, $this->getDumpedFiles());
        static::assertStringContainsString('http://foo-bar.test/complex-path', \file_get_contents(static::DUMP_DIR . '/.request.txt'));
    }

    public function testMessagesGetDumpedWithCorrelationId(): void
    {
        $pathProvider = $this->createPathProvider();

        $formatter = $this->createMessageFormatter();

        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('withoutAlias')->willReturnSelf();

        $requestFactory = Psr17FactoryDiscovery::findServerRequestFactory();
        $responseFactory = Psr17FactoryDiscovery::findResponseFactory();

        $correlationId = 'correlation-809e698b-eb90-4cf0-9076-9dbaa57ba99c';
        $response = $responseFactory->createResponse(404)->withHeader('X-HeptaConnect-Correlation-Id', $correlationId);

        $dumper = new ServerRequestCycleDumper($pathProvider, $formatter);
        $dumper->dump(
            new HttpHandlerStackIdentifier($portalNodeKey, 'foo-bar'),
            new ServerRequestCycle(
                $requestFactory->createServerRequest('GET', 'http://127.0.0.1/folder/foo-bar'),
                $response
            )
        );

        static::assertCount(2, $this->getDumpedFiles());

        foreach ($this->getDumpedFiles() as $filename) {
            static::assertStringContainsString($correlationId, $filename);
        }
    }

    public function testDumpedFilesAreNamedByCorrelationIdMessageTypeAndExtension(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('withoutAlias')->willReturnSelf();

        $formatter = $this->createMock(Psr7MessageFormatterContract::class);
        $formatter->method('formatMessage')->willReturnCallback(
            static fn (MessageInterface $message): string => $message instanceof RequestInterface ? 'request content' : 'response content'
        );
        $formatter->method('getFileExtension')->willReturnCallback(
            static fn (MessageInterface $message): string => $message instanceof RequestInterface ? 'http' : 'bin'
        );

        $dumper = new ServerRequestCycleDumper($this->createPathProvider(), $formatter);
        $dumper->dump(
            new HttpHandlerStackIdentifier($portalNodeKey, 'foo-bar'),
            new ServerRequestCycle(
                Psr17FactoryDiscovery::findServerRequestFactory()->createServerRequest('GET', 'http://127.0.0.1/foo-bar'),
                Psr17FactoryDiscovery::findResponseFactory()->createResponse(404)
                    ->withHeader('X-HeptaConnect-Correlation-Id', 'correlation')
            )
        );

        static::assertSame(['correlation.request.http', 'correlation.response.bin'], $this->getDumpedFiles());
        static::assertStringEqualsFile(static::DUMP_DIR . '/correlation.request.http', 'request content');
        static::assertStringEqualsFile(static::DUMP_DIR . '/correlation.response.bin', 'response content');
    }

    private function getDumpedFiles(): array
    {
        $files = \scandir(static::DUMP_DIR);

        static::assertNotFalse($files);

        return \array_values(\array_diff($files, [
            '.',
            '..',
            '.gitignore',
        ]));
    }

    private function createMessageFormatter(): Psr7MessageFormatterContract
    {
        $formatter = $this->createMock(Psr7MessageFormatterContract::class);
        $formatter->expects(static::exactly(2))->method('formatMessage')->willReturnCallback(
            static function (MessageInterface $message): string {
                if ($message instanceof RequestInterface) {
                    static::assertFalse($message->hasHeader(HttpHandleServiceInterface::REQUEST_ATTRIBUTE_ORIGINAL_REQUEST));

                    return (string) $message->getUri();
                }

                if ($message instanceof ResponseInterface) {
                    return $message->getStatusCode() . ' ' . $message->getReasonPhrase();
                }

                static::fail('Invalid argument');
            }
        );
        $formatter->expects(static::exactly(2))->method('getFileExtension')->willReturnCallback(
            static function (MessageInterface $message): string {
                if ($message instanceof RequestInterface || $message instanceof ResponseInterface) {
                    return 'txt';
                }

                static::fail('Invalid argument');
            }
        );

        return $formatter;
    }

    private function createPathProvider(): HttpHandlerDumpPathProviderInterface
    {
        $pathProvider = $this->createMock(HttpHandlerDumpPathProviderInterface::class);
        $pathProvider->expects(static::once())->method('provide')->willReturn(static::DUMP_DIR . '/');

        return $pathProvider;
    }
}
