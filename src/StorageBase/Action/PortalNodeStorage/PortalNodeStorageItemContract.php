<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage;

use Heptacom\HeptaConnect\Dataset\Base\AttachmentCollection;
use Heptacom\HeptaConnect\Dataset\Base\Contract\AttachmentAwareInterface;
use Heptacom\HeptaConnect\Dataset\Base\Support\AttachmentAwareTrait;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;

/**
 * Entry of a portal node storage, as the portal node storage actions return it.
 */
abstract class PortalNodeStorageItemContract implements AttachmentAwareInterface
{
    use AttachmentAwareTrait;

    private PortalNodeKeyInterface $portalNodeKey;

    private string $storageKey;

    private string $type;

    private string $value;

    public function __construct(PortalNodeKeyInterface $portalNodeKey, string $storageKey, string $type, string $value)
    {
        $this->attachments = new AttachmentCollection();
        $this->portalNodeKey = $portalNodeKey;
        $this->storageKey = $storageKey;
        $this->type = $type;
        $this->value = $value;
    }

    /**
     * Returns the key of the portal node, whose storage holds the entry.
     */
    public function getPortalNodeKey(): PortalNodeKeyInterface
    {
        return $this->portalNodeKey;
    }

    /**
     * Returns the key the entry is stored under.
     */
    public function getStorageKey(): string
    {
        return $this->storageKey;
    }

    /**
     * Returns the normalization type that is needed to denormalize the value.
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * Returns the value in its normalized form.
     */
    public function getValue(): string
    {
        return $this->value;
    }
}
