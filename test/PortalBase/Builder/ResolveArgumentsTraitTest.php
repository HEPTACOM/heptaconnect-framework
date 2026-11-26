<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Builder;

use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\ConfigurationContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalNodeContextInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\StorageKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\Builder\ArgumentResolver;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\Builder\ParentTypedTrait;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\Builder\TypedMethods;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\ParentClass;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandleContextInterface;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\ResolveArgumentsTrait
 */
final class ResolveArgumentsTraitTest extends TestCase
{
    public function testContextIsPassedForEveryContextType(): void
    {
        $context = $this->createMock(HttpHandleContextInterface::class);
        $context->method('getContainer')->willReturn($this->createContainer([], $this->createConfiguration([])));

        static::assertSame([$context, $context], (new ArgumentResolver())->resolve(
            static function (PortalNodeContextInterface $context, HttpHandleContextInterface $httpContext): void {
            },
            $context
        ));
    }

    public function testScalarParametersGetConfigurationValuesByTheirName(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $configuration = $this->createConfiguration([
            'foo_bar' => 'snake',
            'baz.qux' => 42,
            'some-thing' => ['list'],
            'plain' => true,
            'ratio' => 0.5,
            'logger' => 'no service',
            'untyped' => 'no type',
        ]);

        $arguments = (new ArgumentResolver())->resolve(
            static function (
                string $configFooBar,
                int $configBazQux,
                array $configSomeThing,
                bool $configPlain,
                float $configRatio,
                ?string $configMissing,
                LoggerInterface $configLogger,
                $configUntyped
            ): void {
            },
            $this->createContext($this->createContainer([
                LoggerInterface::class => $logger,
                'string' => 'string from container',
            ], $configuration))
        );

        static::assertSame([
            'snake',
            42,
            ['list'],
            true,
            0.5,
            'string from container',
            $logger,
            null,
        ], $arguments);
    }

    public function testServicesAreResolvedByTypeAndNameBeforeType(): void
    {
        $namedLogger = $this->createMock(LoggerInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $arguments = (new ArgumentResolver())->resolve(
            static function (LoggerInterface $auditLogger, LoggerInterface $logger): void {
            },
            $this->createContext($this->createContainer([
                LoggerInterface::class . ' $auditLogger' => $namedLogger,
                LoggerInterface::class => $logger,
            ], $this->createConfiguration([])))
        );

        static::assertSame([$namedLogger, $logger], $arguments);
    }

    public function testConfigurationIsReadOncePerPortalNode(): void
    {
        $portalNodeA = $this->createPortalNodeKey();
        $portalNodeB = $this->createPortalNodeKey();
        $currentPortalNode = null;
        $keysCalls = 0;

        $configuration = $this->createMock(ConfigurationContract::class);
        $configuration->method('keys')->willReturnCallback(static function () use (&$keysCalls): array {
            ++$keysCalls;

            return ['name', 'other'];
        });
        $configuration->method('get')->willReturnCallback(
            static function (string $name) use (&$currentPortalNode, $portalNodeA, $portalNodeB): string {
                $portalNode = 'none';

                if ($currentPortalNode === $portalNodeA) {
                    $portalNode = 'A';
                } elseif ($currentPortalNode === $portalNodeB) {
                    $portalNode = 'B';
                }

                return $name . ' of ' . $portalNode;
            }
        );

        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->willReturnCallback(
            static function (string $id) use (&$currentPortalNode, $configuration) {
                return [
                    PortalNodeKeyInterface::class => $currentPortalNode,
                    ConfigurationContract::class => $configuration,
                ][$id] ?? null;
            }
        );

        $resolver = new ArgumentResolver();
        $method = static function (string $configName, string $configOther): void {
        };
        $context = $this->createContext($container);
        $resolved = [];

        foreach ([null, $portalNodeA, $portalNodeB, $portalNodeA, $portalNodeB] as $portalNode) {
            $currentPortalNode = $portalNode;
            $resolved[] = $resolver->resolve($method, $context);
        }

        static::assertSame([
            ['name of none', 'other of none'],
            ['name of A', 'other of A'],
            ['name of B', 'other of B'],
            ['name of A', 'other of A'],
            ['name of B', 'other of B'],
        ], $resolved);
        static::assertSame(3, $keysCalls);
    }

    public function testArgumentsCanBeResolvedInSubclasses(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $resolver = new class() extends ArgumentResolver {
            public function resolveWithIndex(\Closure $method, PortalNodeContextInterface $context): array
            {
                return $this->resolveArguments(
                    $method,
                    $context,
                    static fn (int $index, string $name, ?string $type, ContainerInterface $container): array => [$index, $name, $type, $container->get((string) $type)]
                );
            }
        };

        static::assertSame([[0, 'logger', LoggerInterface::class, $logger]], $resolver->resolveWithIndex(
            static function (LoggerInterface $logger): void {
            },
            $this->createContext($this->createContainer([LoggerInterface::class => $logger], $this->createConfiguration([])))
        ));
    }

    public function testTypesOfMethodParametersResolveSelfAndParent(): void
    {
        $resolver = new ArgumentResolver();
        $method = new \ReflectionMethod(TypedMethods::class, 'selfAndParent');
        $traitMethod = new \ReflectionMethod(ParentTypedTrait::class, 'withParent');
        $closure = new \ReflectionFunction(static function (self $self): void {
        });

        static::assertSame(
            [TypedMethods::class, ParentClass::class, 'string', null],
            \array_map(static fn (\ReflectionParameter $parameter): ?string => $resolver->type($parameter, $method), $method->getParameters())
        );
        static::assertNull($resolver->type($traitMethod->getParameters()[0], $traitMethod));
        static::assertSame('self', $resolver->type($closure->getParameters()[0], $closure));
    }

    /**
     * @param array<string, mixed> $values
     */
    private function createConfiguration(array $values): ConfigurationContract
    {
        $configuration = $this->createMock(ConfigurationContract::class);
        $configuration->method('keys')->willReturn(\array_keys($values));
        $configuration->method('get')->willReturnCallback(static fn (string $name) => $values[$name] ?? null);

        return $configuration;
    }

    /**
     * @param array<string, mixed> $services
     */
    private function createContainer(array $services, ConfigurationContract $configuration): ContainerInterface
    {
        $services[ConfigurationContract::class] = $configuration;
        $services[PortalNodeKeyInterface::class] = $this->createPortalNodeKey();

        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->willReturnCallback(static fn (string $id): bool => \array_key_exists($id, $services));
        $container->method('get')->willReturnCallback(static fn (string $id) => $services[$id] ?? null);

        return $container;
    }

    private function createContext(ContainerInterface $container): PortalNodeContextInterface
    {
        $context = $this->createMock(PortalNodeContextInterface::class);
        $context->method('getContainer')->willReturn($container);

        return $context;
    }

    private function createPortalNodeKey(): PortalNodeKeyInterface
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('equals')->willReturnCallback(
            static fn (StorageKeyInterface $other): bool => $other === $portalNodeKey
        );

        return $portalNodeKey;
    }
}
