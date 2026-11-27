<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass;

use Psr\Log\LoggerInterface;

final class ConfigurationBoundService
{
    public function __construct(
        string $configFooBarBazQux,
        int $configCount,
        float $configRate,
        bool $configFlag,
        array $configList,
        ?string $configOptional,
        \ArrayObject $configObject,
        LoggerInterface $configLogger,
        iterable $configIterable,
        $configUntyped,
        string $other
    ) {
    }

    public function setConfigCallValue(string $configCallValue): void
    {
    }
}
