<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass;

use Heptacom\HeptaConnect\Portal\Base\Profiling\ProfilerAwareInterface;
use Heptacom\HeptaConnect\Portal\Base\Profiling\ProfilerContract;

final class ProfilerAwareService implements ProfilerAwareInterface
{
    public function setProfiler(ProfilerContract $profiler): void
    {
    }
}
