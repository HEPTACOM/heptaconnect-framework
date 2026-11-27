<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Reception;

use Heptacom\HeptaConnect\Core\Reception\ReceiverCodeOriginFinder;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Portal\Base\Builder\Component\Receiver;
use Heptacom\HeptaConnect\Portal\Base\Builder\Token\ReceiverToken;
use Heptacom\HeptaConnect\Portal\Base\FlowComponent\CodeOrigin;
use Heptacom\HeptaConnect\Portal\Base\FlowComponent\Exception\CodeOriginNotFound;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiverContract;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Reception\ReceiverCodeOriginFinder
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\Receiver
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\ReceiverToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\FlowComponent\CodeOrigin
 * @covers \Heptacom\HeptaConnect\Portal\Base\FlowComponent\Exception\CodeOriginNotFound
 */
final class ReceiverCodeOriginFinderTest extends TestCase
{
    public function testOriginOfABuiltReceiverIsItsRunMethodFirst(): void
    {
        $token = new ReceiverToken(FooBarEntity::class);
        $runLine = __LINE__ + 1;
        $token->setRun(static function (): void {
        });
        $token->setBatch(static function (): void {
        });

        $this->assertOrigin($runLine, $runLine + 1, new Receiver($token));
    }

    public function testOriginOfABuiltReceiverWithoutRunMethodIsItsBatchMethod(): void
    {
        $token = new ReceiverToken(FooBarEntity::class);
        $batchLine = __LINE__ + 1;
        $token->setBatch(static function (): void {
        });

        $this->assertOrigin($batchLine, $batchLine + 1, new Receiver($token));
    }

    public function testBuiltReceiverWithoutUserCodeHasNoOrigin(): void
    {
        $token = new ReceiverToken(FooBarEntity::class);
        $token->setRun(\Closure::fromCallable('strlen'));
        $receiver = new Receiver($token);

        try {
            (new ReceiverCodeOriginFinder())->findOrigin($receiver);
            static::fail('The code origin is expected to be not found');
        } catch (CodeOriginNotFound $exception) {
            static::assertSame($receiver, $exception->getFlowComponent());
            static::assertSame(1641079368, $exception->getCode());
            static::assertNull($exception->getPrevious());
        }
    }

    public function testOriginOfAReceiverClassIsTheClass(): void
    {
        $classLine = __LINE__ + 1;
        $receiver = new class() extends ReceiverContract {
            public function supports(): string
            {
                return FooBarEntity::class;
            }
        };

        $this->assertOrigin($classLine, $classLine + 5, $receiver);
    }

    private function assertOrigin(int $startLine, int $endLine, ReceiverContract $receiver): void
    {
        $origin = (new ReceiverCodeOriginFinder())->findOrigin($receiver);

        static::assertInstanceOf(CodeOrigin::class, $origin);
        static::assertSame(__FILE__, $origin->getFilepath());
        static::assertSame($startLine, $origin->getStartLine());
        static::assertSame($endLine, $origin->getEndLine());
    }
}
