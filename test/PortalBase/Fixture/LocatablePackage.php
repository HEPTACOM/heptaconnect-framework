<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Fixture;

use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PackageContract;

final class LocatablePackage extends PackageContract
{
    private ?string $path = null;

    public function setPath(string $path): void
    {
        $this->path = $path;
    }

    protected function getPath(): string
    {
        return $this->path ?? parent::getPath();
    }
}
