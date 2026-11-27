<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Web\Http;

use Heptacom\HeptaConnect\Core\Web\Http\HttpHandlerStackBuilder;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandleContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerContract;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerCollection;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\HttpHandlerStackBuilder
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerStack
 */
final class HttpHandlerStackBuilderTest extends TestCase
{
    public function testStackBuilderManualOrder(): void
    {
        $stackBuilder = new HttpHandlerStackBuilder(
            new HttpHandlerCollection(),
            'foobar',
            $this->createMock(LoggerInterface::class),
        );

        $calc = [];

        $handler1 = $this->createMock(HttpHandlerContract::class);
        $handler1->method('handle')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                    ResponseInterface $response,
                    HttpHandleContextInterface $context,
                    HttpHandlerStackInterface $stack
                ) use (&$calc) {
                    $calc[] = 1;

                    return $stack->next($request, $response, $context);
                }
            );
        $handler1->method('supports')->willReturn('foobar');

        $handler2 = $this->createMock(HttpHandlerContract::class);
        $handler2->method('handle')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                    ResponseInterface $response,
                    HttpHandleContextInterface $context,
                    HttpHandlerStackInterface $stack
                ) use (&$calc) {
                    $calc[] = 2;

                    return $stack->next($request, $response, $context);
                }
            );
        $handler2->method('supports')->willReturn('foobar');
        $stackBuilder->push($handler1); // resembles source
        $stackBuilder->push($handler2); // resembles decorators
        $stack = $stackBuilder->build();
        $stack->next(
            $this->createMock(ServerRequestInterface::class),
            $this->createMock(ResponseInterface::class),
            $this->createMock(HttpHandleContextInterface::class)
        );

        static::assertEquals([2, 1], $calc);
    }

    public function testStackBuilderOrderFromCtor(): void
    {
        $calc = [];

        $handler1 = $this->createMock(HttpHandlerContract::class);
        $handler1->method('handle')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                    ResponseInterface $response,
                    HttpHandleContextInterface $context,
                    HttpHandlerStackInterface $stack
                ) use (&$calc) {
                    $calc[] = 1;

                    return $stack->next($request, $response, $context);
                }
            );
        $handler1->method('supports')->willReturn('foobar');

        $handler2 = $this->createMock(HttpHandlerContract::class);
        $handler2->method('handle')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                    ResponseInterface $response,
                    HttpHandleContextInterface $context,
                    HttpHandlerStackInterface $stack
                ) use (&$calc) {
                    $calc[] = 2;

                    return $stack->next($request, $response, $context);
                }
            );
        $handler2->method('supports')->willReturn('foobar');

        $stackBuilder = new HttpHandlerStackBuilder(
            new HttpHandlerCollection([$handler1, $handler2, $handler2]),
            'foobar',
            $this->createMock(LoggerInterface::class),
        );

        $stackBuilder->pushSource();
        $stackBuilder->pushDecorators();
        $stack = $stackBuilder->build();

        $stack->next(
            $this->createMock(ServerRequestInterface::class),
            $this->createMock(ResponseInterface::class),
            $this->createMock(HttpHandleContextInterface::class)
        );

        static::assertEquals([2, 1], $calc);
    }

    public function testPushedHttpHandlerOfAnotherPathIsIgnored(): void
    {
        $logger = $this->createLogger();
        $httpHandler = $this->createHttpHandler('other');
        $stackBuilder = new HttpHandlerStackBuilder(new HttpHandlerCollection(), 'foobar', $logger);

        $stackBuilder->push($httpHandler);

        static::assertTrue($stackBuilder->isEmpty());
        static::assertSame([[
            LogLevel::DEBUG,
            'HttpHandlerStackBuilder: Tried to push an arbitrary http handler, but it does not support path foobar.',
            ['web_http_handler' => $httpHandler],
        ]], $logger->logs);
    }

    public function testPushedHttpHandlerOfThePathIsAdded(): void
    {
        $logger = $this->createLogger();
        $httpHandler = $this->createHttpHandler('foobar');
        $stackBuilder = new HttpHandlerStackBuilder(new HttpHandlerCollection(), 'foobar', $logger);

        $stackBuilder->push($httpHandler);

        static::assertFalse($stackBuilder->isEmpty());
        static::assertSame([[
            LogLevel::DEBUG,
            'HttpHandlerStackBuilder: Pushed an arbitrary http handler.',
            ['web_http_handler' => $httpHandler],
        ]], $logger->logs);
    }

    public function testStackStaysEmptyWithoutHttpHandlersForThePath(): void
    {
        $logger = $this->createLogger();
        $stackBuilder = new HttpHandlerStackBuilder(
            new HttpHandlerCollection([$this->createHttpHandler('other')]),
            'foobar',
            $logger
        );

        $stackBuilder->pushSource()->pushDecorators();

        static::assertTrue($stackBuilder->isEmpty());
        static::assertSame([], $logger->logs);
    }

    public function testPushingSourceAndDecoratorsIsLogged(): void
    {
        $logger = $this->createLogger();
        $source = $this->createHttpHandler('foobar');
        $stackBuilder = new HttpHandlerStackBuilder(
            new HttpHandlerCollection([$source, $this->createHttpHandler('foobar')]),
            'foobar',
            $logger
        );

        $stackBuilder->pushSource();

        static::assertSame([[
            LogLevel::DEBUG,
            'HttpHandlerStackBuilder: Pushed the source http handler.',
            ['web_http_handler' => $source],
        ]], $logger->logs);

        $logger->logs = [];
        $stackBuilder->pushDecorators();

        static::assertCount(1, $logger->logs);
        static::assertSame(LogLevel::DEBUG, $logger->logs[0][0]);
        static::assertSame('HttpHandlerStackBuilder: Pushed a decorator http handler.', $logger->logs[0][1]);
        static::assertArrayHasKey('web_http_handler', $logger->logs[0][2]);
    }

    public function testBuiltStackRunsClonesOfTheHttpHandlersAndLogsToTheSameLogger(): void
    {
        $logger = $this->createLogger();
        $handled = new \ArrayObject();
        $httpHandler = new class($handled) extends HttpHandlerContract {
            private \ArrayObject $handled;

            public function __construct(\ArrayObject $handled)
            {
                $this->handled = $handled;
            }

            public function handle(
                ServerRequestInterface $request,
                ResponseInterface $response,
                HttpHandleContextInterface $context,
                HttpHandlerStackInterface $stack
            ): ResponseInterface {
                $this->handled->append($this);

                return $stack->next($request, $response, $context);
            }

            protected function supports(): string
            {
                return 'foobar';
            }
        };
        $stackBuilder = new HttpHandlerStackBuilder(new HttpHandlerCollection(), 'foobar', $logger);
        $stackBuilder->push($httpHandler);
        $logger->logs = [];

        $stack = $stackBuilder->build();

        static::assertSame([[LogLevel::DEBUG, 'HttpHandlerStackBuilder: Built emitter stack.', []]], $logger->logs);

        $logger->logs = [];
        $response = $this->createMock(ResponseInterface::class);

        static::assertSame($response, $stack->next(
            $this->createMock(ServerRequestInterface::class),
            $response,
            $this->createMock(HttpHandleContextInterface::class)
        ));
        static::assertCount(1, $handled);
        static::assertNotSame($httpHandler, $handled[0]);
        static::assertEquals($httpHandler, $handled[0]);
        static::assertCount(1, $logger->logs);
        static::assertSame('Execute FlowComponent web http handler', $logger->logs[0][1]);
    }

    private function createHttpHandler(string $path): HttpHandlerContract
    {
        $httpHandler = $this->createMock(HttpHandlerContract::class);
        $httpHandler->method('supports')->willReturn($path);

        return $httpHandler;
    }

    private function createLogger(): AbstractLogger
    {
        return new class() extends AbstractLogger {
            public array $logs = [];

            public function log($level, $message, array $context = []): void
            {
                $this->logs[] = [$level, (string) $message, $context];
            }
        };
    }
}
