<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\SecondExtension;

use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterContract;

final class SecondExtensionStatusReporter extends StatusReporterContract
{
    public function supportsTopic(): string
    {
        return 'second-extension';
    }
}
