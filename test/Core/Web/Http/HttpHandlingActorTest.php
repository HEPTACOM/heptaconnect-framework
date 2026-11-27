<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Web\Http;

use Heptacom\HeptaConnect\Core\Component\LogMessage;
use Heptacom\HeptaConnect\Core\Web\Http\HttpHandlingActor;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandleContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerContract;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerStack;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Component\LogMessage
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\HttpHandlingActor
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerStack
 */
final class HttpHandlingActorTest extends TestCase
{
    public function testActingFails(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('critical')
            ->with(LogMessage::WEB_HTTP_HANDLE_NO_THROW());

        $stack = new HttpHandlerStack([new class() extends HttpHandlerContract {
            protected function supports(): string
            {
                return 'foobar';
            }

            protected function run(
                ServerRequestInterface $request,
                ResponseInterface $response,
                HttpHandleContextInterface $context
            ): ResponseInterface {
                throw new \Exception('catch me if you can');
            }
        }]);

        $request = $this->createMock(ServerRequestInterface::class);
        $response = $this->createMock(ResponseInterface::class);
        $response->method('withStatus')->willReturnSelf();
        $actor = new HttpHandlingActor($logger);
        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->willReturnCallback(static fn (string $id) => [
            LoggerInterface::class => $logger,
        ][$id] ?? null);
        $context = $this->createMock(HttpHandleContextInterface::class);
        $context->method('getContainer')->willReturn($container);

        $actor->performHttpHandling($request, $response, $stack, $context);
    }

    public function testResponseOfTheStackIsReturned(): void
    {
        $factory = new Psr17Factory();
        $request = $factory->createServerRequest('GET', 'https://example.com/');
        $response = $factory->createResponse(501);
        $stackResponse = $factory->createResponse(201);
        $context = $this->createMock(HttpHandleContextInterface::class);

        $stack = $this->createMock(HttpHandlerStackInterface::class);
        $stack->expects(static::once())
            ->method('next')
            ->with($request, $response, $context)
            ->willReturn($stackResponse);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::never())->method('critical');

        static::assertSame($stackResponse, (new HttpHandlingActor($logger))->performHttpHandling($request, $response, $stack, $context));
    }

    public function testThrowingStackIsLoggedAndAnsweredWith500(): void
    {
        $factory = new Psr17Factory();
        $request = $factory->createServerRequest('GET', 'https://example.com/');
        $exception = new \RuntimeException('stack failed');

        $stack = $this->createMock(HttpHandlerStackInterface::class);
        $stack->method('next')->willThrowException($exception);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('critical')
            ->with(LogMessage::WEB_HTTP_HANDLE_NO_THROW(), [
                'code' => 1636845126,
                'request' => $request,
                'stack' => $stack,
                'exception' => $exception,
            ]);

        $response = (new HttpHandlingActor($logger))->performHttpHandling(
            $request,
            $factory->createResponse(501),
            $stack,
            $this->createMock(HttpHandleContextInterface::class)
        );

        static::assertSame(500, $response->getStatusCode());
    }
}
