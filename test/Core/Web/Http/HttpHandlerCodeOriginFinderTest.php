<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Web\Http;

use Heptacom\HeptaConnect\Core\Web\Http\HttpHandlerCodeOriginFinder;
use Heptacom\HeptaConnect\Portal\Base\Builder\Component\HttpHandler;
use Heptacom\HeptaConnect\Portal\Base\Builder\Token\HttpHandlerToken;
use Heptacom\HeptaConnect\Portal\Base\FlowComponent\CodeOrigin;
use Heptacom\HeptaConnect\Portal\Base\FlowComponent\Exception\CodeOriginNotFound;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerContract;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\HttpHandlerCodeOriginFinder
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\HttpHandler
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\HttpHandlerToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\FlowComponent\CodeOrigin
 * @covers \Heptacom\HeptaConnect\Portal\Base\FlowComponent\Exception\CodeOriginNotFound
 */
final class HttpHandlerCodeOriginFinderTest extends TestCase
{
    public function testOriginOfAShortNotationHttpHandlerIsItsRunClosure(): void
    {
        $token = new HttpHandlerToken('foo');
        $startLine = __LINE__ + 1;
        $token->setRun(static function (): void {
        });
        $token->setGet(static function (): void {
        });

        $origin = (new HttpHandlerCodeOriginFinder())->findOrigin(new HttpHandler($token));

        static::assertSame(__FILE__, $origin->getFilepath());
        static::assertSame($startLine, $origin->getStartLine());
        static::assertSame($startLine + 1, $origin->getEndLine());
    }

    public function testOriginOfAShortNotationHttpHandlerIsItsFirstClosureWithKnownSource(): void
    {
        $token = new HttpHandlerToken('foo');
        $token->setRun(\Closure::fromCallable('strlen'));
        $startLine = __LINE__ + 1;
        $token->setDelete(static function (): void {
        });

        $origin = (new HttpHandlerCodeOriginFinder())->findOrigin(new HttpHandler($token));

        static::assertSame(__FILE__, $origin->getFilepath());
        static::assertSame($startLine, $origin->getStartLine());
        static::assertSame($startLine + 1, $origin->getEndLine());
    }

    public function testShortNotationHttpHandlerWithoutClosureWithKnownSourceHasNoOrigin(): void
    {
        $token = new HttpHandlerToken('foo');
        $token->setRun(\Closure::fromCallable('strlen'));
        $httpHandler = new HttpHandler($token);

        try {
            (new HttpHandlerCodeOriginFinder())->findOrigin($httpHandler);
            static::fail('Expected exception');
        } catch (CodeOriginNotFound $exception) {
            static::assertSame(1637607699, $exception->getCode());
            static::assertSame($httpHandler, $exception->getFlowComponent());
            static::assertNull($exception->getPrevious());
        }
    }

    public function testShortNotationHttpHandlerWithoutClosuresHasNoOrigin(): void
    {
        $this->expectException(CodeOriginNotFound::class);
        $this->expectExceptionCode(1637607699);

        (new HttpHandlerCodeOriginFinder())->findOrigin(new HttpHandler(new HttpHandlerToken('foo')));
    }

    public function testOriginOfAHttpHandlerClassIsTheClass(): void
    {
        $startLine = __LINE__ + 1;
        $httpHandler = new class() extends HttpHandlerContract {
            protected function supports(): string
            {
                return 'foo';
            }
        };
        $endLine = __LINE__ - 1;

        $origin = (new HttpHandlerCodeOriginFinder())->findOrigin($httpHandler);

        static::assertEquals(new CodeOrigin(__FILE__, $startLine, $endLine), $origin);
    }
}
