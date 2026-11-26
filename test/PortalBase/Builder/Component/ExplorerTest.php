<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Builder\Component;

use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Portal\Base\Builder\Component\Explorer;
use Heptacom\HeptaConnect\Portal\Base\Builder\Token\ExplorerToken;
use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExploreContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExplorerStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\ConfigurationContract;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\FirstEntity;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\SecondEntity;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\BindThisTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\Explorer
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Exception\InvalidResultException
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\ResolveArgumentsTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\ExplorerToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExplorerContract
 */
final class ExplorerTest extends TestCase
{
    public function testClosuresAreOnlyKeptWhenTheTokenHasThem(): void
    {
        $token = new ExplorerToken(FirstEntity::class);
        $explorer = new Explorer($token);

        static::assertSame(FirstEntity::class, $explorer->supports());
        static::assertNull($explorer->getRunMethod());
        static::assertNull($explorer->getIsAllowedMethod());

        $run = static fn (): array => [];
        $isAllowed = static fn (): bool => true;
        $token->setRun($run);
        $token->setIsAllowed($isAllowed);
        $explorer = new Explorer($token);

        static::assertSame($run, $explorer->getRunMethod());
        static::assertSame($isAllowed, $explorer->getIsAllowedMethod());
    }

    public function testRunGetsServicesAndYieldsItsResultsWithTheirKeys(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $context = $this->createContext([LoggerInterface::class => $logger]);
        $entity = new FirstEntity();
        $arguments = [];

        $token = new ExplorerToken(FirstEntity::class);
        $token->setRun(static function (
            LoggerInterface $logger,
            ExploreContextInterface $context
        ) use (&$arguments, $entity): iterable {
            $arguments = [$logger, $context];

            return ['a' => 'id', 'b' => 5, 'c' => $entity];
        });

        $logger->expects(static::never())->method('critical');

        static::assertSame(
            [['a', 'id'], ['b', 5], ['c', $entity]],
            $this->explore(new Explorer($token), $context, $this->createStack([]))
        );
        static::assertSame([$logger, $context], $arguments);
    }

    public function testRunHasToReturnAnIterable(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $token = new ExplorerToken(FirstEntity::class);
        $token->setRun(static fn (): string => 'not iterable');

        $logger->expects(static::once())->method('critical')->with(
            'FlowComponent explorer encountered exception in exploreCurrent(): Short-noted Explorer failed in run to return iterable of string|int|' . DatasetEntityContract::class
        );

        $explored = $this->explore(
            new Explorer($token),
            $this->createContext([LoggerInterface::class => $logger]),
            $this->createStack([])
        );

        static::assertSame([], $explored);
    }

    /**
     * @dataProvider provideInvalidRunItems
     */
    public function testRunHasToYieldIdsOrEntitiesOfTheSupportedType($invalidItem): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $token = new ExplorerToken(FirstEntity::class);
        $token->setRun(static fn (): array => ['valid', $invalidItem, 'never reached']);

        $logger->expects(static::once())->method('critical')->with(
            'FlowComponent explorer encountered exception in exploreCurrent(): Short-noted Explorer failed in run to return string|int|' . FirstEntity::class
        );

        $explored = $this->explore(
            new Explorer($token),
            $this->createContext([LoggerInterface::class => $logger]),
            $this->createStack([])
        );

        static::assertSame([[0, 'valid']], $explored);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public function provideInvalidRunItems(): iterable
    {
        yield 'entity of another type' => [new SecondEntity()];
        yield 'float' => [1.5];
        yield 'null' => [null];
        yield 'array' => [[]];
    }

    public function testRunHasToYieldDatasetEntitiesEvenWhenTheSupportedTypeIsNoEntity(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $token = new ExplorerToken(\ArrayObject::class);
        $token->setRun(static fn (): array => [new \ArrayObject()]);

        $logger->expects(static::once())->method('critical')->with(
            'FlowComponent explorer encountered exception in exploreCurrent(): Short-noted Explorer failed in run to return string|int|' . \ArrayObject::class
        );

        $explored = $this->explore(
            new Explorer($token),
            $this->createContext([LoggerInterface::class => $logger]),
            $this->createStack([])
        );

        static::assertSame([], $explored);
    }

    public function testIsAllowedGetsIdEntityAndServicesAndFiltersTheNextExplorers(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $context = $this->createContext([LoggerInterface::class => $logger]);
        $entity = new FirstEntity();
        $entity->setPrimaryKey('id-2');
        $calls = [];

        $token = new ExplorerToken(FirstEntity::class);
        $token->setIsAllowed(static function (
            string $externalId,
            ?FirstEntity $entity,
            LoggerInterface $logger
        ) use (&$calls): bool {
            $calls[] = [$externalId, $entity, $logger];

            return $externalId !== 'denied';
        });

        $logger->expects(static::never())->method('critical');

        $explored = $this->explore(
            new Explorer($token),
            $context,
            $this->createStack(['x' => 'id-1', 'y' => $entity, 'z' => 'denied'])
        );

        static::assertSame([['x', 'id-1'], ['y', $entity]], $explored);
        static::assertSame([
            ['id-1', null, $logger],
            ['id-2', $entity, $logger],
            ['denied', null, $logger],
        ], $calls);
    }

    public function testIsAllowedHasToReturnABool(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $token = new ExplorerToken(FirstEntity::class);
        $token->setIsAllowed(static fn (): string => 'yes');

        $logger->expects(static::once())->method('critical')->with(
            'FlowComponent explorer encountered exception in exploreNext(): Short-noted Explorer failed in isAllowed to return bool'
        );

        $explored = $this->explore(
            new Explorer($token),
            $this->createContext([LoggerInterface::class => $logger]),
            $this->createStack(['id-1'])
        );

        static::assertSame([], $explored);
    }

    public function testExplorerWithoutClosuresPassesResultsOfTheStackOn(): void
    {
        $logger = $this->createMock(LoggerInterface::class);

        $logger->expects(static::never())->method('critical');

        $explored = $this->explore(
            new Explorer(new ExplorerToken(FirstEntity::class)),
            $this->createContext([LoggerInterface::class => $logger]),
            $this->createStack(['id-1', 'id-2'])
        );

        static::assertSame([[0, 'id-1'], [1, 'id-2']], $explored);
    }

    /**
     * @return array<int, array{0: array-key, 1: mixed}>
     */
    private function explore(Explorer $explorer, ExploreContextInterface $context, ExplorerStackInterface $stack): array
    {
        $result = [];

        foreach ($explorer->explore($context, $stack) as $key => $value) {
            $result[] = [$key, $value];
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $services
     */
    private function createContext(array $services): ExploreContextInterface
    {
        $config = $this->createMock(ConfigurationContract::class);
        $config->method('keys')->willReturn([]);
        $services[ConfigurationContract::class] = $config;

        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->willReturnCallback(static fn (string $id): bool => \array_key_exists($id, $services));
        $container->method('get')->willReturnCallback(static fn (string $id) => $services[$id] ?? null);

        $context = $this->createMock(ExploreContextInterface::class);
        $context->method('getContainer')->willReturn($container);

        return $context;
    }

    /**
     * @param array<array-key, mixed> $results
     */
    private function createStack(array $results): ExplorerStackInterface
    {
        $stack = $this->createMock(ExplorerStackInterface::class);
        $stack->method('next')->willReturn($results);

        return $stack;
    }
}
