<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\Portal;

use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerContract;

final class ContainerBuilderHttpHandler extends HttpHandlerContract
{
    protected function supports(): string
    {
        return 'container-builder/service';
    }
}
