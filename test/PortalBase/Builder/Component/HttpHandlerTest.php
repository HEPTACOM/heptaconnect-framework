<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Builder\Component;

use Heptacom\HeptaConnect\Portal\Base\Builder\Component\HttpHandler;
use Heptacom\HeptaConnect\Portal\Base\Builder\Exception\InvalidResultException;
use Heptacom\HeptaConnect\Portal\Base\Builder\Token\HttpHandlerToken;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\ConfigurationContract;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandleContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerStackInterface;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\BindThisTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\HttpHandler
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Exception\InvalidResultException
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\ResolveArgumentsTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\HttpHandlerToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerContract
 */
final class HttpHandlerTest extends TestCase
{
    private const METHODS = ['run', 'options', 'get', 'post', 'put', 'patch', 'delete'];

    public function testClosuresAreOnlyKeptWhenTheTokenHasThem(): void
    {
        $token = new HttpHandlerToken('/foo/bar');
        $handler = new HttpHandler($token);

        static::assertSame('foo/bar', $handler->getPath());

        foreach (self::METHODS as $method) {
            static::assertNull($this->getMethodClosure($handler, $method), $method);
        }

        $closures = [];

        foreach (self::METHODS as $method) {
            $closures[$method] = static fn (): string => $method;
            $token->{'set' . \ucfirst($method)}($closures[$method]);
        }

        $handler = new HttpHandler($token);

        foreach (self::METHODS as $method) {
            static::assertSame($closures[$method], $this->getMethodClosure($handler, $method), $method);
        }
    }

    /**
     * @dataProvider provideHttpMethods
     */
    public function testHttpMethodClosuresOnlyHandleTheirHttpMethod(string $method): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $handledResponse = $this->createMock(ResponseInterface::class);
        $context = $this->createContext([]);
        $token = new HttpHandlerToken('foobar');
        $token->{'set' . \ucfirst($method)}(static fn (): ResponseInterface => $handledResponse);
        $handler = new HttpHandler($token);

        static::assertSame(
            $handledResponse,
            $handler->handle($this->createRequest(\mb_strtoupper($method)), $response, $context, $this->createStack())
        );
        static::assertSame(
            $response,
            $handler->handle($this->createRequest('HEAD'), $response, $context, $this->createStack())
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public function provideHttpMethods(): iterable
    {
        foreach (self::METHODS as $method) {
            if ($method !== 'run') {
                yield $method => [$method];
            }
        }
    }

    public function testRunHandlesEveryHttpMethodAndTakesPrecedence(): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $runResponse = $this->createMock(ResponseInterface::class);
        $getResponse = $this->createMock(ResponseInterface::class);
        $context = $this->createContext([]);
        $token = new HttpHandlerToken('foobar');
        $token->setRun(static fn (): ResponseInterface => $runResponse);
        $token->setGet(static fn (): ResponseInterface => $getResponse);
        $handler = new HttpHandler($token);

        static::assertSame($runResponse, $handler->handle($this->createRequest('GET'), $response, $context, $this->createStack()));
        static::assertSame($runResponse, $handler->handle($this->createRequest('HEAD'), $response, $context, $this->createStack()));
    }

    public function testClosureGetsRequestResponseContextAndServices(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $context = $this->createContext([LoggerInterface::class => $logger]);
        $request = $this->createRequest('GET');
        $response = $this->createMock(ResponseInterface::class);
        $arguments = [];

        $token = new HttpHandlerToken('foobar');
        $token->setGet(static function (
            RequestInterface $request,
            ResponseInterface $response,
            HttpHandleContextInterface $context,
            LoggerInterface $logger,
            $untyped
        ) use (&$arguments): ResponseInterface {
            $arguments = [$request, $response, $context, $logger, $untyped];

            return $response;
        });

        static::assertSame($response, (new HttpHandler($token))->handle($request, $response, $context, $this->createStack()));
        static::assertSame([$request, $response, $context, $logger, null], $arguments);
    }

    public function testClosureHasToReturnAResponse(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $token = new HttpHandlerToken('foobar');
        $token->setPost(static fn (): string => 'not a response');

        $logger->expects(static::once())->method('error')->with('handleCurrent failed');

        try {
            (new HttpHandler($token))->handle(
                $this->createRequest('POST'),
                $this->createMock(ResponseInterface::class),
                $this->createContext([LoggerInterface::class => $logger]),
                $this->createStack()
            );
            static::fail('The handler has to fail on a result that is no response');
        } catch (InvalidResultException $exception) {
            static::assertSame(1637440327, $exception->getCode());
            static::assertSame(
                'Short-noted HttpHandler failed in post to return ' . ResponseInterface::class,
                $exception->getMessage()
            );
        }
    }

    private function getMethodClosure(HttpHandler $handler, string $method): ?\Closure
    {
        return $handler->{'get' . \ucfirst($method) . 'Method'}();
    }

    private function createRequest(string $method): ServerRequestInterface
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getMethod')->willReturn($method);

        return $request;
    }

    /**
     * @param array<string, mixed> $services
     */
    private function createContext(array $services): HttpHandleContextInterface
    {
        $config = $this->createMock(ConfigurationContract::class);
        $config->method('keys')->willReturn([]);
        $services[ConfigurationContract::class] = $config;

        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->willReturnCallback(static fn (string $id): bool => \array_key_exists($id, $services));
        $container->method('get')->willReturnCallback(static fn (string $id) => $services[$id] ?? null);

        $context = $this->createMock(HttpHandleContextInterface::class);
        $context->method('getContainer')->willReturn($container);

        return $context;
    }

    private function createStack(): HttpHandlerStackInterface
    {
        $stack = $this->createMock(HttpHandlerStackInterface::class);
        $stack->method('next')->willReturnArgument(1);

        return $stack;
    }
}
