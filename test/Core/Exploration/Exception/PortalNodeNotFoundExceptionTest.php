<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Exploration\Exception;

use Heptacom\HeptaConnect\Core\Exploration\Exception\PortalNodeNotFoundException;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarPortal;
use Heptacom\HeptaConnect\Storage\Base\PreviewPortalNodeKey;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Exploration\Exception\PortalNodeNotFoundException
 * @covers \Heptacom\HeptaConnect\Storage\Base\PreviewPortalNodeKey
 */
final class PortalNodeNotFoundExceptionTest extends TestCase
{
    public function testExceptionNamesTheMissingPortalNode(): void
    {
        $portalNodeKey = new PreviewPortalNodeKey(FooBarPortal::class);
        $previous = new \RuntimeException();
        $exception = new PortalNodeNotFoundException($portalNodeKey, 42, $previous);

        static::assertSame($portalNodeKey, $exception->getPortalNodeKey());
        static::assertSame('Portal by key \'' . \json_encode($portalNodeKey) . '\' not found', $exception->getMessage());
        static::assertSame(42, $exception->getCode());
        static::assertSame($previous, $exception->getPrevious());
    }

    public function testCodeIsZeroByDefault(): void
    {
        $exception = new PortalNodeNotFoundException(new PreviewPortalNodeKey(FooBarPortal::class));

        static::assertSame(0, $exception->getCode());
        static::assertNull($exception->getPrevious());
    }
}
