<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Storage\Exception;

use Heptacom\HeptaConnect\Core\Storage\Exception\GzipCompressException;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Storage\Exception\GzipCompressException
 */
final class GzipCompressExceptionTest extends TestCase
{
    public function testCodeAndPreviousExceptionAreKept(): void
    {
        $previous = new \RuntimeException('previous');
        $exception = new GzipCompressException(1637432095, $previous);

        static::assertSame(1637432095, $exception->getCode());
        static::assertSame($previous, $exception->getPrevious());
    }
}
