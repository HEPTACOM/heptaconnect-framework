<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Profiling;

use Heptacom\HeptaConnect\Portal\Base\Profiling\ProfilerContract;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Profiling\ProfilerContract
 */
final class ProfilerContractTest extends TestCase
{
    public function testSessionsCanBeHandledByDefault(): void
    {
        $profiler = new class() extends ProfilerContract {
        };

        $this->expectNotToPerformAssertions();

        $profiler->start('session', 'kind');
        $profiler->start('nested');
        $profiler->stopAndIgnore();
        $profiler->stop(new \RuntimeException());
    }
}
