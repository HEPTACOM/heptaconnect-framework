<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Emission;

use Heptacom\HeptaConnect\Core\Component\LogMessage;
use Heptacom\HeptaConnect\Core\Emission\EmissionActor;
use Heptacom\HeptaConnect\Core\Job\Contract\JobDispatcherContract;
use Heptacom\HeptaConnect\Core\Job\JobCollection;
use Heptacom\HeptaConnect\Core\Job\Type\Reception;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Core\Test\Fixture\ThrowEmitter;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Emission\EmitterStack;
use Heptacom\HeptaConnect\Portal\Base\Mapping\Contract\MappingInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Listing\ReceptionRouteListCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Listing\ReceptionRouteListResult;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Route\ReceptionRouteListActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\RouteKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract;
use Heptacom\HeptaConnect\Storage\Base\TypedMappingCollection;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Component\LogMessage
 * @covers \Heptacom\HeptaConnect\Core\Emission\EmissionActor
 * @covers \Heptacom\HeptaConnect\Core\Job\Contract\JobContract
 * @covers \Heptacom\HeptaConnect\Core\Job\JobCollection
 * @covers \Heptacom\HeptaConnect\Core\Job\Type\AbstractJobType
 * @covers \Heptacom\HeptaConnect\Core\Job\Type\Reception
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\EmitterStack
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Route\Listing\ReceptionRouteListCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Route\Listing\ReceptionRouteListResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\MappingCollection
 * @covers \Heptacom\HeptaConnect\Storage\Base\TypedMappingCollection
 */
final class EmissionActorTest extends TestCase
{
    /**
     * @dataProvider provideEmitCount
     */
    public function testActingFails(int $count): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($count > 0 ? static::atLeastOnce() : static::never())
            ->method('critical')
            ->with(LogMessage::EMIT_NO_THROW());

        $mapping = $this->createMock(MappingInterface::class);
        $mapping->expects(static::atLeast($count))
            ->method('getEntityType')
            ->willReturn(FooBarEntity::class);

        $receptionRouteListAction = $this->createMock(ReceptionRouteListActionInterface::class);
        $receptionRouteListAction->expects($count > 0 ? static::once() : static::never())
            ->method('list')
            ->willReturn([new ReceptionRouteListResult($this->createMock(RouteKeyInterface::class))]);

        $emissionActor = new EmissionActor(
            $this->createMock(JobDispatcherContract::class),
            $logger,
            $this->createMock(StorageKeyGeneratorContract::class),
            $receptionRouteListAction
        );
        $emissionActor->performEmission(
            new TypedMappingCollection(FooBarEntity::class, \array_fill(0, $count, $mapping)),
            new EmitterStack([new ThrowEmitter()], FooBarEntity::class),
            $this->createMock(EmitContextInterface::class)
        );
    }

    public function testEveryEmittedEntityIsDispatchedForReceptionOnEveryRoute(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $route = $this->createMock(RouteKeyInterface::class);
        $otherRoute = $this->createMock(RouteKeyInterface::class);
        $entityA = new FooBarEntity();
        $entityA->setPrimaryKey('a');
        $unidentified = new FooBarEntity();
        $entityC = new FooBarEntity();
        $entityC->setPrimaryKey('c');

        $context = $this->createMock(EmitContextInterface::class);
        $context->method('getPortalNodeKey')->willReturn($portalNodeKey);
        $stack = $this->createMock(EmitterStackInterface::class);
        $stack->method('supports')->willReturn(FooBarEntity::class);
        $stack->expects(static::once())
            ->method('next')
            ->with(['a', 'b', 'c'], $context)
            ->willReturn([$entityA, $unidentified, $entityC]);

        $receptionRouteListAction = $this->createMock(ReceptionRouteListActionInterface::class);
        $receptionRouteListAction->expects(static::once())
            ->method('list')
            ->with(static::callback(static fn (ReceptionRouteListCriteria $criteria): bool => $criteria->getSourcePortalNodeKey() === $portalNodeKey
                && $criteria->getEntityType() === FooBarEntity::class))
            ->willReturn([new ReceptionRouteListResult($route), new ReceptionRouteListResult($otherRoute)]);

        $dispatched = [];
        $jobDispatcher = $this->createMock(JobDispatcherContract::class);
        $jobDispatcher->expects(static::once())
            ->method('dispatch')
            ->willReturnCallback(static function (JobCollection $jobs) use (&$dispatched): void {
                /** @var Reception $job */
                foreach ($jobs as $job) {
                    $dispatched[] = [
                        $job->getMappingComponent()->getPortalNodeKey(),
                        $job->getMappingComponent()->getEntityType(),
                        $job->getMappingComponent()->getExternalId(),
                        $job->getRouteKey(),
                        $job->getEntity(),
                    ];
                }
            });

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::exactly(2))
            ->method('critical')
            ->with(LogMessage::EMIT_NO_PRIMARY_KEY(), [
                'type' => FooBarEntity::class,
                'stack' => $stack,
                'entity' => $unidentified,
                'code' => 1637434358,
            ]);

        $emissionActor = new EmissionActor(
            $jobDispatcher,
            $logger,
            $this->createMock(StorageKeyGeneratorContract::class),
            $receptionRouteListAction
        );
        $emissionActor->performEmission(['a', 'b', 'c'], $stack, $context);

        static::assertSame([
            [$portalNodeKey, FooBarEntity::class, 'a', $route, $entityA],
            [$portalNodeKey, FooBarEntity::class, 'a', $otherRoute, $entityA],
            [$portalNodeKey, FooBarEntity::class, 'c', $route, $entityC],
            [$portalNodeKey, FooBarEntity::class, 'c', $otherRoute, $entityC],
        ], $dispatched);
    }

    public function testEmissionWithoutRouteFails(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $context = $this->createMock(EmitContextInterface::class);
        $context->method('getPortalNodeKey')->willReturn($portalNodeKey);
        $stack = $this->createMock(EmitterStackInterface::class);
        $stack->method('supports')->willReturn(FooBarEntity::class);
        $stack->expects(static::never())->method('next');
        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $storageKeyGenerator->method('serialize')->with($portalNodeKey)->willReturn('portal-node');
        $receptionRouteListAction = $this->createMock(ReceptionRouteListActionInterface::class);
        $receptionRouteListAction->method('list')->willReturn([]);
        $jobDispatcher = $this->createMock(JobDispatcherContract::class);
        $jobDispatcher->expects(static::never())->method('dispatch');

        $emissionActor = new EmissionActor(
            $jobDispatcher,
            $this->createMock(LoggerInterface::class),
            $storageKeyGenerator,
            $receptionRouteListAction
        );

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage(\implode(\PHP_EOL, [
            'Message is not routed. Add a route and re-explore this entity.',
            'source portal: portal-node',
            'data type: ' . FooBarEntity::class,
        ]));

        $emissionActor->performEmission(['a'], $stack, $context);
    }

    public function testFailingDispatchIsLogged(): void
    {
        $entity = new FooBarEntity();
        $entity->setPrimaryKey('a');
        $exception = new \RuntimeException('Dispatch failed');
        $stack = $this->createMock(EmitterStackInterface::class);
        $stack->method('supports')->willReturn(FooBarEntity::class);
        $stack->method('next')->willReturn([$entity]);
        $receptionRouteListAction = $this->createMock(ReceptionRouteListActionInterface::class);
        $receptionRouteListAction->method('list')
            ->willReturn([new ReceptionRouteListResult($this->createMock(RouteKeyInterface::class))]);
        $jobDispatcher = $this->createMock(JobDispatcherContract::class);
        $jobDispatcher->method('dispatch')->willThrowException($exception);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('critical')
            ->with(LogMessage::EMIT_NO_THROW(), [
                'type' => FooBarEntity::class,
                'stack' => $stack,
                'exception' => $exception,
            ]);
        $context = $this->createMock(EmitContextInterface::class);
        $context->method('getPortalNodeKey')->willReturn($this->createMock(PortalNodeKeyInterface::class));

        $emissionActor = new EmissionActor(
            $jobDispatcher,
            $logger,
            $this->createMock(StorageKeyGeneratorContract::class),
            $receptionRouteListAction
        );
        $emissionActor->performEmission(['a'], $stack, $context);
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
}
