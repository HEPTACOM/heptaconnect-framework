<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\MultiNamespace\Portal;

use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalContract;

final class MultiNamespacePortal extends PortalContract
{
    public function getPsr4(): array
    {
        return [
            __NAMESPACE__ . '\\' => __DIR__ . \DIRECTORY_SEPARATOR,
            'Heptacom\\HeptaConnect\\Core\\Test\\Fixture\\ContainerBuilder\\MultiNamespace\\Library\\' => \dirname(__DIR__) . \DIRECTORY_SEPARATOR . 'Library' . \DIRECTORY_SEPARATOR,
        ];
    }
}
