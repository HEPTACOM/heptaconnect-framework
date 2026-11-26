<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\FirstExtension;

use Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\Portal\ContainerBuilderPortal;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalExtensionContract;

final class FirstExtension extends PortalExtensionContract
{
    public function supports(): string
    {
        return ContainerBuilderPortal::class;
    }
}
