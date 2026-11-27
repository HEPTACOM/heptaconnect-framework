<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\StatusReporting;

use Heptacom\HeptaConnect\Core\StatusReporting\StatusReporterCodeOriginFinder;
use Heptacom\HeptaConnect\Portal\Base\Builder\Component\StatusReporter;
use Heptacom\HeptaConnect\Portal\Base\Builder\Token\StatusReporterToken;
use Heptacom\HeptaConnect\Portal\Base\FlowComponent\CodeOrigin;
use Heptacom\HeptaConnect\Portal\Base\FlowComponent\Exception\CodeOriginNotFound;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterContract;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\StatusReporting\StatusReporterCodeOriginFinder
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\StatusReporter
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\StatusReporterToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\FlowComponent\CodeOrigin
 * @covers \Heptacom\HeptaConnect\Portal\Base\FlowComponent\Exception\CodeOriginNotFound
 */
final class StatusReporterCodeOriginFinderTest extends TestCase
{
    public function testOriginOfABuiltStatusReporterIsItsRunMethod(): void
    {
        $token = new StatusReporterToken('health');
        $runLine = __LINE__ + 1;
        $token->setRun(static function (): array {
            return [];
        });

        $this->assertOrigin($runLine, $runLine + 2, new StatusReporter($token));
    }

    /**
     * @dataProvider provideRunMethodsWithoutUserCode
     */
    public function testBuiltStatusReporterWithoutUserCodeHasNoOrigin(?\Closure $run): void
    {
        $token = new StatusReporterToken('health');

        if ($run instanceof \Closure) {
            $token->setRun($run);
        }

        $statusReporter = new StatusReporter($token);

        try {
            (new StatusReporterCodeOriginFinder())->findOrigin($statusReporter);
            static::fail('The code origin is expected to be not found');
        } catch (CodeOriginNotFound $exception) {
            static::assertSame($statusReporter, $exception->getFlowComponent());
            static::assertSame(1641079371, $exception->getCode());
            static::assertNull($exception->getPrevious());
        }
    }

    public static function provideRunMethodsWithoutUserCode(): iterable
    {
        yield 'no run method' => [null];
        yield 'internal function' => [\Closure::fromCallable('strlen')];
    }

    public function testOriginOfAStatusReporterClassIsTheClass(): void
    {
        $classLine = __LINE__ + 1;
        $statusReporter = new class() extends StatusReporterContract {
            public function supportsTopic(): string
            {
                return 'health';
            }
        };

        $this->assertOrigin($classLine, $classLine + 5, $statusReporter);
    }

    private function assertOrigin(int $startLine, int $endLine, StatusReporterContract $statusReporter): void
    {
        $origin = (new StatusReporterCodeOriginFinder())->findOrigin($statusReporter);

        static::assertInstanceOf(CodeOrigin::class, $origin);
        static::assertSame(__FILE__, $origin->getFilepath());
        static::assertSame($startLine, $origin->getStartLine());
        static::assertSame($endLine, $origin->getEndLine());
    }
}
