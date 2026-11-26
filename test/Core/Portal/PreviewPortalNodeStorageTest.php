<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Portal;

use Heptacom\HeptaConnect\Core\Portal\PreviewPortalNodeStorage;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Portal\PreviewPortalNodeStorage
 */
final class PreviewPortalNodeStorageTest extends TestCase
{
    public function testNothingCanBeStored(): void
    {
        $storage = new PreviewPortalNodeStorage();

        static::assertFalse($storage->set('key', 'value'));
        static::assertFalse($storage->setMultiple(['key' => 'value']));
        static::assertFalse($storage->has('key'));
        static::assertSame('default', $storage->get('key', 'default'));
        static::assertSame([], \iterable_to_array($storage->list()));
        static::assertSame(
            ['a' => 'default', 'b' => 'default'],
            \iterable_to_array($storage->getMultiple(['a', 'b'], 'default'))
        );
    }

    public function testNothingCanBeDeleted(): void
    {
        $storage = new PreviewPortalNodeStorage();

        static::assertFalse($storage->delete('key'));
        static::assertFalse($storage->deleteMultiple(['key']));
        static::assertFalse($storage->clear());
    }
}
