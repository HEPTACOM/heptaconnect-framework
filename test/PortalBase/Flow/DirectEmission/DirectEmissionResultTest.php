<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Flow\DirectEmission;

use Heptacom\HeptaConnect\Portal\Base\Flow\DirectEmission\DirectEmissionResult;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Flow\DirectEmission\DirectEmissionResult
 */
final class DirectEmissionResultTest extends TestCase
{
    public function testErrorsAreCollected(): void
    {
        $result = new DirectEmissionResult();

        static::assertFalse($result->hasErrors());
        static::assertSame([], $result->getErrors());

        $first = new \RuntimeException('first');
        $second = new \LogicException('second');
        $result->addError($first);
        $result->addError($second);

        static::assertTrue($result->hasErrors());
        static::assertSame([$first, $second], $result->getErrors());
    }
}
