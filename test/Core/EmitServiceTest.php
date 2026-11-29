<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test;

use Heptacom\HeptaConnect\Core\Component\LogMessage;
use Heptacom\HeptaConnect\Core\Emission\Contract\EmissionActorInterface;
use Heptacom\HeptaConnect\Core\Emission\Contract\EmitContextFactoryInterface;
use Heptacom\HeptaConnect\Core\Emission\Contract\EmitterStackBuilderFactoryInterface;
use Heptacom\HeptaConnect\Core\Emission\Contract\EmitterStackBuilderInterface;
use Heptacom\HeptaConnect\Core\Emission\EmitService;
use Heptacom\HeptaConnect\Core\Emission\Exception\NoEmitterForPortalNodesException;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Emission\EmitterStack;
use Heptacom\HeptaConnect\Portal\Base\Mapping\Contract\MappingComponentStructContract;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct;
use Heptacom\HeptaConnect\Portal\Base\Mapping\TypedMappingComponentCollection;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\StorageKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Emission\EmitService
 * @covers \Heptacom\HeptaConnect\Core\Emission\Exception\NoEmitterForPortalNodesException
 * @covers \Heptacom\HeptaConnect\Core\Component\LogMessage
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\EmitterStack
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\TypedMappingComponentCollection
 */
final class EmitServiceTest extends TestCase
{
    /**
     * @dataProvider provideEmitCount
     */
    public function testEmitCount(int $count): void
    {
        $mapping = $this->createMock(MappingComponentStructContract::class);
        $mapping->expects(static::exactly($count))
            ->method('getEntityType')
            ->willReturn(FooBarEntity::class);

        $stack = new EmitterStack([], FooBarEntity::class);
        $stackBuilder = $this->createMock(EmitterStackBuilderInterface::class);
        $stackBuilder->method('build')->willReturn($stack);
        $stackBuilder->method('pushSource')->willReturnSelf();
        $stackBuilder->method('pushDecorators')->willReturnSelf();
        $stackBuilder->method('isEmpty')->willReturn(true);
        $stackBuilderFactory = $this->createMock(EmitterStackBuilderFactoryInterface::class);
        $stackBuilderFactory->method('createEmitterStackBuilder')->willReturn($stackBuilder);

        $emitService = new EmitService(
            $this->createMock(EmitContextFactoryInterface::class),
            $this->createMock(LoggerInterface::class),
            $this->createMock(StorageKeyGeneratorContract::class),
            $stackBuilderFactory,
            $this->createMock(EmissionActorInterface::class),
        );

        if ($count > 0) {
            $this->expectException(NoEmitterForPortalNodesException::class);
            $this->expectExceptionCode(1795775344);
        }

        $emitService->emit(new TypedMappingComponentCollection(FooBarEntity::class, \array_fill(0, $count, $mapping)));
    }

    /**
     * @dataProvider provideEmitCount
     */
    public function testMissingEmitter(int $count): void
    {
        $emitContext = $this->createMock(EmitContextInterface::class);

        $emitContextFactory = $this->createMock(EmitContextFactoryInterface::class);
        $emitContextFactory->method('createContext')->willReturn($emitContext);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($count > 0 ? static::atLeastOnce() : static::never())
            ->method('critical')
            ->with(LogMessage::EMIT_NO_EMITTER_FOR_TYPE());

        $mapping = $this->createMock(MappingComponentStructContract::class);
        $mapping->expects(static::atLeast($count))
            ->method('getEntityType')
            ->willReturn(FooBarEntity::class);

        $stack = new EmitterStack([], FooBarEntity::class);
        $stackBuilder = $this->createMock(EmitterStackBuilderInterface::class);
        $stackBuilder->method('build')->willReturn($stack);
        $stackBuilder->method('pushSource')->willReturnSelf();
        $stackBuilder->method('pushDecorators')->willReturnSelf();
        $stackBuilder->method('isEmpty')->willReturn(true);
        $stackBuilderFactory = $this->createMock(EmitterStackBuilderFactoryInterface::class);
        $stackBuilderFactory->method('createEmitterStackBuilder')->willReturn($stackBuilder);

        $emitService = new EmitService(
            $emitContextFactory,
            $logger,
            $this->createMock(StorageKeyGeneratorContract::class),
            $stackBuilderFactory,
            $this->createMock(EmissionActorInterface::class),
        );

        if ($count > 0) {
            $this->expectException(NoEmitterForPortalNodesException::class);
            $this->expectExceptionCode(1795775344);
        }

        $emitService->emit(new TypedMappingComponentCollection(FooBarEntity::class, \array_fill(0, $count, $mapping)));
    }

    public function testEmissionIsPerformedOncePerPortalNodeWithCachedStacksAndContexts(): void
    {
        $portalNodeA = $this->createPortalNodeKey();
        $portalNodeB = $this->createPortalNodeKey();
        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $storageKeyGenerator->method('serialize')->willReturnCallback(
            static fn (PortalNodeKeyInterface $key): string => $key === $portalNodeA ? 'a' : 'b'
        );

        $builtStacks = [];
        $stackBuilderFactory = $this->createMock(EmitterStackBuilderFactoryInterface::class);
        $stackBuilderFactory->expects(static::exactly(3))
            ->method('createEmitterStackBuilder')
            ->willReturnCallback(function (PortalNodeKeyInterface $portalNodeKey, string $entityType) use (&$builtStacks): EmitterStackBuilderInterface {
                $stack = new EmitterStack([], $entityType);
                $builtStacks[] = [$portalNodeKey, $entityType, $stack];
                $stackBuilder = $this->createMock(EmitterStackBuilderInterface::class);
                $stackBuilder->method('pushSource')->willReturnSelf();
                $stackBuilder->method('pushDecorators')->willReturnSelf();
                $stackBuilder->method('isEmpty')->willReturn(false);
                $stackBuilder->method('build')->willReturn($stack);

                return $stackBuilder;
            });

        $createdContexts = [];
        $emitContextFactory = $this->createMock(EmitContextFactoryInterface::class);
        $emitContextFactory->expects(static::exactly(2))
            ->method('createContext')
            ->willReturnCallback(function (PortalNodeKeyInterface $portalNodeKey) use (&$createdContexts): EmitContextInterface {
                $context = $this->createMock(EmitContextInterface::class);
                $createdContexts[] = [$portalNodeKey, $context];

                return $context;
            });

        $emissions = [];
        $emissionActor = $this->createMock(EmissionActorInterface::class);
        $emissionActor->expects(static::exactly(4))
            ->method('performEmission')
            ->willReturnCallback(static function (iterable $externalIds, EmitterStackInterface $stack, EmitContextInterface $context) use (&$emissions): void {
                $emissions[] = [\iterable_to_array($externalIds), $stack, $context];
            });

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::never())->method('critical');

        $emitService = new EmitService(
            $emitContextFactory,
            $logger,
            $storageKeyGenerator,
            $stackBuilderFactory,
            $emissionActor,
        );
        $emitService->emit(new TypedMappingComponentCollection(FooBarEntity::class, [
            new MappingComponentStruct($portalNodeA, FooBarEntity::class, 'a'),
            new MappingComponentStruct($portalNodeA, FooBarEntity::class, 'b'),
            new MappingComponentStruct($portalNodeB, FooBarEntity::class, 'c'),
            new MappingComponentStruct($portalNodeA, FooBarEntity::class, 'd'),
        ]));
        $emitService->emit(new TypedMappingComponentCollection(FooBarEntity::class, [
            new MappingComponentStruct($portalNodeA, FooBarEntity::class, 'e'),
        ]));
        $emitService->emit(new TypedMappingComponentCollection(DatasetEntityContract::class, [
            new MappingComponentStruct($portalNodeA, DatasetEntityContract::class, 'f'),
        ]));

        static::assertSame([$portalNodeA, FooBarEntity::class], \array_slice($builtStacks[0], 0, 2));
        static::assertSame([$portalNodeB, FooBarEntity::class], \array_slice($builtStacks[1], 0, 2));
        static::assertSame([$portalNodeA, DatasetEntityContract::class], \array_slice($builtStacks[2], 0, 2));
        static::assertSame($portalNodeA, $createdContexts[0][0]);
        static::assertSame($portalNodeB, $createdContexts[1][0]);

        $expectations = [
            [['a', 'b', 'd'], $builtStacks[0][2], $createdContexts[0][1]],
            [['c'], $builtStacks[1][2], $createdContexts[1][1]],
            [['e'], $builtStacks[0][2], $createdContexts[0][1]],
            [['f'], $builtStacks[2][2], $createdContexts[0][1]],
        ];

        foreach ($expectations as $index => [$externalIds, $stack, $context]) {
            static::assertSame($externalIds, \array_values($emissions[$index][0]));
            static::assertEquals($stack, $emissions[$index][1]);
            static::assertNotSame($stack, $emissions[$index][1]);
            static::assertNotSame($context, $emissions[$index][2]);
            static::assertInstanceOf(\get_class($context), $emissions[$index][2]);
        }
    }

    public function testPortalNodeWithoutEmitterIsLoggedAndReportedAfterTheOthersEmitted(): void
    {
        $portalNodeA = $this->createPortalNodeKey();
        $portalNodeB = $this->createPortalNodeKey();
        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $storageKeyGenerator->method('serialize')->willReturnCallback(
            static fn (PortalNodeKeyInterface $key): string => $key === $portalNodeA ? 'a' : 'b'
        );

        $stackBuilderFactory = $this->createMock(EmitterStackBuilderFactoryInterface::class);
        $stackBuilderFactory->method('createEmitterStackBuilder')
            ->willReturnCallback(function (PortalNodeKeyInterface $portalNodeKey, string $entityType) use ($portalNodeA): EmitterStackBuilderInterface {
                $stackBuilder = $this->createMock(EmitterStackBuilderInterface::class);
                $stackBuilder->method('pushSource')->willReturnSelf();
                $stackBuilder->method('pushDecorators')->willReturnSelf();
                $stackBuilder->method('isEmpty')->willReturn($portalNodeKey === $portalNodeA);
                $stackBuilder->method('build')->willReturn(new EmitterStack([], $entityType));

                return $stackBuilder;
            });

        $emitContextFactory = $this->createMock(EmitContextFactoryInterface::class);
        $emitContextFactory->method('createContext')->willReturn($this->createMock(EmitContextInterface::class));

        $emissionActor = $this->createMock(EmissionActorInterface::class);
        $emissionActor->expects(static::once())
            ->method('performEmission')
            ->with(static::callback(static fn (iterable $externalIds): bool => \array_values(\iterable_to_array($externalIds)) === ['b']));

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('critical')
            ->with(LogMessage::EMIT_NO_EMITTER_FOR_TYPE(), [
                'type' => FooBarEntity::class,
                'portalNodeKey' => $portalNodeA,
            ]);

        $emitService = new EmitService(
            $emitContextFactory,
            $logger,
            $storageKeyGenerator,
            $stackBuilderFactory,
            $emissionActor,
        );

        try {
            $emitService->emit(new TypedMappingComponentCollection(FooBarEntity::class, [
                new MappingComponentStruct($portalNodeA, FooBarEntity::class, 'a'),
                new MappingComponentStruct($portalNodeB, FooBarEntity::class, 'b'),
            ]));
            static::fail('The portal node without emitter is expected to be reported');
        } catch (NoEmitterForPortalNodesException $exception) {
            static::assertSame(FooBarEntity::class, $exception->getEntityType());
            static::assertSame([$portalNodeA], $exception->getPortalNodeKeys());
            static::assertSame('1 portal nodes have no emitter for the entity type ' . FooBarEntity::class, $exception->getMessage());
        }
    }

    /**
     * @return iterable<array-key, array<array-key, int>>
     */
    public function provideEmitCount(): iterable
    {
        yield [0];
        yield [1];
        yield [2];
        yield [3];
        yield [4];
        yield [5];
        yield [6];
        yield [7];
        yield [8];
        yield [9];
        yield [10];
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
