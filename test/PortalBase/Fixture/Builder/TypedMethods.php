<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Fixture\Builder;

use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\ParentClass;

final class TypedMethods extends ParentClass
{
    public function selfAndParent(self $self, parent $parent, string $scalar, $untyped): void
    {
    }
}
