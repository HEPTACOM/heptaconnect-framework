<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\StorageKey;

use Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;

/**
 * @extends AbstractCollection<PortalNodeKeyInterface>
 */
class PortalNodeKeyCollection extends AbstractCollection
{
    protected function isValidItem($item): bool
    {
        return $item instanceof PortalNodeKeyInterface;
    }
}
