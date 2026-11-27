<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Builder\Component;

use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Portal\Base\Builder\Component\Emitter;
use Heptacom\HeptaConnect\Portal\Base\Builder\Exception\InvalidResultException;
use Heptacom\HeptaConnect\Portal\Base\Builder\Token\EmitterToken;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterStackInterface;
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
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\Emitter
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Exception\InvalidResultException
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\ResolveArgumentsTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\EmitterToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterContract
 */
final class EmitterTest extends TestCase
{
    public function testClosuresAreOnlyKeptWhenTheTokenHasThem(): void
    {
        $token = new EmitterToken(FirstEntity::class);
        $emitter = new Emitter($token);

        static::assertSame(FirstEntity::class, $emitter->supports());
        static::assertNull($emitter->getRunMethod());
        static::assertNull($emitter->getBatchMethod());
        static::assertNull($emitter->getExtendMethod());

        $run = static fn (): ?DatasetEntityContract => null;
        $batch = static fn (): array => [];
        $extend = static fn (FirstEntity $entity): FirstEntity => $entity;
        $token->setRun($run);
        $token->setBatch($batch);
        $token->setExtend($extend);
        $emitter = new Emitter($token);

        static::assertSame($run, $emitter->getRunMethod());
        static::assertSame($batch, $emitter->getBatchMethod());
        static::assertSame($extend, $emitter->getExtendMethod());
    }

    public function testBatchGetsExternalIdsAndServicesAndYieldsItsEntities(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $context = $this->createContext([
            LoggerInterface::class => $logger,
            'iterable $fallbackIds' => ['fallback'],
        ], false);
        $first = $this->createEntity('1');
        $second = $this->createEntity('2');
        $arguments = [];

        $token = new EmitterToken(FirstEntity::class);
        $token->setBatch(static function (
            iterable $externalIds,
            iterable $fallbackIds,
            LoggerInterface $logger,
            EmitContextInterface $context
        ) use (&$arguments, $first, $second): iterable {
            $arguments = [\iterable_to_array($externalIds), $fallbackIds, $logger, $context];

            return ['first' => $first, 'second' => $second];
        });

        $context->expects(static::never())->method('markAsFailed');

        $emitted = \iterable_to_array((new Emitter($token))->emit(['1', '2'], $context, $this->createStack([])));

        static::assertSame([$first, $second], $emitted);
        static::assertSame([['1', '2'], ['fallback'], $logger, $context], $arguments);
    }

    public function testBatchHasToReturnAnIterable(): void
    {
        $token = new EmitterToken(FirstEntity::class);
        $token->setBatch(static fn () => 'not iterable');
        $emitter = new Emitter($token);

        try {
            \iterable_to_array($emitter->emit(['1'], $this->createContext([], false), $this->createStack([])));
            static::fail('The emitter has to fail on a batch result that is not iterable');
        } catch (InvalidResultException $exception) {
            static::assertSame(1637017869, $exception->getCode());
            static::assertSame('Emitter', $exception->getFlowComponent());
            static::assertSame('batch', $exception->getMethod());
            static::assertSame('iterable of ' . FirstEntity::class, $exception->getExpected());
            static::assertSame(
                'Short-noted Emitter failed in batch to return iterable of ' . FirstEntity::class,
                $exception->getMessage()
            );
        }
    }

    /**
     * @dataProvider provideInvalidBatchItems
     */
    public function testBatchHasToYieldEntitiesOfTheSupportedType($invalidItem): void
    {
        $first = $this->createEntity('1');
        $token = new EmitterToken(FirstEntity::class);
        $token->setBatch(static fn (): array => [$first, $invalidItem]);
        $emitter = new Emitter($token);
        $emitted = [];

        try {
            foreach ($emitter->emit(['1', '2'], $this->createContext([], false), $this->createStack([])) as $entity) {
                $emitted[] = $entity;
            }

            static::fail('The emitter has to fail on an unsupported batch item');
        } catch (InvalidResultException $exception) {
            static::assertSame(1637017868, $exception->getCode());
            static::assertSame('batch', $exception->getMethod());
            static::assertSame(
                'Short-noted Emitter failed in batch to return ' . FirstEntity::class,
                $exception->getMessage()
            );
        }

        static::assertSame([$first], $emitted);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public function provideInvalidBatchItems(): iterable
    {
        yield 'entity of another type' => [new SecondEntity()];
        yield 'string' => ['2'];
        yield 'null' => [null];
    }

    public function testRunGetsTheExternalIdAndServicesForEveryId(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $context = $this->createContext([LoggerInterface::class => $logger], false);
        $calls = [];

        $token = new EmitterToken(FirstEntity::class);
        $token->setRun(static function (
            string $externalId,
            LoggerInterface $logger,
            EmitContextInterface $context
        ) use (&$calls): FirstEntity {
            $calls[] = [$externalId, $logger, $context];
            $entity = new FirstEntity();
            $entity->setPrimaryKey($externalId);

            return $entity;
        });

        $context->expects(static::never())->method('markAsFailed');

        $emitted = \iterable_to_array((new Emitter($token))->emit(['a', 'b'], $context, $this->createStack([])));

        static::assertSame(['a', 'b'], \array_map(static fn (FirstEntity $entity): ?string => $entity->getPrimaryKey(), $emitted));
        static::assertSame([['a', $logger, $context], ['b', $logger, $context]], $calls);
    }

    public function testRunMayReturnNullForAnEntityThatIsNotFound(): void
    {
        $context = $this->createContext([], false);
        $token = new EmitterToken(FirstEntity::class);
        $token->setRun(static fn (string $externalId): ?FirstEntity => null);

        $context->expects(static::never())->method('markAsFailed');

        static::assertSame([], \iterable_to_array((new Emitter($token))->emit(['a'], $context, $this->createStack([]))));
    }

    public function testRunResultsThatAreNoEntitiesMarkTheIdAsFailed(): void
    {
        $context = $this->createContext([], false);
        $token = new EmitterToken(FirstEntity::class);
        $token->setRun(static fn (string $externalId): string => $externalId);
        $failures = [];

        $context->method('markAsFailed')->willReturnCallback(
            static function (string $externalId, string $type, \Throwable $throwable) use (&$failures): void {
                $failures[] = [$externalId, $type, $throwable];
            }
        );

        static::assertSame([], \iterable_to_array((new Emitter($token))->emit(['a'], $context, $this->createStack([]))));
        static::assertCount(1, $failures);
        static::assertSame('a', $failures[0][0]);
        static::assertSame(FirstEntity::class, $failures[0][1]);
        static::assertInstanceOf(InvalidResultException::class, $failures[0][2]);
        static::assertSame(1637017870, $failures[0][2]->getCode());
        static::assertSame(
            'Short-noted Emitter failed in run to return ?' . DatasetEntityContract::class,
            $failures[0][2]->getMessage()
        );
    }

    public function testExtendGetsTheEntityAndServicesAndReplacesTheEntity(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $context = $this->createContext([LoggerInterface::class => $logger], true);
        $original = $this->createEntity('1');
        $extended = $this->createEntity('1');
        $arguments = [];

        $token = new EmitterToken(FirstEntity::class);
        $token->setExtend(static function (
            FirstEntity $entity,
            LoggerInterface $logger
        ) use (&$arguments, $extended): FirstEntity {
            $arguments = [$entity, $logger];

            return $extended;
        });

        $context->expects(static::never())->method('markAsFailed');

        $emitted = \iterable_to_array((new Emitter($token))->emit(['1'], $context, $this->createStack([$original])));

        static::assertSame([$extended], $emitted);
        static::assertSame([$original, $logger], $arguments);
    }

    public function testExtendResultsThatAreNoEntitiesMarkTheEntityAsFailed(): void
    {
        $context = $this->createContext([], true);
        $token = new EmitterToken(FirstEntity::class);
        $token->setExtend(static fn (FirstEntity $entity): string => 'not an entity');
        $failures = [];

        $context->method('markAsFailed')->willReturnCallback(
            static function (string $externalId, string $type, \Throwable $throwable) use (&$failures): void {
                $failures[] = [$externalId, $type, $throwable];
            }
        );

        $emitted = \iterable_to_array((new Emitter($token))->emit(['1'], $context, $this->createStack([$this->createEntity('1')])));

        static::assertSame([], $emitted);
        static::assertCount(1, $failures);
        static::assertSame('1', $failures[0][0]);
        static::assertSame(FirstEntity::class, $failures[0][1]);
        static::assertInstanceOf(InvalidResultException::class, $failures[0][2]);
        static::assertSame(1637017871, $failures[0][2]->getCode());
        static::assertSame(
            'Short-noted Emitter failed in extend to return ' . DatasetEntityContract::class,
            $failures[0][2]->getMessage()
        );
    }

    public function testEmitterWithoutClosuresPassesEntitiesOfTheStackOn(): void
    {
        $context = $this->createContext([], false);
        $entity = $this->createEntity('1');

        $context->expects(static::never())->method('markAsFailed');

        $emitted = \iterable_to_array((new Emitter(new EmitterToken(FirstEntity::class)))->emit(
            ['1'],
            $context,
            $this->createStack([$entity])
        ));

        static::assertSame([$entity], $emitted);
    }

    /**
     * @param array<string, mixed> $services
     *
     * @return EmitContextInterface&\PHPUnit\Framework\MockObject\MockObject
     */
    private function createContext(array $services, bool $directEmission): EmitContextInterface
    {
        $config = $this->createMock(ConfigurationContract::class);
        $config->method('keys')->willReturn([]);
        $services[ConfigurationContract::class] = $config;

        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->willReturnCallback(static fn (string $id): bool => \array_key_exists($id, $services));
        $container->method('get')->willReturnCallback(static fn (string $id) => $services[$id] ?? null);

        $context = $this->createMock(EmitContextInterface::class);
        $context->method('getContainer')->willReturn($container);
        $context->method('isDirectEmission')->willReturn($directEmission);

        return $context;
    }

    /**
     * @param DatasetEntityContract[] $entities
     */
    private function createStack(array $entities): EmitterStackInterface
    {
        $stack = $this->createMock(EmitterStackInterface::class);
        $stack->method('supports')->willReturn(FirstEntity::class);
        $stack->method('next')->willReturn($entities);

        return $stack;
    }

    private function createEntity(string $primaryKey): FirstEntity
    {
        $entity = new FirstEntity();
        $entity->setPrimaryKey($primaryKey);

        return $entity;
    }
}
