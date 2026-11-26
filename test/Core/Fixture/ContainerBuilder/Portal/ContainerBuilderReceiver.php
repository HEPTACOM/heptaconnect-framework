<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\Portal;

use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiverContract;

final class ContainerBuilderReceiver extends ReceiverContract
{
    public function supports(): string
    {
        return FooBarEntity::class;
    }
}
