<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Reception\Support;

use Heptacom\HeptaConnect\Core\Reception\Support\PrimaryKeyChangesAttachable;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Reception\Support\PrimaryKeyChangesAttachable
 */
final class PrimaryKeyChangesAttachableTest extends TestCase
{
    public function testWithoutChangesThereIsNoForeignKey(): void
    {
        $changes = new PrimaryKeyChangesAttachable(FooBarEntity::class);

        static::assertSame(FooBarEntity::class, $changes->getForeignEntityType());
        static::assertSame([], $changes->getForeignKeys());
        static::assertNull($changes->getFirstForeignKey());
        static::assertNull($changes->getForeignKey());
    }

    public function testEveryChangeIsRecordedOnce(): void
    {
        $changes = new PrimaryKeyChangesAttachable(FooBarEntity::class);
        $changes->setForeignKey('a');
        $changes->setForeignKey('a');
        $changes->setForeignKey('b');
        $changes->setForeignKey(null);

        static::assertSame(['a', 'b', null], $changes->getForeignKeys());
        static::assertSame('a', $changes->getFirstForeignKey());
        static::assertNull($changes->getForeignKey());
    }

    public function testAnInitiallyMissingKeyIsRecorded(): void
    {
        $changes = new PrimaryKeyChangesAttachable(FooBarEntity::class);
        $changes->setForeignKey(null);
        $changes->setForeignKey('a');

        static::assertSame([null, 'a'], $changes->getForeignKeys());
        static::assertNull($changes->getFirstForeignKey());
        static::assertSame('a', $changes->getForeignKey());
    }
}
