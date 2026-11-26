<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass;

use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PackageContract;

final class EarlyPackage extends PackageContract
{
    public function getDefaultFlowComponentPriority(): int
    {
        return -100;
    }
}
