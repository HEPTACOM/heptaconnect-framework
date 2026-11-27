<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\File\Filesystem\Exception;

use Heptacom\HeptaConnect\Portal\Base\File\Filesystem\Exception\UnexpectedFormatOfUriException;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\File\Filesystem\Exception\UnexpectedFormatOfUriException
 */
final class UnexpectedFormatOfUriExceptionTest extends TestCase
{
    public function testArgumentAndFormatAreKept(): void
    {
        $previous = new \RuntimeException();
        $exception = new UnexpectedFormatOfUriException('foo', 'scheme://path', 1234, $previous);

        static::assertSame('foo', $exception->getArgument());
        static::assertSame('scheme://path', $exception->getFormat());
        static::assertSame('The given argument "foo" does not match the URI format "scheme://path"', $exception->getMessage());
        static::assertSame(1234, $exception->getCode());
        static::assertSame($previous, $exception->getPrevious());
    }
}
