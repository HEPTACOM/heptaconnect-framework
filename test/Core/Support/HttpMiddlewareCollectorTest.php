<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Support;

use Heptacom\HeptaConnect\Core\Support\HttpMiddlewareCollector;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\MiddlewareInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Support\HttpMiddlewareCollector
 */
final class HttpMiddlewareCollectorTest extends TestCase
{
    public function testMiddlewaresAreIteratedAsListInTheGivenOrder(): void
    {
        $first = $this->createMock(MiddlewareInterface::class);
        $second = $this->createMock(MiddlewareInterface::class);

        $collector = new HttpMiddlewareCollector(new \ArrayIterator([
            'first' => $first,
            'second' => $second,
        ]));

        static::assertSame([$first, $second], \iterator_to_array($collector));
    }
}
