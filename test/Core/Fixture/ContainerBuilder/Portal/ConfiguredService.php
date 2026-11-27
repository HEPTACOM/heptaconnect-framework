<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\Portal;

final class ConfiguredService
{
    private string $greeting;

    public function __construct(string $configGreeting = 'default')
    {
        $this->greeting = $configGreeting;
    }

    public function getGreeting(): string
    {
        return $this->greeting;
    }
}
