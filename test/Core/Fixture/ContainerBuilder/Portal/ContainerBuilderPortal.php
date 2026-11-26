<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\Portal;

use Heptacom\HeptaConnect\Core\Portal\PortalStackServiceContainerBuilder;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalContract;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

final class ContainerBuilderPortal extends PortalContract
{
    public function buildContainer(ContainerBuilder $containerBuilder): void
    {
        parent::buildContainer($containerBuilder);

        $containerBuilder->setDefinition('123', (new Definition())->setSynthetic(true));
        $containerBuilder->setDefinition('explorer.by-id', new Definition(ContainerBuilderExplorer::class));
        $containerBuilder->setDefinition(
            'emitter.pre-tagged',
            (new Definition(ContainerBuilderEmitter::class))
                ->addTag(PortalStackServiceContainerBuilder::EMITTER_SOURCE_TAG, ['priority' => 5])
        );
    }
}
