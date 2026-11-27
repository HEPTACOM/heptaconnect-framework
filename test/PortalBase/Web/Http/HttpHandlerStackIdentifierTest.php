<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Web\Http;

use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerStackIdentifier;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerStackIdentifier
 */
final class HttpHandlerStackIdentifierTest extends TestCase
{
    public function testJsonSerialization(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $identifier = new HttpHandlerStackIdentifier($portalNodeKey, 'foo/bar');

        static::assertSame($portalNodeKey, $identifier->getPortalNodeKey());
        static::assertSame('foo/bar', $identifier->getPath());
        static::assertSame([
            'portalNodeKey' => $portalNodeKey,
            'path' => 'foo/bar',
        ], $identifier->jsonSerialize());
    }
}
