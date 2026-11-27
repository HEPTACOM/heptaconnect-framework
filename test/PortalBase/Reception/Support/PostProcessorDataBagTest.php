<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Reception\Support;

use Heptacom\HeptaConnect\Portal\Base\Reception\Support\PostProcessorDataBag;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Reception\Support\PostProcessorDataBag
 */
final class PostProcessorDataBagTest extends TestCase
{
    public function testItemsAreOrderedByPriority(): void
    {
        $bag = new PostProcessorDataBag();
        $low = new \ArrayObject();
        $default = new \ArrayObject();
        $high = new \ArrayObject();

        $bag->add($low, -1);
        $bag->add($default);
        $bag->add($high, 1);

        static::assertSame([$high, $default, $low], \iterable_to_array($bag->of(\ArrayObject::class), false));
    }

    public function testOfFiltersByClass(): void
    {
        $bag = new PostProcessorDataBag();
        $arrayObject = new \ArrayObject();
        $bag->add($arrayObject);
        $bag->add(new \stdClass());

        static::assertSame([$arrayObject], \iterable_to_array($bag->of(\Countable::class), false));
    }

    public function testRemoveDropsOneOccurrencePerPriority(): void
    {
        $bag = new PostProcessorDataBag();
        $removed = new \stdClass();
        $kept = new \stdClass();
        $bag->add($removed);
        $bag->add($kept);
        $bag->add($removed);
        $bag->add($removed, 5);

        $bag->remove($removed);

        static::assertSame([$kept, $removed], \iterable_to_array($bag->of(\stdClass::class), false));
    }
}
