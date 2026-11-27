<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Web\Http\Support;

use Heptacom\HeptaConnect\Portal\Base\Web\Http\Support\DefaultRequestHeaders;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\Support\DefaultRequestHeaders
 */
final class DefaultRequestHeadersTest extends TestCase
{
    public function testHeaderNamesAreCaseInsensitive(): void
    {
        $headers = (new DefaultRequestHeaders())->withHeader('X-Custom', ['first' => 'a', 'second' => 'b']);

        static::assertSame(['x-custom' => ['a', 'b']], $headers->getHeaders());
        static::assertTrue($headers->hasHeader('X-CUSTOM'));
        static::assertSame(['a', 'b'], $headers->getHeader('x-Custom'));
        static::assertSame('a, b', $headers->getHeaderLine('X-Custom'));
    }

    public function testMissingHeaders(): void
    {
        $headers = new DefaultRequestHeaders();

        static::assertFalse($headers->hasHeader('X-Custom'));
        static::assertSame([], $headers->getHeader('X-Custom'));
        static::assertSame('', $headers->getHeaderLine('X-Custom'));
    }

    public function testWithAddedHeaderAppendsValues(): void
    {
        $headers = (new DefaultRequestHeaders())->withHeader('X-Custom', ['a']);

        $added = $headers->withAddedHeader('X-CUSTOM', ['key' => 'b']);

        static::assertSame(['a', 'b'], $added->getHeader('X-Custom'));
        static::assertSame(['a'], $headers->getHeader('X-Custom'));
    }

    public function testWithoutHeaderRemovesCaseInsensitive(): void
    {
        $headers = (new DefaultRequestHeaders())
            ->withHeader('X-Custom', ['a'])
            ->withHeader('X-Other', ['b']);

        $removed = $headers->withoutHeader('X-CUSTOM');

        static::assertSame(['x-other' => ['b']], $removed->getHeaders());
        static::assertSame(['x-custom' => ['a'], 'x-other' => ['b']], $headers->getHeaders());
    }

    public function testWithHeaderKeepsTheOriginalUnchanged(): void
    {
        $headers = new DefaultRequestHeaders();

        $headers->withHeader('X-Custom', ['a']);

        static::assertSame([], $headers->getHeaders());
    }
}
