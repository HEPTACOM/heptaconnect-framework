<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Portal\Exception;

use Heptacom\HeptaConnect\Core\Portal\Exception\ServiceNotInstantiable;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Portal\Exception\ServiceNotInstantiable
 */
final class ServiceNotInstantiableTest extends TestCase
{
    public function testServiceIdIsPartOfTheException(): void
    {
        $previous = new \RuntimeException('previous');
        $exception = new ServiceNotInstantiable('service.id', $previous);

        static::assertSame('service.id', $exception->getId());
        static::assertSame('Service by id service.id could not be instantiated', $exception->getMessage());
        static::assertSame(0, $exception->getCode());
        static::assertSame($previous, $exception->getPrevious());
    }
}
