<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\Portal;

use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterContract;

final class ContainerBuilderStatusReporter extends StatusReporterContract
{
    public function supportsTopic(): string
    {
        return 'container-builder-service';
    }
}
