<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Portal\Exception;

use Heptacom\HeptaConnect\Core\Portal\Exception\ServiceNotFoundException;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Portal\Exception\ServiceNotFoundException
 */
final class ServiceNotFoundExceptionTest extends TestCase
{
    public function testServiceIdIsPartOfTheException(): void
    {
        $previous = new \RuntimeException('previous');
        $exception = new ServiceNotFoundException('service.id', $previous);

        static::assertSame('service.id', $exception->getId());
        static::assertSame('Service by id service.id not found', $exception->getMessage());
        static::assertSame(0, $exception->getCode());
        static::assertSame($previous, $exception->getPrevious());
    }
}
