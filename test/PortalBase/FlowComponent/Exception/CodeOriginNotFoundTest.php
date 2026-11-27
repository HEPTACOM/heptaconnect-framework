<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\FlowComponent\Exception;

use Heptacom\HeptaConnect\Portal\Base\FlowComponent\Exception\CodeOriginNotFound;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\FlowComponent\Exception\CodeOriginNotFound
 */
final class CodeOriginNotFoundTest extends TestCase
{
    public function testExceptionKeepsTheFlowComponent(): void
    {
        $flowComponent = new \stdClass();
        $previous = new \RuntimeException();
        $exception = new CodeOriginNotFound($flowComponent, 1234, $previous);

        static::assertSame($flowComponent, $exception->getFlowComponent());
        static::assertSame('Could not find code origin of a flow component', $exception->getMessage());
        static::assertSame(1234, $exception->getCode());
        static::assertSame($previous, $exception->getPrevious());
    }
}
