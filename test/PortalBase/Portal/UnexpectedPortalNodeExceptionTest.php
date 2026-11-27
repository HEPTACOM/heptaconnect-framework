<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Portal;

use Heptacom\HeptaConnect\Portal\Base\Portal\Exception\UnexpectedPortalNodeException;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\Portal;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PackageContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Exception\UnexpectedPortalNodeException
 */
final class UnexpectedPortalNodeExceptionTest extends TestCase
{
    public function testExceptionDetectsTypeCorrectly(): void
    {
        $e = new UnexpectedPortalNodeException(null);
        static::assertEquals('null', $e->getType());
        static::assertStringContainsString($e->getType(), $e->getMessage());
        static::assertEquals(0, $e->getCode());

        $e = new UnexpectedPortalNodeException(new Portal());
        static::assertEquals(Portal::class, $e->getType());
        static::assertStringContainsString($e->getType(), $e->getMessage());
        static::assertEquals(0, $e->getCode());
    }

    public function testMessageNamesTheTypeAndCodeAndPreviousArePassedOn(): void
    {
        $previous = new \RuntimeException();

        $e = new UnexpectedPortalNodeException(null);
        static::assertSame('Unexpected portal node of type null', $e->getMessage());
        static::assertNull($e->getPrevious());

        $e = new UnexpectedPortalNodeException(new Portal(), 1234, $previous);
        static::assertSame('Unexpected portal node of type ' . Portal::class, $e->getMessage());
        static::assertSame(1234, $e->getCode());
        static::assertSame($previous, $e->getPrevious());
    }
}
