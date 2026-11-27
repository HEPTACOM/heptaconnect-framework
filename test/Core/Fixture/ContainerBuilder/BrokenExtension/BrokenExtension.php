<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\BrokenExtension;

use Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\Portal\ContainerBuilderPortal;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalExtensionContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\Exception\DelegatingLoaderLoadException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class BrokenExtension extends PortalExtensionContract
{
    public function buildContainer(ContainerBuilder $containerBuilder): void
    {
        throw new DelegatingLoaderLoadException('broken/services.yml', 1700000000);
    }

    public function supports(): string
    {
        return ContainerBuilderPortal::class;
    }
}
