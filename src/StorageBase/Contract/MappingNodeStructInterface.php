<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Storage\Base\Contract;

use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\MappingNodeKeyInterface;

/**
 * Describes a mapping node by its storage key and its entity type.
 */
interface MappingNodeStructInterface
{
    /**
     * Returns the storage key of the mapping node.
     */
    public function getKey(): MappingNodeKeyInterface;

    /**
     * Returns the entity type of the mapping node.
     *
     * @return class-string<DatasetEntityContract>
     */
    public function getEntityType(): string;
}
