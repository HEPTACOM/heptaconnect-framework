<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Flow\DirectEmissionFlow;

use Heptacom\HeptaConnect\Core\Configuration\Contract\ConfigurationServiceInterface;
use Heptacom\HeptaConnect\Core\Emission\Contract\EmissionActorInterface;
use Heptacom\HeptaConnect\Core\Emission\Contract\EmitterStackBuilderFactoryInterface;
use Heptacom\HeptaConnect\Core\Emission\EmitContextFactory;
use Heptacom\HeptaConnect\Core\Emission\EmitterStackBuilder;
use Heptacom\HeptaConnect\Core\Flow\DirectEmissionFlow\DirectEmissionFlow;
use Heptacom\HeptaConnect\Core\Portal\PortalStackServiceContainerFactory;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Dataset\Base\DatasetEntityCollection;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Emission\EmitterCollection;
use Heptacom\HeptaConnect\Portal\Base\Flow\DirectEmission\Exception\UnidentifiedEntityException;
use Heptacom\HeptaConnect\Portal\Base\Profiling\ProfilerContract;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\FirstEntity;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\IdentityError\IdentityErrorCreateActionInterface;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * @covers \Heptacom\HeptaConnect\Core\Emission\EmitContext
 * @covers \Heptacom\HeptaConnect\Core\Emission\EmitContextFactory
 * @covers \Heptacom\HeptaConnect\Core\Emission\EmitterStackBuilder
 * @covers \Heptacom\HeptaConnect\Core\Exploration\DirectEmitter
 * @covers \Heptacom\HeptaConnect\Core\Flow\DirectEmissionFlow\DirectEmissionFlow
 * @covers \Heptacom\HeptaConnect\Core\Portal\AbstractPortalNodeContext
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\DatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\EmitterCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\EmitterStack
 * @covers \Heptacom\HeptaConnect\Portal\Base\Flow\DirectEmission\DirectEmissionResult
 * @covers \Heptacom\HeptaConnect\Portal\Base\Flow\DirectEmission\Exception\UnidentifiedEntityException
 */
final class DirectEmissionFlowTest extends TestCase
{
    public function testEntitiesAreEmittedDirectlyPerTypeAndFailuresAreCollected(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $entityA = $this->createEntity(new FooBarEntity(), 'a');
        $unidentified = new FooBarEntity();
        $entityB = $this->createEntity(new FooBarEntity(), 'b');
        $entityC = $this->createEntity(new FirstEntity(), 'c');
        $exception = new \RuntimeException('Emission failed');

        $emitterStackBuilderFactory = $this->createMock(EmitterStackBuilderFactoryInterface::class);
        $emitterStackBuilderFactory->expects(static::exactly(2))
            ->method('createEmitterStackBuilder')
            ->willReturnCallback(static function (PortalNodeKeyInterface $key, string $type) use ($portalNodeKey): EmitterStackBuilder {
                static::assertSame($portalNodeKey, $key);

                return new EmitterStackBuilder(new EmitterCollection(), $type, new NullLogger());
            });

        $emissions = [];
        $emissionActor = $this->createMock(EmissionActorInterface::class);
        $emissionActor->method('performEmission')->willReturnCallback(
            static function (iterable $externalIds, EmitterStackInterface $stack, EmitContextInterface $context) use (&$emissions, $exception): void {
                $externalIds = \array_values(\iterable_to_array($externalIds));
                $emissions[] = [
                    $stack->supports(),
                    $externalIds,
                    $context->isDirectEmission(),
                    \iterable_to_array($stack->next($externalIds, $context), false),
                ];

                if ($stack->supports() === FirstEntity::class) {
                    throw $exception;
                }
            }
        );

        $profiling = [];
        $profiler = $this->createMock(ProfilerContract::class);
        $profiler->method('start')->willReturnCallback(static function (string $name, ?string $kind) use (&$profiling): void {
            $profiling[] = ['start', $name, $kind];
        });
        $profiler->method('stop')->willReturnCallback(static function (?\Throwable $throwable = null) use (&$profiling): void {
            $profiling[] = ['stop', $throwable];
        });

        $errors = [];
        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('error')->willReturnCallback(static function ($message) use (&$errors): void {
            $errors[] = $message;
        });

        $flow = new DirectEmissionFlow($emitterStackBuilderFactory, $this->createEmitContextFactory($portalNodeKey), $emissionActor);
        $flow->setLogger($logger);
        $flow->setProfiler($profiler);
        $result = $flow->run($portalNodeKey, new DatasetEntityCollection([$entityA, $unidentified, $entityB, $entityC]));

        static::assertSame([
            [FooBarEntity::class, ['a', 'b'], true, [$entityA, $entityB]],
            [FirstEntity::class, ['c'], true, [$entityC]],
        ], $emissions);
        static::assertSame([
            ['start', 'EmissionActor::performEmission', 'DirectEmissionFlow'],
            ['stop', null],
            ['start', 'EmissionActor::performEmission', 'DirectEmissionFlow'],
            ['stop', $exception],
        ], $profiling);

        $resultErrors = $result->getErrors();

        static::assertCount(2, $resultErrors);
        static::assertInstanceOf(UnidentifiedEntityException::class, $resultErrors[0]);
        static::assertSame($unidentified, $resultErrors[0]->getEntity());
        static::assertSame($exception, $resultErrors[1]);
        static::assertSame([$resultErrors[0]->getMessage(), 'Emission failed'], $errors);
    }

    private function createEmitContextFactory(PortalNodeKeyInterface $portalNodeKey): EmitContextFactory
    {
        $containerFactory = $this->createMock(PortalStackServiceContainerFactory::class);
        $containerFactory->method('create')->with($portalNodeKey)->willReturn($this->createMock(ContainerInterface::class));

        return new EmitContextFactory(
            $this->createMock(ConfigurationServiceInterface::class),
            $containerFactory,
            $this->createMock(IdentityErrorCreateActionInterface::class)
        );
    }

    private function createEntity(DatasetEntityContract $entity, string $primaryKey): DatasetEntityContract
    {
        $entity->setPrimaryKey($primaryKey);

        return $entity;
    }
}
