<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Portal\Exception;

use Heptacom\HeptaConnect\Core\Portal\Exception\ServiceNotInstantiableEndlessLoopDetected;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Portal\Exception\ServiceNotInstantiableEndlessLoopDetected
 */
final class ServiceNotInstantiableEndlessLoopDetectedTest extends TestCase
{
    public function testExceptionDescribesTheLoop(): void
    {
        $previous = new \RuntimeException('previous');
        $exception = new ServiceNotInstantiableEndlessLoopDetected($previous);

        static::assertSame('Only callables have been returned', $exception->getMessage());
        static::assertSame(0, $exception->getCode());
        static::assertSame($previous, $exception->getPrevious());
    }
}
