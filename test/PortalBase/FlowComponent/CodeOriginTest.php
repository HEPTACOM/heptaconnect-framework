<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\FlowComponent;

use Heptacom\HeptaConnect\Portal\Base\FlowComponent\CodeOrigin;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\FlowComponent\CodeOrigin
 */
final class CodeOriginTest extends TestCase
{
    public function testCodeOriginNamesFileAndLines(): void
    {
        $codeOrigin = new CodeOrigin('/path/to/flow-component.php', 12, 34);

        static::assertSame('/path/to/flow-component.php', $codeOrigin->getFilepath());
        static::assertSame(12, $codeOrigin->getStartLine());
        static::assertSame(34, $codeOrigin->getEndLine());
        static::assertSame('/path/to/flow-component.php:12-34', (string) $codeOrigin);
    }
}
