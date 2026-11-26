<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Storage\Base\Test;

use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\PreviewPortalNodeKey;
use Heptacom\HeptaConnect\Storage\Base\Test\Fixture\Portal;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Storage\Base\PreviewPortalNodeKey
 */
final class PreviewPortalNodeKeyTest extends TestCase
{
    public function testKeyKeepsPortalType(): void
    {
        $key = new PreviewPortalNodeKey(Portal::class);

        static::assertSame(Portal::class, $key->getPortalType());
        static::assertSame(['preview' => Portal::class], $key->jsonSerialize());
        static::assertSame($key, $key->withAlias());
        static::assertSame($key, $key->withoutAlias());
    }

    public function testKeyEqualsItself(): void
    {
        $key = new PreviewPortalNodeKey(Portal::class);

        static::assertTrue($key->equals($key));
    }

    public function testKeyEqualsKeyOfSamePortalType(): void
    {
        $key = new PreviewPortalNodeKey(Portal::class);

        static::assertTrue($key->equals(new PreviewPortalNodeKey(Portal::class)));
    }

    public function testKeyDiffersFromKeyOfOtherPortalType(): void
    {
        $key = new PreviewPortalNodeKey(Portal::class);

        static::assertFalse($key->equals(new PreviewPortalNodeKey(PreviewPortalNodeKey::class)));
    }

    public function testKeyDiffersFromOtherKeyClass(): void
    {
        $key = new PreviewPortalNodeKey(Portal::class);

        static::assertFalse($key->equals($this->createMock(PortalNodeKeyInterface::class)));
    }
}
