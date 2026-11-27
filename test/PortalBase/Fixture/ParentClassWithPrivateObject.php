<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Fixture;

class ParentClassWithPrivateObject
{
    private object $privateObject;

    public function __construct(object $privateObject)
    {
        $this->privateObject = $privateObject;
    }
}
