<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Fixture\Builder;

use Heptacom\HeptaConnect\Portal\Base\Builder\ResolveArgumentsTrait;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalNodeContextInterface;
use Psr\Container\ContainerInterface;

class ArgumentResolver
{
    use ResolveArgumentsTrait;

    public function resolve(\Closure $method, PortalNodeContextInterface $context): array
    {
        return $this->resolveArguments($method, $context, function (
            int $_propertyIndex,
            string $propertyName,
            ?string $propertyType,
            ContainerInterface $container
        ) {
            return $this->resolveFromContainer($container, $propertyType, $propertyName);
        });
    }

    public function type(\ReflectionParameter $parameter, \ReflectionFunctionAbstract $function): ?string
    {
        return $this->getType($parameter, $function);
    }
}
