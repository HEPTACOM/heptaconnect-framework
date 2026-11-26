<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Builder;

use Heptacom\HeptaConnect\Core\Portal\PortalConfiguration;
use Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection;
use Heptacom\HeptaConnect\Portal\Base\Builder\Component\Emitter;
use Heptacom\HeptaConnect\Portal\Base\Builder\Component\Explorer;
use Heptacom\HeptaConnect\Portal\Base\Builder\Component\HttpHandler;
use Heptacom\HeptaConnect\Portal\Base\Builder\Component\Receiver;
use Heptacom\HeptaConnect\Portal\Base\Builder\Component\StatusReporter;
use Heptacom\HeptaConnect\Portal\Base\Builder\Exception\InvalidResultException;
use Heptacom\HeptaConnect\Portal\Base\Builder\FlowComponent;
use Heptacom\HeptaConnect\Portal\Base\Builder\Token\EmitterToken;
use Heptacom\HeptaConnect\Portal\Base\Builder\Token\ExplorerToken;
use Heptacom\HeptaConnect\Portal\Base\Builder\Token\HttpHandlerToken;
use Heptacom\HeptaConnect\Portal\Base\Builder\Token\ReceiverToken;
use Heptacom\HeptaConnect\Portal\Base\Builder\Token\StatusReporterToken;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterContract;
use Heptacom\HeptaConnect\Portal\Base\Emission\EmitterStack;
use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExploreContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExplorerContract;
use Heptacom\HeptaConnect\Portal\Base\Exploration\ExplorerStack;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\ConfigurationContract;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiveContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiverContract;
use Heptacom\HeptaConnect\Portal\Base\Reception\ReceiverStack;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterContract;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReportingContextInterface;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\StatusReporterStack;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\FirstEntity;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\SecondEntity;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandleContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerContract;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerStack;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Portal\PortalConfiguration
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\DatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\BindThisTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Builder\EmitterBuilder
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Builder\ExplorerBuilder
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Builder\HttpHandlerBuilder
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Builder\ReceiverBuilder
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Builder\StatusReporterBuilder
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\Emitter
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\Explorer
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\HttpHandler
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\Receiver
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\StatusReporter
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Exception\InvalidResultException
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\FlowComponent
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\ResolveArgumentsTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Support\BuilderPriorityTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Support\TokenPriorityTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\EmitterToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\ExplorerToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\HttpHandlerToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\ReceiverToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\StatusReporterToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\EmitterStack
 * @covers \Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExplorerContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Exploration\ExplorerStack
 * @covers \Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiverContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Reception\ReceiverStack
 * @covers \Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\StatusReporting\StatusReporterStack
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerStack
 */
final class FlowComponentTest extends TestCase
{
    public function testBuildHttpHandlers(): void
    {
        $flowComponent = new FlowComponent();
        $config = $this->createMock(ConfigurationContract::class);
        $request = $this->createMock(ServerRequestInterface::class);
        $response = $this->createMock(ResponseInterface::class);
        $container = $this->createMock(ContainerInterface::class);
        $context = $this->createMock(HttpHandleContextInterface::class);
        $stack = new HttpHandlerStack([]);

        $context->method('getContainer')->willReturn($container);
        $container->method('get')->willReturnCallback(static fn (string $id) => [
            ConfigurationContract::class => $config,
        ][$id] ?? null);

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->run(static fn () => $response);
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('get');
        static::assertCount(1, $handlers);
        static::assertSame($response, $handlers[0]->handle($request, $response, $context, $stack));

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->options(static fn () => $response);
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('options');
        static::assertCount(1, $handlers);
        static::assertSame($response, $handlers[0]->handle($request, $response, $context, $stack));

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->get(static fn () => $response);
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('get');
        static::assertCount(1, $handlers);
        static::assertSame($response, $handlers[0]->handle($request, $response, $context, $stack));

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->post(static fn () => $response);
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('post');
        static::assertCount(1, $handlers);
        static::assertSame($response, $handlers[0]->handle($request, $response, $context, $stack));

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->put(static fn () => $response);
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('put');
        static::assertCount(1, $handlers);
        static::assertSame($response, $handlers[0]->handle($request, $response, $context, $stack));

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->patch(static fn () => $response);
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('patch');
        static::assertCount(1, $handlers);
        static::assertSame($response, $handlers[0]->handle($request, $response, $context, $stack));

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->delete(static fn () => $response);
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('delete');
        static::assertCount(1, $handlers);
        static::assertSame($response, $handlers[0]->handle($request, $response, $context, $stack));
    }

    public function testLogImplementationConflictsWhenBuildingHttpHandlers(): void
    {
        $flowComponent = new FlowComponent();
        $config = $this->createMock(ConfigurationContract::class);
        $request = $this->createMock(ServerRequestInterface::class);
        $response = $this->createMock(ResponseInterface::class);
        $container = $this->createMock(ContainerInterface::class);
        $context = $this->createMock(HttpHandleContextInterface::class);
        $stack = new HttpHandlerStack([]);
        $logger = $this->createMock(LoggerInterface::class);

        $context->method('getContainer')->willReturn($container);
        $container->method('get')->willReturnCallback(static fn (string $id) => [
            ConfigurationContract::class => $config,
        ][$id] ?? null);
        $logger->expects(static::exactly(6))->method('warning');
        $flowComponent->setLogger($logger);

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->run(static fn () => $response)->options(static fn () => $response);
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('options');
        static::assertCount(1, $handlers);
        static::assertSame($response, $handlers[0]->handle($request, $response, $context, $stack));

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->run(static fn () => $response)->get(static fn () => $response);
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('get');
        static::assertCount(1, $handlers);
        static::assertSame($response, $handlers[0]->handle($request, $response, $context, $stack));

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->run(static fn () => $response)->post(static fn () => $response);
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('post');
        static::assertCount(1, $handlers);
        static::assertSame($response, $handlers[0]->handle($request, $response, $context, $stack));

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->run(static fn () => $response)->put(static fn () => $response);
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('put');
        static::assertCount(1, $handlers);
        static::assertSame($response, $handlers[0]->handle($request, $response, $context, $stack));

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->run(static fn () => $response)->patch(static fn () => $response);
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('patch');
        static::assertCount(1, $handlers);
        static::assertSame($response, $handlers[0]->handle($request, $response, $context, $stack));

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->run(static fn () => $response)->delete(static fn () => $response);
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('delete');
        static::assertCount(1, $handlers);
        static::assertSame($response, $handlers[0]->handle($request, $response, $context, $stack));
    }

    public function testBuildHttpHandlersWithConflictsWithoutLogger(): void
    {
        $flowComponent = new class() extends FlowComponent {
            public function __construct()
            {
            }
        };
        $response = $this->createMock(ResponseInterface::class);

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        FlowComponent::httpHandler('foobar')->run(static fn () => $response)->get(static fn () => $response);

        static::assertCount(1, \iterable_to_array($flowComponent->buildHttpHandlers()));
    }

    public function testFailClosuresThatDoNotReturnResponses(): void
    {
        $flowComponent = new FlowComponent();
        $config = $this->createMock(ConfigurationContract::class);
        $request = $this->createMock(ServerRequestInterface::class);
        $response = $this->createMock(ResponseInterface::class);
        $container = $this->createMock(ContainerInterface::class);
        $context = $this->createMock(HttpHandleContextInterface::class);
        $stack = new HttpHandlerStack([]);

        $context->method('getContainer')->willReturn($container);
        $container->method('get')->willReturnCallback(static fn (string $id) => [
            ConfigurationContract::class => $config,
        ][$id] ?? null);

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->run(static fn () => '');
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('get');
        static::assertCount(1, $handlers);

        try {
            $handlers[0]->handle($request, $response, $context, $stack);
        } catch (InvalidResultException $throwable) {
            static::assertSame('Short-noted HttpHandler failed in run to return Psr\Http\Message\ResponseInterface', $throwable->getMessage());
        }

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->options(static fn () => '');
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('options');
        static::assertCount(1, $handlers);

        try {
            $handlers[0]->handle($request, $response, $context, $stack);
        } catch (InvalidResultException $throwable) {
            static::assertSame('Short-noted HttpHandler failed in options to return Psr\Http\Message\ResponseInterface', $throwable->getMessage());
        }

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->get(static fn () => '');
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('get');
        static::assertCount(1, $handlers);

        try {
            $handlers[0]->handle($request, $response, $context, $stack);
        } catch (InvalidResultException $throwable) {
            static::assertSame('Short-noted HttpHandler failed in get to return Psr\Http\Message\ResponseInterface', $throwable->getMessage());
        }

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->post(static fn () => '');
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('post');
        static::assertCount(1, $handlers);

        try {
            $handlers[0]->handle($request, $response, $context, $stack);
        } catch (InvalidResultException $throwable) {
            static::assertSame('Short-noted HttpHandler failed in post to return Psr\Http\Message\ResponseInterface', $throwable->getMessage());
        }

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->put(static fn () => '');
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('put');
        static::assertCount(1, $handlers);

        try {
            $handlers[0]->handle($request, $response, $context, $stack);
        } catch (InvalidResultException $throwable) {
            static::assertSame('Short-noted HttpHandler failed in put to return Psr\Http\Message\ResponseInterface', $throwable->getMessage());
        }

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->patch(static fn () => '');
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('patch');
        static::assertCount(1, $handlers);

        try {
            $handlers[0]->handle($request, $response, $context, $stack);
        } catch (InvalidResultException $throwable) {
            static::assertSame('Short-noted HttpHandler failed in patch to return Psr\Http\Message\ResponseInterface', $throwable->getMessage());
        }

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->delete(static fn () => '');
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('delete');
        static::assertCount(1, $handlers);

        try {
            $handlers[0]->handle($request, $response, $context, $stack);
        } catch (InvalidResultException $throwable) {
            static::assertSame('Short-noted HttpHandler failed in delete to return Psr\Http\Message\ResponseInterface', $throwable->getMessage());
        }
    }

    public function testResolveContainerArguments(): void
    {
        $flowComponent = new FlowComponent();
        $config = $this->createMock(ConfigurationContract::class);
        $request = $this->createMock(ServerRequestInterface::class);
        $response = $this->createMock(ResponseInterface::class);
        $container = $this->createMock(ContainerInterface::class);
        $context = $this->createMock(HttpHandleContextInterface::class);
        $stack = new HttpHandlerStack([]);

        $context->method('getContainer')->willReturn($container);
        $container->method('get')->willReturnCallback(static fn (string $id) => [
            ConfigurationContract::class => $config,
        ][$id] ?? null);

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->run(static fn (ConfigurationContract $config) => $response);
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('get');
        static::assertCount(1, $handlers);
        static::assertSame($response, $handlers[0]->handle($request, $response, $context, $stack));
    }

    public function testResolveRequestArgument(): void
    {
        $flowComponent = new FlowComponent();
        $config = $this->createMock(ConfigurationContract::class);
        $request = $this->createMock(ServerRequestInterface::class);
        $response = $this->createMock(ResponseInterface::class);
        $container = $this->createMock(ContainerInterface::class);
        $context = $this->createMock(HttpHandleContextInterface::class);
        $stack = new HttpHandlerStack([]);

        $context->method('getContainer')->willReturn($container);
        $container->method('get')->willReturnCallback(static fn (string $id) => [
            ConfigurationContract::class => $config,
        ][$id] ?? null);

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->run(static fn (ServerRequestInterface $request) => $response);
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('get');
        static::assertCount(1, $handlers);
        static::assertSame($response, $handlers[0]->handle($request, $response, $context, $stack));

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->run(static fn (RequestInterface $request) => $response);
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('get');
        static::assertCount(1, $handlers);
        static::assertSame($response, $handlers[0]->handle($request, $response, $context, $stack));
    }

    public function testResolveResponseArgument(): void
    {
        $flowComponent = new FlowComponent();
        $config = $this->createMock(ConfigurationContract::class);
        $request = $this->createMock(ServerRequestInterface::class);
        $response = $this->createMock(ResponseInterface::class);
        $container = $this->createMock(ContainerInterface::class);
        $context = $this->createMock(HttpHandleContextInterface::class);
        $stack = new HttpHandlerStack([]);

        $context->method('getContainer')->willReturn($container);
        $container->method('get')->willReturnCallback(static fn (string $id) => [
            ConfigurationContract::class => $config,
        ][$id] ?? null);

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->run(static fn (ResponseInterface $r) => $response);
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('get');
        static::assertCount(1, $handlers);
        static::assertSame($response, $handlers[0]->handle($request, $response, $context, $stack));
    }

    public function testResolveContextArgument(): void
    {
        $flowComponent = new FlowComponent();
        $config = $this->createMock(ConfigurationContract::class);
        $request = $this->createMock(ServerRequestInterface::class);
        $response = $this->createMock(ResponseInterface::class);
        $container = $this->createMock(ContainerInterface::class);
        $context = $this->createMock(HttpHandleContextInterface::class);
        $stack = new HttpHandlerStack([]);

        $context->method('getContainer')->willReturn($container);
        $container->method('get')->willReturnCallback(static fn (string $id) => [
            ConfigurationContract::class => $config,
        ][$id] ?? null);

        $flowComponent->reset();
        $flowComponent->setDefaultPriority(0);
        $handlerBuilder = FlowComponent::httpHandler('foobar');
        $handlerBuilder->run(static fn (HttpHandleContextInterface $c) => $response);
        $handlers = \iterable_to_array($flowComponent->buildHttpHandlers());
        $request->method('getMethod')->willReturn('get');
        static::assertCount(1, $handlers);
        static::assertSame($response, $handlers[0]->handle($request, $response, $context, $stack));
    }

    public function testAllowThisInToken(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->willReturnCallback(static fn (string $id) => [
            LoggerInterface::class => $logger,
            ConfigurationContract::class => new PortalConfiguration([]),
        ][$id] ?? null);
        $container->method('has')->willReturnCallback(static fn (string $id) => \in_array($id, [
            LoggerInterface::class,
            ConfigurationContract::class,
        ], true));

        $exploreContext = $this->createMock(ExploreContextInterface::class);
        $emitContext = $this->createMock(EmitContextInterface::class);
        $receiveContext = $this->createMock(ReceiveContextInterface::class);
        $statusReportingContext = $this->createMock(StatusReportingContextInterface::class);
        $httpHandleContext = $this->createMock(HttpHandleContextInterface::class);

        $exploreContext->method('getContainer')->willReturn($container);
        $emitContext->method('getContainer')->willReturn($container);
        $receiveContext->method('getContainer')->willReturn($container);
        $statusReportingContext->method('getContainer')->willReturn($container);
        $httpHandleContext->method('getContainer')->willReturn($container);

        $thisClasses = [];
        $supports = [];

        $explorerToken = new ExplorerToken(FirstEntity::class);
        $explorerToken->setRun(function () use (&$supports, &$thisClasses): array {
            /* @var $this ExplorerContract */
            $thisClasses[] = static::class;
            $supports[] = $this->supports();

            return [];
        });
        $explorer = new Explorer($explorerToken);

        $emitterToken = new EmitterToken(FirstEntity::class);
        $emitterToken->setBatch(function () use (&$supports, &$thisClasses): array {
            /* @var $this EmitterContract */
            $thisClasses[] = static::class;
            $supports[] = $this->supports();

            return [];
        });
        $emitter = new Emitter($emitterToken);

        $receiverToken = new ReceiverToken(FirstEntity::class);
        $receiverToken->setBatch(function () use (&$supports, &$thisClasses): void {
            /* @var $this ReceiverContract */
            $thisClasses[] = static::class;
            $supports[] = $this->supports();
        });
        $receiver = new Receiver($receiverToken);

        $statusReporterToken = new StatusReporterToken(StatusReporterContract::TOPIC_HEALTH);
        $statusReporterToken->setRun(function () use (&$supports, &$thisClasses): array {
            /* @var $this StatusReporterContract */
            $thisClasses[] = static::class;
            $supports[] = $this->supportsTopic();

            return [];
        });
        $statusReporter = new StatusReporter($statusReporterToken);

        $httpHandlerToken = new HttpHandlerToken('/');
        $httpHandlerToken->setRun(function (ResponseInterface $response) use (&$supports, &$thisClasses): ResponseInterface {
            /* @var $this HttpHandlerContract */
            $thisClasses[] = static::class;
            $supports[] = $this->getPath();

            return $response;
        });
        $httpHandler = new HttpHandler($httpHandlerToken);

        \iterable_to_array($explorer->explore($exploreContext, new ExplorerStack([])));
        \iterable_to_array($emitter->emit([], $emitContext, new EmitterStack([], FirstEntity::class)));
        \iterable_to_array($receiver->receive(
            new TypedDatasetEntityCollection(FirstEntity::class, [new FirstEntity()]),
            $receiveContext,
            new ReceiverStack([])
        ));
        $statusReporter->report($statusReportingContext, new StatusReporterStack([], $logger));
        $httpHandler->handle(
            $this->createMock(ServerRequestInterface::class),
            $this->createMock(ResponseInterface::class),
            $httpHandleContext,
            new HttpHandlerStack([])
        );

        static::assertSame([
            Explorer::class,
            Emitter::class,
            Receiver::class,
            StatusReporter::class,
            HttpHandler::class,
        ], $thisClasses);

        static::assertSame([
            FirstEntity::class,
            FirstEntity::class,
            FirstEntity::class,
            StatusReporter::TOPIC_HEALTH,
            '',
        ], $supports);
    }

    public function testBuildExplorersFromTheirTokens(): void
    {
        $flowComponent = new FlowComponent();
        $flowComponent->reset();
        $flowComponent->setDefaultPriority(10);
        $run = static fn (): array => [];
        $isAllowed = static fn (): bool => true;

        FlowComponent::explorer(FirstEntity::class, $run, $isAllowed);
        FlowComponent::explorer(SecondEntity::class)->run($run)->isAllowed($isAllowed)->priority(20);
        FlowComponent::explorer(FirstEntity::class);

        $explorers = $this->collect($flowComponent->buildExplorers());

        static::assertSame([10, 20, 10], \array_column($explorers, 0));
        static::assertSame([
            [FirstEntity::class, $run, $isAllowed],
            [SecondEntity::class, $run, $isAllowed],
            [FirstEntity::class, null, null],
        ], \array_map(static fn (Explorer $explorer): array => [
            $explorer->supports(),
            $explorer->getRunMethod(),
            $explorer->getIsAllowedMethod(),
        ], \array_column($explorers, 1)));
        static::assertSame([], $this->collect($flowComponent->buildExplorers()));
    }

    public function testBuildEmittersFromTheirTokens(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $flowComponent = new FlowComponent();
        $flowComponent->setLogger($logger);
        $flowComponent->reset();
        $flowComponent->setDefaultPriority(10);
        $run = static fn (): ?FirstEntity => null;
        $extend = static fn (FirstEntity $entity): FirstEntity => $entity;
        $batch = static fn (): array => [];

        FlowComponent::emitter(FirstEntity::class, $run, $extend, $batch);
        FlowComponent::emitter(SecondEntity::class)->run($run)->priority(20);
        FlowComponent::emitter(FirstEntity::class)->batch($batch);
        FlowComponent::emitter(FirstEntity::class)->extend($extend);
        FlowComponent::emitter(FirstEntity::class);

        $logger->expects(static::once())->method('warning')->with(
            'EmitterBuilder: You implement both "run" and "batch". The "batch" method will not be executed.',
            [
                'code' => 1636791700,
                'builder' => 'Emitter',
                'method' => 'run',
                'dropped' => 'batch',
            ]
        );

        $emitters = $this->collect($flowComponent->buildEmitters());

        static::assertSame([10, 20, 10, 10, 10], \array_column($emitters, 0));
        static::assertSame([
            [FirstEntity::class, $run, $extend, $batch],
            [SecondEntity::class, $run, null, null],
            [FirstEntity::class, null, null, $batch],
            [FirstEntity::class, null, $extend, null],
            [FirstEntity::class, null, null, null],
        ], \array_map(static fn (Emitter $emitter): array => [
            $emitter->supports(),
            $emitter->getRunMethod(),
            $emitter->getExtendMethod(),
            $emitter->getBatchMethod(),
        ], \array_column($emitters, 1)));
        static::assertSame([], $this->collect($flowComponent->buildEmitters()));
    }

    public function testBuildReceiversFromTheirTokens(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $flowComponent = new FlowComponent();
        $flowComponent->setLogger($logger);
        $flowComponent->reset();
        $flowComponent->setDefaultPriority(10);
        $run = static function (): void {
        };
        $batch = static function (): void {
        };

        FlowComponent::receiver(FirstEntity::class, $run, $batch);
        FlowComponent::receiver(SecondEntity::class)->run($run)->priority(20);
        FlowComponent::receiver(FirstEntity::class)->batch($batch);
        FlowComponent::receiver(FirstEntity::class);

        $logger->expects(static::once())->method('warning')->with(
            'ReceiverBuilder: You implement both "run" and "batch". The "batch" method will not be executed.',
            [
                'code' => 1636791700,
                'builder' => 'Receiver',
                'method' => 'run',
                'dropped' => 'batch',
            ]
        );

        $receivers = $this->collect($flowComponent->buildReceivers());

        static::assertSame([10, 20, 10, 10], \array_column($receivers, 0));
        static::assertSame([
            [FirstEntity::class, $run, $batch],
            [SecondEntity::class, $run, null],
            [FirstEntity::class, null, $batch],
            [FirstEntity::class, null, null],
        ], \array_map(static fn (Receiver $receiver): array => [
            $receiver->supports(),
            $receiver->getRunMethod(),
            $receiver->getBatchMethod(),
        ], \array_column($receivers, 1)));
        static::assertSame([], $this->collect($flowComponent->buildReceivers()));
    }

    public function testBuildStatusReportersFromTheirTokens(): void
    {
        $flowComponent = new FlowComponent();
        $flowComponent->reset();
        $flowComponent->setDefaultPriority(10);
        $run = static fn (): bool => true;

        FlowComponent::statusReporter(StatusReporterContract::TOPIC_HEALTH, $run);
        FlowComponent::statusReporter(StatusReporterContract::TOPIC_INFO)->run($run)->priority(20);
        FlowComponent::statusReporter(StatusReporterContract::TOPIC_CONFIG);

        $statusReporters = $this->collect($flowComponent->buildStatusReporters());

        static::assertSame([10, 20, 10], \array_column($statusReporters, 0));
        static::assertSame([
            [StatusReporterContract::TOPIC_HEALTH, $run],
            [StatusReporterContract::TOPIC_INFO, $run],
            [StatusReporterContract::TOPIC_CONFIG, null],
        ], \array_map(static fn (StatusReporter $statusReporter): array => [
            $statusReporter->supportsTopic(),
            $statusReporter->getRunMethod(),
        ], \array_column($statusReporters, 1)));
        static::assertSame([], $this->collect($flowComponent->buildStatusReporters()));
    }

    public function testBuildHttpHandlersFromTheirTokens(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $flowComponent = new FlowComponent();
        $flowComponent->setLogger($logger);
        $flowComponent->reset();
        $flowComponent->setDefaultPriority(10);
        $run = static fn (ResponseInterface $response): ResponseInterface => $response;

        FlowComponent::httpHandler('run', $run);
        FlowComponent::httpHandler('get')->get($run)->post($run)->priority(20);
        FlowComponent::httpHandler('none');

        $logger->expects(static::never())->method('warning');

        $httpHandlers = $this->collect($flowComponent->buildHttpHandlers());

        static::assertSame([10, 20, 10], \array_column($httpHandlers, 0));
        static::assertSame([
            ['run', $run, null, null],
            ['get', null, $run, $run],
            ['none', null, null, null],
        ], \array_map(static fn (HttpHandler $httpHandler): array => [
            $httpHandler->getPath(),
            $httpHandler->getRunMethod(),
            $httpHandler->getGetMethod(),
            $httpHandler->getPostMethod(),
        ], \array_column($httpHandlers, 1)));
        static::assertSame([], $this->collect($flowComponent->buildHttpHandlers()));
    }

    public function testResetDropsTheDefaultPriority(): void
    {
        $flowComponent = new FlowComponent();
        $flowComponent->setDefaultPriority(5);
        $flowComponent->reset();

        FlowComponent::explorer(FirstEntity::class);

        static::assertSame([0], \array_column($this->collect($flowComponent->buildExplorers()), 0));
    }

    /**
     * @return array<int, array{0: mixed, 1: mixed}>
     */
    private function collect(iterable $items): array
    {
        $result = [];

        foreach ($items as $key => $item) {
            $result[] = [$key, $item];
        }

        return $result;
    }
}
