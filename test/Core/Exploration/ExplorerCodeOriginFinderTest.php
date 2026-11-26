<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Exploration;

use Heptacom\HeptaConnect\Core\Exploration\ExplorerCodeOriginFinder;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Portal\Base\Builder\Component\Explorer;
use Heptacom\HeptaConnect\Portal\Base\Builder\Token\ExplorerToken;
use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExplorerContract;
use Heptacom\HeptaConnect\Portal\Base\FlowComponent\CodeOrigin;
use Heptacom\HeptaConnect\Portal\Base\FlowComponent\Exception\CodeOriginNotFound;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Exploration\ExplorerCodeOriginFinder
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\Explorer
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\ExplorerToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\FlowComponent\CodeOrigin
 * @covers \Heptacom\HeptaConnect\Portal\Base\FlowComponent\Exception\CodeOriginNotFound
 */
final class ExplorerCodeOriginFinderTest extends TestCase
{
    public function testOriginOfABuiltExplorerIsItsRunMethodFirst(): void
    {
        $token = new ExplorerToken(FooBarEntity::class);
        $runLine = __LINE__ + 1;
        $token->setRun(static function (): array {
            return [];
        });
        $token->setIsAllowed(static fn (): bool => true);

        $this->assertOrigin($runLine, $runLine + 2, new Explorer($token));
    }

    public function testOriginOfABuiltExplorerWithoutRunMethodIsItsIsAllowedMethod(): void
    {
        $token = new ExplorerToken(FooBarEntity::class);
        $isAllowedLine = __LINE__ + 1;
        $token->setIsAllowed(static fn (): bool => true);

        $this->assertOrigin($isAllowedLine, $isAllowedLine, new Explorer($token));
    }

    public function testBuiltExplorerWithoutUserCodeHasNoOrigin(): void
    {
        $token = new ExplorerToken(FooBarEntity::class);
        $token->setRun(\Closure::fromCallable('strlen'));
        $explorer = new Explorer($token);

        try {
            (new ExplorerCodeOriginFinder())->findOrigin($explorer);
            static::fail('The code origin is expected to be not found');
        } catch (CodeOriginNotFound $exception) {
            static::assertSame($explorer, $exception->getFlowComponent());
            static::assertSame(1637421327, $exception->getCode());
            static::assertNull($exception->getPrevious());
        }
    }

    public function testOriginOfAnExplorerClassIsTheClass(): void
    {
        $classLine = __LINE__ + 1;
        $explorer = new class() extends ExplorerContract {
            public function supports(): string
            {
                return FooBarEntity::class;
            }
        };

        $this->assertOrigin($classLine, $classLine + 5, $explorer);
    }

    private function assertOrigin(int $startLine, int $endLine, ExplorerContract $explorer): void
    {
        $origin = (new ExplorerCodeOriginFinder())->findOrigin($explorer);

        static::assertInstanceOf(CodeOrigin::class, $origin);
        static::assertSame(__FILE__, $origin->getFilepath());
        static::assertSame($startLine, $origin->getStartLine());
        static::assertSame($endLine, $origin->getEndLine());
    }
}
