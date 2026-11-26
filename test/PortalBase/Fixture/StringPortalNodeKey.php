<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Fixture;

use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\StorageKeyInterface;

final class StringPortalNodeKey implements PortalNodeKeyInterface
{
    private string $id;

    public function __construct(string $id)
    {
        $this->id = $id;
    }

    public function equals(StorageKeyInterface $other): bool
    {
        return $other instanceof self && $other->id === $this->id;
    }

    #[\ReturnTypeWillChange]
    public function jsonSerialize()
    {
        return $this->id;
    }

    public function withAlias(): PortalNodeKeyInterface
    {
        return $this;
    }

    public function withoutAlias(): PortalNodeKeyInterface
    {
        return $this;
    }
}
