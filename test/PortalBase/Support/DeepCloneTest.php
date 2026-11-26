<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Support;

use Heptacom\HeptaConnect\Portal\Base\Support\Contract\DeepCloneContract;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Support\Contract\DeepCloneContract
 */
final class DeepCloneTest extends TestCase
{
    public function testNestedObjectsAreCloned(): void
    {
        $nested = new \ArrayObject(['value']);
        $original = new \ArrayObject(['nested' => $nested]);

        $clone = (new DeepCloneContract())->deepClone($original);

        static::assertEquals($original, $clone);
        static::assertNotSame($original, $clone);
        static::assertNotSame($nested, $clone['nested']);
    }
}
