<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass;

use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;

final class LoggerAwareService implements LoggerAwareInterface
{
    use LoggerAwareTrait;
}
