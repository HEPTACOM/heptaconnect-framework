<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Storage;

use Heptacom\HeptaConnect\Core\Storage\Contract\StreamPathContract;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Storage\Contract\StreamPathContract
 */
final class StreamPathTest extends TestCase
{
    public function testContract(): void
    {
        $testValue = 'fab0c9b5-40d4-439a-a3c9-9fe8bdc33676';

        $streamPath = new class($testValue) extends StreamPathContract {
            private string $prefix;

            public function __construct(string $prefix)
            {
                $this->prefix = $prefix;
            }

            public function buildPath(string $filename): string
            {
                return $this->prefix . $filename;
            }
        };

        static::assertSame($testValue . 'foobar', $streamPath->buildPath('foobar'));
    }

    public function testPathIsNestedByThreePairsOfTheFilename(): void
    {
        $streamPath = new StreamPathContract();

        static::assertSame(
            StreamPathContract::STORAGE_LOCATION . '/ab/cd/ef/abcdefgh',
            $streamPath->buildPath('abcdefgh')
        );
        static::assertSame(
            StreamPathContract::STORAGE_LOCATION . '/ab/c/abc',
            $streamPath->buildPath('abc')
        );
    }
}
