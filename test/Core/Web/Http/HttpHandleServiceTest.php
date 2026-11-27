<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Web\Http;

use Heptacom\HeptaConnect\Core\Component\LogMessage;
use Heptacom\HeptaConnect\Core\Support\HttpMiddlewareCollector;
use Heptacom\HeptaConnect\Core\Web\Http\Contract\HttpHandleContextFactoryInterface;
use Heptacom\HeptaConnect\Core\Web\Http\Contract\HttpHandlerStackBuilderFactoryInterface;
use Heptacom\HeptaConnect\Core\Web\Http\Contract\HttpHandlerStackBuilderInterface;
use Heptacom\HeptaConnect\Core\Web\Http\Contract\HttpHandleServiceInterface;
use Heptacom\HeptaConnect\Core\Web\Http\Contract\HttpHandlingActorInterface;
use Heptacom\HeptaConnect\Core\Web\Http\Dump\Contract\ServerRequestCycleDumpCheckerInterface;
use Heptacom\HeptaConnect\Core\Web\Http\Dump\Contract\ServerRequestCycleDumperInterface;
use Heptacom\HeptaConnect\Core\Web\Http\Handler\HttpMiddlewareChainHandler;
use Heptacom\HeptaConnect\Core\Web\Http\HttpHandleContext;
use Heptacom\HeptaConnect\Core\Web\Http\HttpHandleService;
use Heptacom\HeptaConnect\Core\Web\Http\HttpHandlingActor;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandleContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerStack;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerStackIdentifier;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\ServerRequestCycle;
use Heptacom\HeptaConnect\Storage\Base\Action\WebHttpHandlerConfiguration\Find\WebHttpHandlerConfigurationFindCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\WebHttpHandlerConfiguration\Find\WebHttpHandlerConfigurationFindResult;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\WebHttpHandlerConfiguration\WebHttpHandlerConfigurationFindActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UriInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Component\LogMessage
 * @covers \Heptacom\HeptaConnect\Core\Portal\AbstractPortalNodeContext
 * @covers \Heptacom\HeptaConnect\Core\Support\HttpMiddlewareCollector
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\Handler\HttpMiddlewareChainHandler
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\HttpHandleService
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\HttpHandlingActor
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\HttpMiddlewareHandler
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerStack
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerStackIdentifier
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\ServerRequestCycle
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\WebHttpHandlerConfiguration\Find\WebHttpHandlerConfigurationFindCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\WebHttpHandlerConfiguration\Find\WebHttpHandlerConfigurationFindResult
 */
final class HttpHandleServiceTest extends TestCase
{
    public function testActingFails(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('notice')
            ->with(LogMessage::WEB_HTTP_HANDLE_NO_HANDLER_FOR_PATH());

        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $uri = $this->createMock(UriInterface::class);
        $uri->method('getPath')->willReturn('foobar');

        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getUri')->willReturn($uri);
        $request->method('getAttributes')->willReturn([]);
        $request->method('withoutAttribute')->willReturnSelf();

        $response = $this->createMock(ResponseInterface::class);
        $responseFactory = $this->createMock(ResponseFactoryInterface::class);
        $responseFactory->method('createResponse')->willReturn($response);
        $context = new HttpHandleContext($this->createMock(ContainerInterface::class), []);
        $contextFactory = $this->createMock(HttpHandleContextFactoryInterface::class);
        $contextFactory->method('createContext')->willReturn($context);
        $stackBuilder = $this->createMock(HttpHandlerStackBuilderInterface::class);
        $stackBuilderFactory = $this->createMock(HttpHandlerStackBuilderFactoryInterface::class);

        $stackBuilder->method('push')->willReturnSelf();
        $stackBuilder->method('pushSource')->willReturnSelf();
        $stackBuilder->method('pushDecorators')->willReturnSelf();
        $stackBuilder->expects(static::atLeastOnce())->method('isEmpty')->willReturn(true);
        $stackBuilderFactory->expects(static::atLeastOnce())->method('createHttpHandlerStackBuilder')->willReturn($stackBuilder);
        $response->expects(static::atLeastOnce())->method('withHeader')->willReturnSelf();

        $findAction = $this->createMock(WebHttpHandlerConfigurationFindActionInterface::class);
        $findAction->method('find')->willReturn(new WebHttpHandlerConfigurationFindResult([]));

        $dumpChecker = $this->createMock(ServerRequestCycleDumpCheckerInterface::class);
        $dumpChecker->method('shallDump')->willReturn(false);

        $dumper = $this->createMock(ServerRequestCycleDumperInterface::class);
        $dumper->expects(static::never())->method('dump');

        $actor = $this->createMock(HttpHandlingActorInterface::class);
        $actor->method('performHttpHandling')->willReturnArgument(1);

        $service = new HttpHandleService(
            $actor,
            $contextFactory,
            $logger,
            $stackBuilderFactory,
            $this->createMock(StorageKeyGeneratorContract::class),
            $responseFactory,
            $findAction,
            $dumpChecker,
            $dumper,
        );
        $service->handle($request, $portalNodeKey);
    }

    public function testHttpMiddlewares(): void
    {
        $uri = $this->createMock(UriInterface::class);
        $uri->method('getPath')->willReturn('foobar');

        $isStackEmpty = false;

        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getUri')->willReturn($uri);
        $request->expects(static::exactly(2))
            ->method('withAttribute')
            ->withConsecutive(
                [HttpHandleContextInterface::REQUEST_ATTRIBUTE_IS_STACK_EMPTY, $isStackEmpty],
                ['Foo', 'Bar']
            )
            ->willReturnSelf();
        $request->method('getAttributes')->willReturn([]);
        $request->method('withoutAttribute')->willReturnSelf();

        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('withoutAlias')->willReturnSelf();

        $response = $this->createMock(ResponseInterface::class);
        $response->method('withHeader')->willReturnSelf();
        $response->expects(static::once())->method('withStatus')->with(200)->willReturnSelf();

        $responseFactory = $this->createMock(ResponseFactoryInterface::class);
        $responseFactory->method('createResponse')->willReturn($response);

        $findAction = $this->createMock(WebHttpHandlerConfigurationFindActionInterface::class);
        $findAction->method('find')->willReturn(new WebHttpHandlerConfigurationFindResult([]));

        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $storageKeyGenerator->method('serialize')->willReturn('_');

        $stack = new HttpHandlerStack([
            new HttpMiddlewareChainHandler('', $isStackEmpty),
        ]);

        $stackBuilder = $this->createMock(HttpHandlerStackBuilderInterface::class);
        $stackBuilder->method('push')->willReturnSelf();
        $stackBuilder->method('pushSource')->willReturnSelf();
        $stackBuilder->method('pushDecorators')->willReturnSelf();
        $stackBuilder->method('isEmpty')->willReturn($isStackEmpty);
        $stackBuilder->method('build')->willReturn($stack);

        $stackBuilderFactory = $this->createMock(HttpHandlerStackBuilderFactoryInterface::class);
        $stackBuilderFactory->method('createHttpHandlerStackBuilder')->willReturn($stackBuilder);

        $logger = $this->createMock(LoggerInterface::class);

        $actor = new HttpHandlingActor($logger);

        $middleware = $this->createMock(MiddlewareInterface::class);
        $middleware->expects(static::once())->method('process')->willReturnCallback(
            function (ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface {
                $request->withAttribute('Foo', 'Bar');

                $response = $handler->handle($request);

                return $response->withStatus(200);
            }
        );

        $container = $this->createMock(ContainerInterface::class);
        $container->expects(static::once())->method('get')->willReturn(new HttpMiddlewareCollector([
            $middleware,
        ]));

        $context = new HttpHandleContext($container, []);
        $contextFactory = $this->createMock(HttpHandleContextFactoryInterface::class);
        $contextFactory->expects(static::once())->method('createContext')->willReturn($context);

        $dumpChecker = $this->createMock(ServerRequestCycleDumpCheckerInterface::class);
        $dumpChecker->method('shallDump')->willReturn(false);

        $dumper = $this->createMock(ServerRequestCycleDumperInterface::class);
        $dumper->expects(static::never())->method('dump');

        $service = new HttpHandleService(
            $actor,
            $contextFactory,
            $logger,
            $stackBuilderFactory,
            $storageKeyGenerator,
            $responseFactory,
            $findAction,
            $dumpChecker,
            $dumper,
        );

        $actualResponse = $service->handle($request, $portalNodeKey);

        static::assertSame($response, $actualResponse);
    }

    public function testDumpingOfRequestAndResponse(): void
    {
        $uri = $this->createMock(UriInterface::class);
        $uri->method('getPath')->willReturn('foobar');

        $isStackEmpty = false;

        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getUri')->willReturn($uri);
        $request->expects(static::exactly(2))
            ->method('withAttribute')
            ->withConsecutive(
                [HttpHandleContextInterface::REQUEST_ATTRIBUTE_IS_STACK_EMPTY, $isStackEmpty],
                ['Foo', 'Bar']
            )
            ->willReturnSelf();

        $request->method('getAttributes')->willReturn([]);
        $request->method('withoutAttribute')->willReturnSelf();

        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('withoutAlias')->willReturnSelf();

        $response = $this->createMock(ResponseInterface::class);
        $response->method('getReasonPhrase')->willReturn('Ok');
        $response->method('getStatusCode')->willReturn(200);
        $response->method('withHeader')->willReturnSelf();
        $response->expects(static::once())->method('withStatus')->with(200)->willReturnSelf();

        $responseFactory = $this->createMock(ResponseFactoryInterface::class);
        $responseFactory->method('createResponse')->willReturn($response);

        $findAction = $this->createMock(WebHttpHandlerConfigurationFindActionInterface::class);
        $findAction->method('find')->willReturn(new WebHttpHandlerConfigurationFindResult([]));

        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $storageKeyGenerator->method('serialize')->willReturn('_');

        $stack = new HttpHandlerStack([
            new HttpMiddlewareChainHandler('', $isStackEmpty),
        ]);

        $stackBuilder = $this->createMock(HttpHandlerStackBuilderInterface::class);
        $stackBuilder->method('push')->willReturnSelf();
        $stackBuilder->method('pushSource')->willReturnSelf();
        $stackBuilder->method('pushDecorators')->willReturnSelf();
        $stackBuilder->method('isEmpty')->willReturn($isStackEmpty);
        $stackBuilder->method('build')->willReturn($stack);

        $stackBuilderFactory = $this->createMock(HttpHandlerStackBuilderFactoryInterface::class);
        $stackBuilderFactory->method('createHttpHandlerStackBuilder')->willReturn($stackBuilder);

        $logger = $this->createMock(LoggerInterface::class);

        $actor = new HttpHandlingActor($logger);

        $middleware = $this->createMock(MiddlewareInterface::class);
        $middleware->expects(static::once())->method('process')->willReturnCallback(
            function (ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface {
                $request->withAttribute('Foo', 'Bar');

                $response = $handler->handle($request);

                return $response->withStatus(200);
            }
        );

        $container = $this->createMock(ContainerInterface::class);
        $container->expects(static::once())->method('get')->willReturn(new HttpMiddlewareCollector([
            $middleware,
        ]));

        $context = new HttpHandleContext($container, []);
        $contextFactory = $this->createMock(HttpHandleContextFactoryInterface::class);
        $contextFactory->expects(static::once())->method('createContext')->willReturn($context);

        $dumpChecker = $this->createMock(ServerRequestCycleDumpCheckerInterface::class);
        $dumpChecker->method('shallDump')->willReturn(true);

        $dumper = $this->createMock(ServerRequestCycleDumperInterface::class);
        $dumper->expects(static::once())->method('dump');

        $service = new HttpHandleService(
            $actor,
            $contextFactory,
            $logger,
            $stackBuilderFactory,
            $storageKeyGenerator,
            $responseFactory,
            $findAction,
            $dumpChecker,
            $dumper,
        );

        $service->handle($request, $portalNodeKey);
    }

    public function testUnhandledRequestIsAnsweredWith501AndACorrelationId(): void
    {
        $factory = new Psr17Factory();
        $portalNodeKey = $this->createPortalNodeKey();
        $request = $factory->createServerRequest('GET', 'https://example.com/foo');
        $logger = $this->createMock(LoggerInterface::class);
        $loggedContext = null;
        $logger->expects(static::once())
            ->method('notice')
            ->with(LogMessage::WEB_HTTP_HANDLE_NO_HANDLER_FOR_PATH())
            ->willReturnCallback(static function (string $message, array $context) use (&$loggedContext): void {
                $loggedContext = $context;
            });

        $actor = $this->createMock(HttpHandlingActorInterface::class);
        $actor->method('performHttpHandling')->willReturnArgument(1);

        $service = $this->createService($actor, $this->createStackBuilderFactory(true), $logger);
        $response = $service->handle($request, $portalNodeKey);
        $correlationId = $response->getHeaderLine('X-HeptaConnect-Correlation-Id');

        static::assertSame(501, $response->getStatusCode());
        static::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[0-9a-f]{4}-[0-9a-f]{12}$/', $correlationId);
        static::assertSame([
            'code' => 1636845086,
            'path' => '/foo',
            'portalNodeKey' => $portalNodeKey,
            'request' => $request,
            'web_http_correlation_id' => $correlationId,
        ], $loggedContext);
    }

    public function testEveryRequestGetsItsOwnCorrelationId(): void
    {
        $factory = new Psr17Factory();
        $portalNodeKey = $this->createPortalNodeKey();
        $actor = $this->createMock(HttpHandlingActorInterface::class);
        $actor->method('performHttpHandling')->willReturnArgument(1);
        $service = $this->createService($actor, $this->createStackBuilderFactory(false));

        $first = $service->handle($factory->createServerRequest('GET', 'https://example.com/foo'), $portalNodeKey);
        $second = $service->handle($factory->createServerRequest('GET', 'https://example.com/foo'), $portalNodeKey);

        static::assertNotSame(
            $first->getHeaderLine('X-HeptaConnect-Correlation-Id'),
            $second->getHeaderLine('X-HeptaConnect-Correlation-Id')
        );
    }

    public function testCoreAttributesAreRemovedBeforeHandling(): void
    {
        $factory = new Psr17Factory();
        $request = $factory->createServerRequest('GET', 'https://example.com/foo')
            ->withAttribute(HttpHandleServiceInterface::REQUEST_ATTRIBUTE_ORIGINAL_REQUEST, 'original')
            ->withAttribute('@heptaconnect_core.other', 'other')
            ->withAttribute('portal', 'kept');
        $handledAttributes = null;

        $actor = $this->createMock(HttpHandlingActorInterface::class);
        $actor->method('performHttpHandling')->willReturnCallback(
            static function (ServerRequestInterface $request, ResponseInterface $response) use (&$handledAttributes): ResponseInterface {
                $handledAttributes = $request->getAttributes();

                return $response;
            }
        );

        $this->createService($actor, $this->createStackBuilderFactory(false))->handle($request, $this->createPortalNodeKey());

        static::assertSame(['portal' => 'kept'], $handledAttributes);
    }

    public function testDisabledHttpHandlerIsAnsweredWith423WithoutHandling(): void
    {
        $factory = new Psr17Factory();
        $portalNodeKey = $this->createPortalNodeKey();
        $request = $factory->createServerRequest('GET', 'https://example.com/foo');

        $findAction = $this->createMock(WebHttpHandlerConfigurationFindActionInterface::class);
        $findAction->expects(static::once())
            ->method('find')
            ->willReturnCallback(static function (WebHttpHandlerConfigurationFindCriteria $criteria) use ($portalNodeKey): WebHttpHandlerConfigurationFindResult {
                static::assertSame($portalNodeKey, $criteria->getPortalNodeKey());
                static::assertSame('/foo', $criteria->getPath());
                static::assertSame('enabled', $criteria->getConfigurationKey());

                return new WebHttpHandlerConfigurationFindResult(['value' => false]);
            });

        $logger = $this->createMock(LoggerInterface::class);
        $loggedContext = null;
        $logger->expects(static::once())
            ->method('warning')
            ->with(LogMessage::WEB_HTTP_HANDLE_DISABLED())
            ->willReturnCallback(static function (string $message, array $context) use (&$loggedContext): void {
                $loggedContext = $context;
            });

        $actor = $this->createMock(HttpHandlingActorInterface::class);
        $actor->expects(static::never())->method('performHttpHandling');

        $stackBuilderFactory = $this->createMock(HttpHandlerStackBuilderFactoryInterface::class);
        $stackBuilderFactory->expects(static::never())->method('createHttpHandlerStackBuilder');

        $service = $this->createService($actor, $stackBuilderFactory, $logger, null, $findAction);
        $response = $service->handle($request, $portalNodeKey);
        $correlationId = $response->getHeaderLine('X-HeptaConnect-Correlation-Id');

        static::assertSame(423, $response->getStatusCode());
        static::assertNotSame('', $correlationId);
        static::assertSame([
            'code' => 1636845085,
            'path' => '/foo',
            'portalNodeKey' => $portalNodeKey,
            'request' => $request,
            'web_http_correlation_id' => $correlationId,
        ], $loggedContext);
    }

    public function testExplicitlyEnabledHttpHandlerIsHandled(): void
    {
        $findAction = $this->createMock(WebHttpHandlerConfigurationFindActionInterface::class);
        $findAction->method('find')->willReturn(new WebHttpHandlerConfigurationFindResult(['value' => true]));

        $actor = $this->createMock(HttpHandlingActorInterface::class);
        $actor->expects(static::once())->method('performHttpHandling')->willReturnArgument(1);

        $this->createService($actor, $this->createStackBuilderFactory(false), null, null, $findAction)->handle(
            (new Psr17Factory())->createServerRequest('GET', 'https://example.com/foo'),
            $this->createPortalNodeKey()
        );
    }

    public function testMiddlewareChainHandlerIsPushedOnTopOfTheStack(): void
    {
        $stack = new HttpHandlerStack([]);
        $stackBuilder = $this->createMock(HttpHandlerStackBuilderInterface::class);
        $stackBuilder->method('pushSource')->willReturnSelf();
        $stackBuilder->method('pushDecorators')->willReturnSelf();
        $stackBuilder->method('isEmpty')->willReturn(false);
        $stackBuilder->method('build')->willReturn($stack);
        $stackBuilder->expects(static::once())
            ->method('push')
            ->with(static::callback(
                static fn ($handler): bool => $handler instanceof HttpMiddlewareChainHandler && $handler->getPath() === 'foo'
            ))
            ->willReturnSelf();

        $stackBuilderFactory = $this->createMock(HttpHandlerStackBuilderFactoryInterface::class);
        $stackBuilderFactory->method('createHttpHandlerStackBuilder')->willReturn($stackBuilder);

        $actor = $this->createMock(HttpHandlingActorInterface::class);
        $actor->method('performHttpHandling')->willReturnArgument(1);

        $this->createService($actor, $stackBuilderFactory)->handle(
            (new Psr17Factory())->createServerRequest('GET', 'https://example.com/foo'),
            $this->createPortalNodeKey()
        );
    }

    public function testStackAndContextAreCachedAndHandedOutAsClones(): void
    {
        $factory = new Psr17Factory();
        $portalNodeKey = $this->createPortalNodeKey();
        $stack = new HttpHandlerStack([]);
        $context = new HttpHandleContext($this->createMock(ContainerInterface::class), ['config' => 'value']);
        $stacks = [];
        $contexts = [];

        $stackBuilderFactory = $this->createStackBuilderFactory(false, $stack);
        $stackBuilderFactory->expects(static::once())->method('createHttpHandlerStackBuilder');

        $contextFactory = $this->createMock(HttpHandleContextFactoryInterface::class);
        $contextFactory->expects(static::once())->method('createContext')->with($portalNodeKey)->willReturn($context);

        $actor = $this->createMock(HttpHandlingActorInterface::class);
        $actor->method('performHttpHandling')->willReturnCallback(
            static function (
                ServerRequestInterface $request,
                ResponseInterface $response,
                HttpHandlerStackInterface $stack,
                HttpHandleContextInterface $context
            ) use (&$stacks, &$contexts): ResponseInterface {
                $stacks[] = $stack;
                $contexts[] = $context;

                return $response;
            }
        );

        $service = $this->createService($actor, $stackBuilderFactory, null, $contextFactory);
        $service->handle($factory->createServerRequest('GET', 'https://example.com/foo'), $portalNodeKey);
        $service->handle($factory->createServerRequest('GET', 'https://example.com/foo'), $portalNodeKey);

        static::assertCount(2, $stacks);
        static::assertEquals($stack, $stacks[0]);
        static::assertNotSame($stack, $stacks[0]);
        static::assertNotSame($stacks[0], $stacks[1]);
        static::assertCount(2, $contexts);
        static::assertEquals($context, $contexts[0]);
        static::assertNotSame($context, $contexts[0]);
        static::assertNotSame($contexts[0], $contexts[1]);
    }

    public function testStacksAreCachedPerPortalNodeAndPath(): void
    {
        $factory = new Psr17Factory();
        $portalNodeKeyA = $this->createPortalNodeKey();
        $portalNodeKeyB = $this->createPortalNodeKey();
        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $storageKeyGenerator->method('serialize')->willReturnCallback(
            static fn ($key): string => $key === $portalNodeKeyA ? 'node-a' : 'a'
        );
        $builtFor = [];

        $stackBuilderFactory = $this->createMock(HttpHandlerStackBuilderFactoryInterface::class);
        $stackBuilderFactory->method('createHttpHandlerStackBuilder')->willReturnCallback(
            function (PortalNodeKeyInterface $portalNodeKey, string $path) use (&$builtFor, $portalNodeKeyA): HttpHandlerStackBuilderInterface {
                $builtFor[] = ($portalNodeKey === $portalNodeKeyA ? 'A' : 'B') . ' ' . $path;

                return $this->createStackBuilderFactory(false)->createHttpHandlerStackBuilder($portalNodeKey, $path);
            }
        );

        $actor = $this->createMock(HttpHandlingActorInterface::class);
        $actor->method('performHttpHandling')->willReturnArgument(1);

        $service = $this->createService($actor, $stackBuilderFactory, null, null, null, $storageKeyGenerator);

        foreach ([
            [$portalNodeKeyA, '/foo'],
            [$portalNodeKeyB, '/foonode-'],
            [$portalNodeKeyB, '/foo'],
            [$portalNodeKeyA, '/bar'],
            [$portalNodeKeyA, '/foo'],
            [$portalNodeKeyB, '/foo'],
        ] as [$portalNodeKey, $path]) {
            $service->handle($factory->createServerRequest('GET', 'https://example.com' . $path), $portalNodeKey);
        }

        static::assertSame(['A /foo', 'B /foonode-', 'B /foo', 'A /bar'], $builtFor);
    }

    public function testRequestCycleIsDumpedWhenTheCheckerSaysSo(): void
    {
        $factory = new Psr17Factory();
        $portalNodeKey = $this->createPortalNodeKey();
        $request = $factory->createServerRequest('GET', 'https://example.com/foo');
        $checkedCycle = null;

        $dumpChecker = $this->createMock(ServerRequestCycleDumpCheckerInterface::class);
        $dumpChecker->expects(static::once())
            ->method('shallDump')
            ->willReturnCallback(static function (HttpHandlerStackIdentifier $identifier, ServerRequestCycle $cycle) use ($portalNodeKey, &$checkedCycle): bool {
                static::assertSame($portalNodeKey, $identifier->getPortalNodeKey());
                static::assertSame('/foo', $identifier->getPath());
                $checkedCycle = $cycle;

                return true;
            });

        $dumper = $this->createMock(ServerRequestCycleDumperInterface::class);
        $dumper->expects(static::once())
            ->method('dump')
            ->with(
                static::callback(static fn (HttpHandlerStackIdentifier $identifier): bool => $identifier->getPath() === '/foo'),
                static::callback(static function (ServerRequestCycle $cycle) use (&$checkedCycle): bool {
                    return $cycle === $checkedCycle;
                })
            );

        $actor = $this->createMock(HttpHandlingActorInterface::class);
        $actor->method('performHttpHandling')->willReturnArgument(1);

        $service = new HttpHandleService(
            $actor,
            $this->createContextFactory(),
            $this->createMock(LoggerInterface::class),
            $this->createStackBuilderFactory(false),
            $this->createMock(StorageKeyGeneratorContract::class),
            $factory,
            $this->createFindAction(),
            $dumpChecker,
            $dumper
        );
        $response = $service->handle($request, $portalNodeKey);

        static::assertInstanceOf(ServerRequestCycle::class, $checkedCycle);
        static::assertSame($request, $checkedCycle->getRequest());
        static::assertSame($response, $checkedCycle->getResponse());
    }

    /**
     * @return PortalNodeKeyInterface&MockObject
     */
    private function createPortalNodeKey(): PortalNodeKeyInterface
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('withoutAlias')->willReturnSelf();

        return $portalNodeKey;
    }

    /**
     * @return HttpHandlerStackBuilderFactoryInterface&MockObject
     */
    private function createStackBuilderFactory(bool $isEmpty, ?HttpHandlerStackInterface $stack = null): HttpHandlerStackBuilderFactoryInterface
    {
        $stackBuilder = $this->createMock(HttpHandlerStackBuilderInterface::class);
        $stackBuilder->method('push')->willReturnSelf();
        $stackBuilder->method('pushSource')->willReturnSelf();
        $stackBuilder->method('pushDecorators')->willReturnSelf();
        $stackBuilder->method('isEmpty')->willReturn($isEmpty);
        $stackBuilder->method('build')->willReturn($stack ?? new HttpHandlerStack([]));

        $stackBuilderFactory = $this->createMock(HttpHandlerStackBuilderFactoryInterface::class);
        $stackBuilderFactory->method('createHttpHandlerStackBuilder')->willReturn($stackBuilder);

        return $stackBuilderFactory;
    }

    private function createContextFactory(): HttpHandleContextFactoryInterface
    {
        $contextFactory = $this->createMock(HttpHandleContextFactoryInterface::class);
        $contextFactory->method('createContext')->willReturn(
            new HttpHandleContext($this->createMock(ContainerInterface::class), [])
        );

        return $contextFactory;
    }

    private function createFindAction(): WebHttpHandlerConfigurationFindActionInterface
    {
        $findAction = $this->createMock(WebHttpHandlerConfigurationFindActionInterface::class);
        $findAction->method('find')->willReturn(new WebHttpHandlerConfigurationFindResult([]));

        return $findAction;
    }

    private function createService(
        HttpHandlingActorInterface $actor,
        HttpHandlerStackBuilderFactoryInterface $stackBuilderFactory,
        ?LoggerInterface $logger = null,
        ?HttpHandleContextFactoryInterface $contextFactory = null,
        ?WebHttpHandlerConfigurationFindActionInterface $findAction = null,
        ?StorageKeyGeneratorContract $storageKeyGenerator = null
    ): HttpHandleService {
        if (!$storageKeyGenerator instanceof StorageKeyGeneratorContract) {
            $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
            $storageKeyGenerator->method('serialize')->willReturn('portal-node');
        }

        $dumpChecker = $this->createMock(ServerRequestCycleDumpCheckerInterface::class);
        $dumpChecker->method('shallDump')->willReturn(false);

        return new HttpHandleService(
            $actor,
            $contextFactory ?? $this->createContextFactory(),
            $logger ?? $this->createMock(LoggerInterface::class),
            $stackBuilderFactory,
            $storageKeyGenerator,
            new Psr17Factory(),
            $findAction ?? $this->createFindAction(),
            $dumpChecker,
            $this->createMock(ServerRequestCycleDumperInterface::class)
        );
    }
}
