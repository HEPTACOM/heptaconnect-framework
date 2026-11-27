<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Emission;

use Heptacom\HeptaConnect\Core\Emission\EmitterCodeOriginFinder;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Portal\Base\Builder\Component\Emitter;
use Heptacom\HeptaConnect\Portal\Base\Builder\Token\EmitterToken;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterContract;
use Heptacom\HeptaConnect\Portal\Base\FlowComponent\CodeOrigin;
use Heptacom\HeptaConnect\Portal\Base\FlowComponent\Exception\CodeOriginNotFound;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Emission\EmitterCodeOriginFinder
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\Emitter
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\EmitterToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\FlowComponent\CodeOrigin
 * @covers \Heptacom\HeptaConnect\Portal\Base\FlowComponent\Exception\CodeOriginNotFound
 */
final class EmitterCodeOriginFinderTest extends TestCase
{
    public function testOriginOfABuiltEmitterIsItsRunMethodFirst(): void
    {
        $token = new EmitterToken(FooBarEntity::class);
        $runLine = __LINE__ + 1;
        $token->setRun(static function (): void {
        });
        $token->setBatch(static fn (): array => []);
        $token->setExtend(static fn (): array => []);

        $this->assertOrigin($runLine, $runLine + 1, new Emitter($token));
    }

    public function testOriginOfABuiltEmitterWithoutRunMethodIsItsBatchMethod(): void
    {
        $token = new EmitterToken(FooBarEntity::class);
        $batchLine = __LINE__ + 1;
        $token->setBatch(static function (): array {
            return [];
        });
        $token->setExtend(static fn (): array => []);

        $this->assertOrigin($batchLine, $batchLine + 2, new Emitter($token));
    }

    public function testOriginOfABuiltEmitterWithOnlyAnExtendMethodIsItsExtendMethod(): void
    {
        $token = new EmitterToken(FooBarEntity::class);
        $extendLine = __LINE__ + 1;
        $token->setExtend(static fn (): array => []);

        $this->assertOrigin($extendLine, $extendLine, new Emitter($token));
    }

    public function testBuiltEmitterWithoutUserCodeHasNoOrigin(): void
    {
        $token = new EmitterToken(FooBarEntity::class);
        $token->setRun(\Closure::fromCallable('strlen'));
        $emitter = new Emitter($token);

        try {
            (new EmitterCodeOriginFinder())->findOrigin($emitter);
            static::fail('The code origin is expected to be not found');
        } catch (CodeOriginNotFound $exception) {
            static::assertSame($emitter, $exception->getFlowComponent());
            static::assertSame(1637607653, $exception->getCode());
            static::assertNull($exception->getPrevious());
        }
    }

    public function testOriginOfAnEmitterClassIsTheClass(): void
    {
        $classLine = __LINE__ + 1;
        $emitter = new class() extends EmitterContract {
            public function supports(): string
            {
                return FooBarEntity::class;
            }
        };

        $this->assertOrigin($classLine, $classLine + 5, $emitter);
    }

    private function assertOrigin(int $startLine, int $endLine, EmitterContract $emitter): void
    {
        $origin = (new EmitterCodeOriginFinder())->findOrigin($emitter);

        static::assertInstanceOf(CodeOrigin::class, $origin);
        static::assertSame(__FILE__, $origin->getFilepath());
        static::assertSame($startLine, $origin->getStartLine());
        static::assertSame($endLine, $origin->getEndLine());
    }
}
