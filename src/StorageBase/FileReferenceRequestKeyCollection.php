<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Storage\Base;

use Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection;
use Heptacom\HeptaConnect\Storage\Base\Contract\FileReferenceRequestKeyInterface;

/**
 * @extends AbstractCollection<FileReferenceRequestKeyInterface>
 */
final class FileReferenceRequestKeyCollection extends AbstractCollection
{
    protected function isValidItem($item): bool
    {
        return $item instanceof FileReferenceRequestKeyInterface;
    }
}
