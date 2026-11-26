<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Exploration;

use Heptacom\HeptaConnect\Core\Component\LogMessage;
use Heptacom\HeptaConnect\Core\Emission\Contract\EmissionActorInterface;
use Heptacom\HeptaConnect\Core\Emission\Contract\EmitContextFactoryInterface;
use Heptacom\HeptaConnect\Core\Emission\Contract\EmitterStackBuilderFactoryInterface;
use Heptacom\HeptaConnect\Core\Emission\EmitterStackBuilder;
use Heptacom\HeptaConnect\Core\Exploration\ExplorationActor;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Emission\EmitterCollection;
use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExploreContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExplorerStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappedDatasetEntityCollection;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappedDatasetEntityStruct;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentCollection;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct;
use Heptacom\HeptaConnect\Portal\Base\Publication\Contract\PublisherInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\MappingNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Map\IdentityMapPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Map\IdentityMapResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Mapping;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Identity\IdentityMapActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * @covers \Heptacom\HeptaConnect\Core\Component\LogMessage
 * @covers \Heptacom\HeptaConnect\Core\Emission\EmitterStackBuilder
 * @covers \Heptacom\HeptaConnect\Core\Exploration\DirectEmitter
 * @covers \Heptacom\HeptaConnect\Core\Exploration\ExplorationActor
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\DatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\DependencyTrait
 * @covers \Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\EmitterCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\EmitterStack
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappedDatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappedDatasetEntityStruct
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Map\IdentityMapPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Map\IdentityMapResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Mapping
 */
class ExplorationActorTest extends TestCase
{
    private array $logs = [];

    private array $maps = [];

    private array $emissions = [];

    private array $publications = [];

    /**
     * @var string[]
     */
    private array $primaryKeysWithoutExternalId = [];

    public function testDirectEmission(): void
    {
        $logger = new NullLogger();
        $emissionActor = $this->createMock(EmissionActorInterface::class);
        $emitContextFactory = $this->createMock(EmitContextFactoryInterface::class);
        $publisher = $this->createMock(PublisherInterface::class);
        $emitterStackBuilderFactory = $this->createMock(EmitterStackBuilderFactoryInterface::class);
        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $identityMapAction = $this->createMock(IdentityMapActionInterface::class);
        $stack = $this->createMock(ExplorerStackInterface::class);
        $context = $this->createMock(ExploreContextInterface::class);
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $mappingNodeKey = $this->createMock(MappingNodeKeyInterface::class);
        $emitterStackBuilder = new EmitterStackBuilder(new EmitterCollection(), FooBarEntity::class, $logger);
        $entity1 = new FooBarEntity();
        $entity2 = new FooBarEntity();
        $entity3 = new FooBarEntity();
        $actor = new ExplorationActor(
            $logger,
            $emissionActor,
            $emitContextFactory,
            $publisher,
            $emitterStackBuilderFactory,
            $storageKeyGenerator,
            $identityMapAction
        );

        $entity1->setPrimaryKey('385deb43270148f5b69ebce7f927b3fd');
        $entity2->setPrimaryKey('7ef582d040dd49ea8902a0d66901ba0e');
        $entity3->setPrimaryKey('efd00370fdb9407aaff0cd36de8ea881');
        $capturedIds = [];
        $capturedPortalNodeKey = null;

        $context->method('getPortalNodeKey')->willReturn($portalNodeKey);
        $emitterStackBuilderFactory->method('createEmitterStackBuilder')->willReturn($emitterStackBuilder);
        $stack->expects(static::once())->method('next')->willReturn([$entity1, $entity2, $entity3]);
        $identityMapAction->expects(static::exactly(1))->method('map')->willReturnCallback(static function (IdentityMapPayload $payload) use ($mappingNodeKey, &$capturedIds, &$capturedPortalNodeKey) {
            $capturedPortalNodeKey = $payload->getPortalNodeKey();
            $result = new MappedDatasetEntityCollection();

            /** @var DatasetEntityContract $entity */
            foreach ($payload->getEntityCollection() as $entity) {
                $capturedIds[] = $entity->getPrimaryKey();
                $result->push([new MappedDatasetEntityStruct(
                    new Mapping(
                        $entity->getPrimaryKey(),
                        $payload->getPortalNodeKey(),
                        $mappingNodeKey,
                        \get_class($entity)
                    ),
                    $entity
                )]);
            }

            return new IdentityMapResult($result);
        });

        $actor->performExploration(FooBarEntity::class, $stack, $context);

        static::assertSame($capturedPortalNodeKey, $portalNodeKey);
        static::assertSame([
            $entity1->getPrimaryKey(),
            $entity2->getPrimaryKey(),
            $entity3->getPrimaryKey(),
        ], $capturedIds);
    }

    public function testExploration(): void
    {
        $logger = new NullLogger();
        $emissionActor = $this->createMock(EmissionActorInterface::class);
        $emitContextFactory = $this->createMock(EmitContextFactoryInterface::class);
        $publisher = $this->createMock(PublisherInterface::class);
        $emitterStackBuilderFactory = $this->createMock(EmitterStackBuilderFactoryInterface::class);
        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $identityMapAction = $this->createMock(IdentityMapActionInterface::class);
        $stack = $this->createMock(ExplorerStackInterface::class);
        $context = $this->createMock(ExploreContextInterface::class);
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $mappingNodeKey = $this->createMock(MappingNodeKeyInterface::class);
        $emitterStackBuilder = new EmitterStackBuilder(new EmitterCollection(), FooBarEntity::class, $logger);
        $actor = new ExplorationActor(
            $logger,
            $emissionActor,
            $emitContextFactory,
            $publisher,
            $emitterStackBuilderFactory,
            $storageKeyGenerator,
            $identityMapAction
        );

        $entityId1 = '385deb43270148f5b69ebce7f927b3fd';
        $entityId2 = '7ef582d040dd49ea8902a0d66901ba0e';
        $entityId3 = 'efd00370fdb9407aaff0cd36de8ea881';
        $capturedIds = [];
        $capturedPortalNodeKey = null;

        $context->method('getPortalNodeKey')->willReturn($portalNodeKey);
        $emitterStackBuilderFactory->method('createEmitterStackBuilder')->willReturn($emitterStackBuilder);
        $stack->expects(static::once())->method('next')->willReturn([$entityId1, $entityId2, $entityId3]);
        $identityMapAction->expects(static::exactly(1))->method('map')->willReturnCallback(static function (IdentityMapPayload $payload) use ($mappingNodeKey, &$capturedIds, &$capturedPortalNodeKey) {
            $capturedPortalNodeKey = $payload->getPortalNodeKey();
            $result = new MappedDatasetEntityCollection();

            /** @var DatasetEntityContract $entity */
            foreach ($payload->getEntityCollection() as $entity) {
                $capturedIds[] = $entity->getPrimaryKey();
                $result->push([new MappedDatasetEntityStruct(
                    new Mapping(
                        $entity->getPrimaryKey(),
                        $payload->getPortalNodeKey(),
                        $mappingNodeKey,
                        \get_class($entity)
                    ),
                    $entity
                )]);
            }

            return new IdentityMapResult($result);
        });

        $actor->performExploration(FooBarEntity::class, $stack, $context);

        static::assertSame($capturedPortalNodeKey, $portalNodeKey);
        static::assertSame([
            $entityId1,
            $entityId2,
            $entityId3,
        ], $capturedIds);
    }

    public function testExploredEntitiesAreEmittedDirectlyInChunks(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $entities = [];

        for ($index = 0; $index < 10; ++$index) {
            $entities[] = $this->createEntity('e' . $index);
        }

        $entities[] = $this->createEntity('e0');

        $this->createActor($portalNodeKey)->performExploration(
            FooBarEntity::class,
            $this->createStack($entities),
            $this->createContext($portalNodeKey)
        );

        $firstChunk = \array_map(static fn (int $index): string => 'e' . $index, \range(0, 9));

        static::assertSame([[$portalNodeKey, $firstChunk], [$portalNodeKey, ['e0']]], $this->maps);
        static::assertCount(2, $this->emissions);
        static::assertSame($firstChunk, $this->emissions[0][0]);
        static::assertSame(\array_slice($entities, 0, 10), $this->emissions[0][1]);
        static::assertSame(['e0'], $this->emissions[1][0]);
        static::assertSame([$entities[10]], $this->emissions[1][1]);
        static::assertNotSame($this->emissions[0][2], $this->emissions[1][2]);
        static::assertSame([], $this->publications);

        $expectedLogs = [];

        foreach ($firstChunk as $primaryKey) {
            $expectedLogs[] = ['debug', 'ExplorationActor: Entity was explored and direct emission is prepared. PortalNode: portal-node; Type: ' . FooBarEntity::class . '; PrimaryKey: ' . $primaryKey];
        }

        $expectedLogs[] = ['debug', 'ExplorationActor: Flush a batch of direct emissions. PortalNode: portal-node; Type: ' . FooBarEntity::class . ', PrimaryKeys: ' . \implode(',', $firstChunk)];
        $expectedLogs[] = ['debug', 'ExplorationActor: Entity was explored and direct emission is prepared. PortalNode: portal-node; Type: ' . FooBarEntity::class . '; PrimaryKey: e0'];
        $expectedLogs[] = ['debug', 'ExplorationActor: Flush a batch of direct emissions. PortalNode: portal-node; Type: ' . FooBarEntity::class . ', PrimaryKeys: e0'];

        static::assertSame($expectedLogs, $this->logs);
    }

    public function testExploredPrimaryKeysArePublishedInChunks(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $primaryKeys = \array_merge([42], \array_map(static fn (int $index): string => 'p' . $index, \range(1, 50)));
        $expectedPrimaryKeys = \array_merge(['42'], \array_map(static fn (int $index): string => 'p' . $index, \range(1, 50)));

        $this->createActor($portalNodeKey)->performExploration(
            FooBarEntity::class,
            $this->createStack($primaryKeys),
            $this->createContext($portalNodeKey)
        );

        $firstChunk = \array_slice($expectedPrimaryKeys, 0, 50);
        $secondChunk = \array_slice($expectedPrimaryKeys, 50);

        static::assertSame([[$portalNodeKey, $firstChunk], [$portalNodeKey, $secondChunk]], $this->maps);
        static::assertSame([], $this->emissions);
        static::assertSame([
            \array_map(static fn (string $primaryKey): array => [$portalNodeKey, FooBarEntity::class, $primaryKey], $firstChunk),
            \array_map(static fn (string $primaryKey): array => [$portalNodeKey, FooBarEntity::class, $primaryKey], $secondChunk),
        ], $this->publications);
        static::assertSame(
            ['debug', 'ExplorationActor: Entity was explored and publication is prepared. PortalNode: portal-node; Type: ' . FooBarEntity::class . '; PrimaryKey: 42'],
            $this->logs[0]
        );
        static::assertSame(
            ['debug', 'ExplorationActor: Flush a batch of publications. PortalNode: portal-node; Type: ' . FooBarEntity::class . ', PrimaryKeys: ' . \implode(',', $firstChunk)],
            $this->logs[50]
        );
        static::assertSame(
            ['debug', 'ExplorationActor: Flush a batch of publications. PortalNode: portal-node; Type: ' . FooBarEntity::class . ', PrimaryKeys: p50'],
            $this->logs[52]
        );
        static::assertCount(53, $this->logs);
    }

    public function testInvalidExplorationResultsAreLoggedAndSkipped(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);

        $this->createActor($portalNodeKey)->performExploration(
            FooBarEntity::class,
            $this->createStack([new FooBarEntity(), null, 1.5, 'valid']),
            $this->createContext($portalNodeKey)
        );

        static::assertSame([[$portalNodeKey, ['valid']]], $this->maps);
        static::assertSame([[[$portalNodeKey, FooBarEntity::class, 'valid']]], $this->publications);
        static::assertSame([
            ['warning', 'ExplorationActor: Entity with empty primary key was explored. Type: ' . FooBarEntity::class . '; PortalNode: portal-node'],
            ['warning', 'ExplorationActor: Empty or invalid primary key was explored. Type: ' . FooBarEntity::class . '; PortalNode: portal-node'],
            ['warning', 'ExplorationActor: Empty or invalid primary key was explored. Type: ' . FooBarEntity::class . '; PortalNode: portal-node'],
        ], \array_slice($this->logs, 0, 3));
    }

    public function testFailingExplorerIsLoggedAndTheExploredDataIsStillFlushed(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $entity = $this->createEntity('a');
        $exception = new \RuntimeException('Explorer failed');
        $stack = $this->createMock(ExplorerStackInterface::class);
        $stack->method('next')->willReturnCallback(static function () use ($entity, $exception): iterable {
            yield $entity;
            yield 'b';

            throw $exception;
        });

        $this->createActor($portalNodeKey)->performExploration(FooBarEntity::class, $stack, $this->createContext($portalNodeKey));

        static::assertSame([[$portalNodeKey, ['a']], [$portalNodeKey, ['b']]], $this->maps);
        static::assertCount(1, $this->emissions);
        static::assertSame([$entity], $this->emissions[0][1]);
        static::assertSame([[[$portalNodeKey, FooBarEntity::class, 'b']]], $this->publications);
        static::assertContains(['critical', LogMessage::EXPLORE_NO_THROW(), [
            'type' => FooBarEntity::class,
            'stack' => $stack,
            'exception' => $exception,
        ]], $this->logs);
    }

    public function testDirectEmissionSkipsIdentitiesWithoutExternalId(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $entities = [$this->createEntity('a'), $this->createEntity('b'), $this->createEntity('c')];
        $this->primaryKeysWithoutExternalId = ['b'];

        $this->createActor($portalNodeKey)->performExploration(
            FooBarEntity::class,
            $this->createStack($entities),
            $this->createContext($portalNodeKey)
        );

        static::assertSame([[$portalNodeKey, ['a', 'b', 'c']]], $this->maps);
        static::assertCount(1, $this->emissions);
        static::assertSame(['a', 'c'], $this->emissions[0][0]);
        static::assertSame([$entities[0], $entities[2]], $this->emissions[0][1]);
        static::assertSame([], $this->publications);
        static::assertContains([
            'warning',
            'ExplorationActor: Skip the direct emission of an explored entity, whose identity has no external ID. PortalNode: portal-node; Type: ' . FooBarEntity::class,
            ['code' => 1795721845],
        ], $this->logs);
    }

    public function testPublicationSkipsIdentitiesWithoutExternalId(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $this->primaryKeysWithoutExternalId = ['b'];

        $this->createActor($portalNodeKey)->performExploration(
            FooBarEntity::class,
            $this->createStack(['a', 'b', 'c']),
            $this->createContext($portalNodeKey)
        );

        static::assertSame([[$portalNodeKey, ['a', 'b', 'c']]], $this->maps);
        static::assertSame([], $this->emissions);
        static::assertSame([[
            [$portalNodeKey, FooBarEntity::class, 'a'],
            [$portalNodeKey, FooBarEntity::class, 'c'],
        ]], $this->publications);
        static::assertContains([
            'warning',
            'ExplorationActor: Skip the publication of an explored entity, whose identity has no external ID. PortalNode: portal-node; Type: ' . FooBarEntity::class,
            ['code' => 1795721846],
        ], $this->logs);
    }

    private function createActor(PortalNodeKeyInterface $portalNodeKey): ExplorationActor
    {
        $logger = $this->createMock(LoggerInterface::class);

        foreach (['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'] as $level) {
            $logger->method($level)->willReturnCallback(function ($message, array $context = []) use ($level): void {
                $this->logs[] = $context === [] ? [$level, $message] : [$level, $message, $context];
            });
        }

        $emitterStackBuilderFactory = $this->createMock(EmitterStackBuilderFactoryInterface::class);
        $emitterStackBuilderFactory->expects(static::once())
            ->method('createEmitterStackBuilder')
            ->with($portalNodeKey, FooBarEntity::class)
            ->willReturn(new EmitterStackBuilder(new EmitterCollection(), FooBarEntity::class, new NullLogger()));

        $container = $this->createMock(ContainerInterface::class);
        $emitContext = $this->createMock(EmitContextInterface::class);
        $emitContext->method('isDirectEmission')->willReturn(true);
        $emitContext->method('getContainer')->willReturn($container);
        $emitContextFactory = $this->createMock(EmitContextFactoryInterface::class);
        $emitContextFactory->expects(static::once())
            ->method('createContext')
            ->with($portalNodeKey, true)
            ->willReturn($emitContext);

        $emissionActor = $this->createMock(EmissionActorInterface::class);
        $emissionActor->method('performEmission')->willReturnCallback(
            function (iterable $externalIds, EmitterStackInterface $stack, EmitContextInterface $context) use ($emitContext): void {
                static::assertSame($emitContext, $context);
                $externalIds = \array_values(\iterable_to_array($externalIds));
                $this->emissions[] = [$externalIds, \iterable_to_array($stack->next($externalIds, $context), false), $stack];
            }
        );

        $publisher = $this->createMock(PublisherInterface::class);
        $publisher->method('publishBatch')->willReturnCallback(function (MappingComponentCollection $mappings): void {
            $this->publications[] = \array_map(static fn (MappingComponentStruct $mapping): array => [
                $mapping->getPortalNodeKey(),
                $mapping->getEntityType(),
                $mapping->getExternalId(),
            ], $mappings->asArray());
        });

        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $storageKeyGenerator->method('serialize')->with($portalNodeKey)->willReturn('portal-node');

        $mappingNodeKey = $this->createMock(MappingNodeKeyInterface::class);
        $identityMapAction = $this->createMock(IdentityMapActionInterface::class);
        $identityMapAction->method('map')->willReturnCallback(function (IdentityMapPayload $payload) use ($mappingNodeKey): IdentityMapResult {
            $result = new MappedDatasetEntityCollection();
            $primaryKeys = [];

            /** @var DatasetEntityContract $entity */
            foreach ($payload->getEntityCollection() as $entity) {
                static::assertInstanceOf(FooBarEntity::class, $entity);
                $primaryKeys[] = $entity->getPrimaryKey();
                $result->push([new MappedDatasetEntityStruct(
                    new Mapping(
                        \in_array($entity->getPrimaryKey(), $this->primaryKeysWithoutExternalId, true) ? null : $entity->getPrimaryKey(),
                        $payload->getPortalNodeKey(),
                        $mappingNodeKey,
                        \get_class($entity)
                    ),
                    $entity
                )]);
            }

            $this->maps[] = [$payload->getPortalNodeKey(), $primaryKeys];

            return new IdentityMapResult($result);
        });

        return new ExplorationActor(
            $logger,
            $emissionActor,
            $emitContextFactory,
            $publisher,
            $emitterStackBuilderFactory,
            $storageKeyGenerator,
            $identityMapAction
        );
    }

    private function createStack(array $explored): ExplorerStackInterface
    {
        $stack = $this->createMock(ExplorerStackInterface::class);
        $stack->expects(static::once())->method('next')->willReturn($explored);

        return $stack;
    }

    private function createContext(PortalNodeKeyInterface $portalNodeKey): ExploreContextInterface
    {
        $context = $this->createMock(ExploreContextInterface::class);
        $context->method('getPortalNodeKey')->willReturn($portalNodeKey);

        return $context;
    }

    private function createEntity(string $primaryKey): FooBarEntity
    {
        $entity = new FooBarEntity();
        $entity->setPrimaryKey($primaryKey);

        return $entity;
    }
}
