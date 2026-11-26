<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Dataset\Base\Test\Support;

use Heptacom\HeptaConnect\Dataset\Base\Test\Fixture\SerializationDatasetEntity;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\AttachmentCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\DependencyCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\DeferralAwareTrait
 */
final class DeferralAwareTraitTest extends TestCase
{
    public function testDeferralsAreResolvedOnce(): void
    {
        $calls = [];
        $entity = new SerializationDatasetEntity();
        $entity->defer(static function () use (&$calls): void {
            $calls[] = 'first';
        });
        $entity->defer(static function () use (&$calls): void {
            $calls[] = 'second';
        });

        $entity->resolveDeferrals();
        static::assertSame(['first', 'second'], $calls);

        $entity->resolveDeferrals();
        static::assertSame(['first', 'second'], $calls);
    }

    public function testCopiedDeferralsAreResolvedByTheTarget(): void
    {
        $calls = [];
        $source = new SerializationDatasetEntity();
        $target = new SerializationDatasetEntity();
        $source->defer(static function () use (&$calls): void {
            $calls[] = 'source';
        });

        $source->copyDeferrals($target);
        $target->resolveDeferrals();
        static::assertSame(['source'], $calls);

        $source->resolveDeferrals();
        static::assertSame(['source', 'source'], $calls);
    }
}
