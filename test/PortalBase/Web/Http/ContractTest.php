<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Web\Http;

use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandleContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerContract;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerStack;
use Http\Discovery\Psr17FactoryDiscovery;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerStack
 */
final class ContractTest extends TestCase
{
    public function testImplementation(): void
    {
        $handler = new class() extends HttpHandlerContract {
            protected function supports(): string
            {
                return '/foobar';
            }

            protected function run(
                ServerRequestInterface $request,
                ResponseInterface $response,
                HttpHandleContextInterface $context
            ): ResponseInterface {
                return parent::run($request, $response, $context);
            }

            protected function options(
                ServerRequestInterface $request,
                ResponseInterface $response,
                HttpHandleContextInterface $context
            ): ResponseInterface {
                return parent::options($request, $response, $context);
            }

            protected function get(
                ServerRequestInterface $request,
                ResponseInterface $response,
                HttpHandleContextInterface $context
            ): ResponseInterface {
                return parent::get($request, $response, $context);
            }

            protected function post(
                ServerRequestInterface $request,
                ResponseInterface $response,
                HttpHandleContextInterface $context
            ): ResponseInterface {
                return parent::post($request, $response, $context);
            }

            protected function put(
                ServerRequestInterface $request,
                ResponseInterface $response,
                HttpHandleContextInterface $context
            ): ResponseInterface {
                return parent::put($request, $response, $context);
            }

            protected function patch(
                ServerRequestInterface $request,
                ResponseInterface $response,
                HttpHandleContextInterface $context
            ): ResponseInterface {
                return parent::patch($request, $response, $context);
            }

            protected function delete(
                ServerRequestInterface $request,
                ResponseInterface $response,
                HttpHandleContextInterface $context
            ): ResponseInterface {
                return parent::delete($request, $response, $context);
            }
        };

        $response = Psr17FactoryDiscovery::findResponseFactory()->createResponse(501);
        static::assertSame('foobar', $handler->getPath());
        static::assertSame($response, $handler->handle(
            Psr17FactoryDiscovery::findServerRequestFactory()->createServerRequest('GET', '/foobar'),
            $response,
            $this->createMock(HttpHandleContextInterface::class),
            new HttpHandlerStack([$handler])
        ));
    }

    public function testLogErrors(): void
    {
        $handler = new class() extends HttpHandlerContract {
            protected function run(
                ServerRequestInterface $request,
                ResponseInterface $response,
                HttpHandleContextInterface $context
            ): ResponseInterface {
                throw new \RuntimeException('Oh nose');
            }

            protected function supports(): string
            {
                return 'foobar';
            }
        };

        $logger = $this->createMock(LoggerInterface::class);
        $context = $this->createMock(HttpHandleContextInterface::class);
        $container = $this->createMock(ContainerInterface::class);
        $context->method('getContainer')->willReturn($container);

        $container->method('get')->willReturnCallback(static fn (string $id) => [
            LoggerInterface::class => $logger,
        ][$id] ?? null);

        $logger->expects(static::once())->method('error');
        static::assertSame('foobar', $handler->getPath());

        try {
            $handler->handle(
                Psr17FactoryDiscovery::findServerRequestFactory()->createServerRequest('GET', '/foobar'),
                Psr17FactoryDiscovery::findResponseFactory()->createResponse(501),
                $context,
                new HttpHandlerStack([$handler])
            );
            static::fail('We expect an exception');
        } catch (\Throwable $throwable) {
            static::assertSame('Oh nose', $throwable->getMessage());
        }
    }

    public function testRunDispatchesByRequestMethod(): void
    {
        $handler = new class() extends HttpHandlerContract {
            protected function supports(): string
            {
                return 'foobar';
            }

            protected function options(
                ServerRequestInterface $request,
                ResponseInterface $response,
                HttpHandleContextInterface $context
            ): ResponseInterface {
                return parent::options($request, $response->withHeader('X-Handled-By', 'options'), $context);
            }

            protected function get(
                ServerRequestInterface $request,
                ResponseInterface $response,
                HttpHandleContextInterface $context
            ): ResponseInterface {
                return parent::get($request, $response->withHeader('X-Handled-By', 'get'), $context);
            }

            protected function post(
                ServerRequestInterface $request,
                ResponseInterface $response,
                HttpHandleContextInterface $context
            ): ResponseInterface {
                return parent::post($request, $response->withHeader('X-Handled-By', 'post'), $context);
            }

            protected function put(
                ServerRequestInterface $request,
                ResponseInterface $response,
                HttpHandleContextInterface $context
            ): ResponseInterface {
                return parent::put($request, $response->withHeader('X-Handled-By', 'put'), $context);
            }

            protected function patch(
                ServerRequestInterface $request,
                ResponseInterface $response,
                HttpHandleContextInterface $context
            ): ResponseInterface {
                return parent::patch($request, $response->withHeader('X-Handled-By', 'patch'), $context);
            }

            protected function delete(
                ServerRequestInterface $request,
                ResponseInterface $response,
                HttpHandleContextInterface $context
            ): ResponseInterface {
                return parent::delete($request, $response->withHeader('X-Handled-By', 'delete'), $context);
            }
        };
        $requestFactory = Psr17FactoryDiscovery::findServerRequestFactory();
        $responseFactory = Psr17FactoryDiscovery::findResponseFactory();
        $context = $this->createMock(HttpHandleContextInterface::class);
        $methods = [
            'OPTIONS' => 'options',
            'GET' => 'get',
            'POST' => 'post',
            'PUT' => 'put',
            'PATCH' => 'patch',
            'DELETE' => 'delete',
            'HEAD' => '',
        ];

        foreach ($methods as $method => $handledBy) {
            $response = $handler->handle(
                $requestFactory->createServerRequest($method, '/foobar'),
                $responseFactory->createResponse(200),
                $context,
                new HttpHandlerStack([])
            );

            static::assertSame($handledBy, $response->getHeaderLine('X-Handled-By'), $method);
        }
    }

    public function testLogErrorsOfTheCurrentHandler(): void
    {
        $exception = new \RuntimeException('Current failed');
        $handler = new class($exception) extends HttpHandlerContract {
            private \Throwable $exception;

            public function __construct(\Throwable $exception)
            {
                $this->exception = $exception;
            }

            protected function supports(): string
            {
                return '/foobar';
            }

            protected function run(
                ServerRequestInterface $request,
                ResponseInterface $response,
                HttpHandleContextInterface $context
            ): ResponseInterface {
                throw $this->exception;
            }
        };
        $request = Psr17FactoryDiscovery::findServerRequestFactory()->createServerRequest('GET', '/foobar');
        $response = Psr17FactoryDiscovery::findResponseFactory()->createResponse(200);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('error')
            ->with('handleCurrent failed', [
                'code' => 1636735336,
                'path' => 'foobar',
                'request' => $request,
                'response' => $response,
                'exception' => $exception,
            ]);

        try {
            $handler->handle($request, $response, $this->createHandleContext($logger), new HttpHandlerStack([]));
            static::fail('The exception of the handler is expected to be thrown');
        } catch (\RuntimeException $thrown) {
            static::assertSame($exception, $thrown);
        }
    }

    public function testLogErrorsOfTheNextHandler(): void
    {
        $exception = new \RuntimeException('Next failed');
        $handler = new class() extends HttpHandlerContract {
            protected function supports(): string
            {
                return '/foobar';
            }
        };
        $request = Psr17FactoryDiscovery::findServerRequestFactory()->createServerRequest('GET', '/foobar');
        $response = Psr17FactoryDiscovery::findResponseFactory()->createResponse(200);
        $stack = $this->createMock(HttpHandlerStackInterface::class);
        $stack->method('next')->willThrowException($exception);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('error')
            ->with('handleNext failed', [
                'code' => 1636735335,
                'path' => 'foobar',
                'request' => $request,
                'response' => $response,
                'exception' => $exception,
            ]);

        try {
            $handler->handle($request, $response, $this->createHandleContext($logger), $stack);
            static::fail('The exception of the next handler is expected to be thrown');
        } catch (\RuntimeException $thrown) {
            static::assertSame($exception, $thrown);
        }
    }

    public function testRethrowErrorsOfTheNextHandlerWithoutLogger(): void
    {
        $exception = new \RuntimeException('Next failed');
        $handler = new class() extends HttpHandlerContract {
            protected function supports(): string
            {
                return '/foobar';
            }
        };
        $stack = $this->createMock(HttpHandlerStackInterface::class);
        $stack->method('next')->willThrowException($exception);

        try {
            $handler->handle(
                Psr17FactoryDiscovery::findServerRequestFactory()->createServerRequest('GET', '/foobar'),
                Psr17FactoryDiscovery::findResponseFactory()->createResponse(200),
                $this->createHandleContext(null),
                $stack
            );
            static::fail('The exception of the next handler is expected to be thrown');
        } catch (\RuntimeException $thrown) {
            static::assertSame($exception, $thrown);
        }
    }

    public function testStackLogsTheExecutedHandler(): void
    {
        $response = Psr17FactoryDiscovery::findResponseFactory()->createResponse(200);
        $handler = $this->createMock(HttpHandlerContract::class);
        $handler->expects(static::once())->method('handle')->willReturn($response);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('debug')
            ->with('Execute FlowComponent web http handler', ['web_http_handler' => $handler]);

        $stack = new HttpHandlerStack([$handler]);
        $stack->setLogger($logger);

        static::assertSame($response, $stack->next(
            Psr17FactoryDiscovery::findServerRequestFactory()->createServerRequest('GET', '/foobar'),
            Psr17FactoryDiscovery::findResponseFactory()->createResponse(501),
            $this->createMock(HttpHandleContextInterface::class)
        ));
    }

    private function createHandleContext(?LoggerInterface $logger): HttpHandleContextInterface
    {
        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->willReturnCallback(
            static fn (string $id) => $id === LoggerInterface::class ? $logger : null
        );
        $context = $this->createMock(HttpHandleContextInterface::class);
        $context->method('getContainer')->willReturn($container);

        return $context;
    }
}
