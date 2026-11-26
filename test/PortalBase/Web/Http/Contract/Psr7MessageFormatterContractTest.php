<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Web\Http\Contract;

use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\Psr7MessageFormatterContract;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\MessageInterface;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\Psr7MessageFormatterContract
 */
final class Psr7MessageFormatterContractTest extends TestCase
{
    public function testFormatMessageRejectsMessagesByDefault(): void
    {
        $formatter = new class() extends Psr7MessageFormatterContract {
        };

        $this->expectException(\InvalidArgumentException::class);

        $formatter->formatMessage($this->createMock(MessageInterface::class));
    }

    public function testGetFileExtensionRejectsMessagesByDefault(): void
    {
        $formatter = new class() extends Psr7MessageFormatterContract {
        };

        $this->expectException(\InvalidArgumentException::class);

        $formatter->getFileExtension($this->createMock(MessageInterface::class));
    }
}
