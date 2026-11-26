<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Exploration;

use Heptacom\HeptaConnect\Core\Exploration\DirectEmitter;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Emission\EmitterStack;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Exploration\DirectEmitter
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\DatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\EmitterStack
 */
final class DirectEmitterTest extends TestCase
{
    public function testOnlyRequestedEntitiesOfTheSupportedTypeAreEmitted(): void
    {
        $requested = $this->createEntity(new FooBarEntity(), 'a');
        $unidentified = new FooBarEntity();
        $notRequested = $this->createEntity(new FooBarEntity(), 'b');
        $otherType = $this->createEntity(new class() extends DatasetEntityContract {
        }, 'c');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::never())->method('error');
        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->with(LoggerInterface::class)->willReturn($logger);
        $context = $this->createMock(EmitContextInterface::class);
        $context->method('isDirectEmission')->willReturn(true);
        $context->method('getContainer')->willReturn($container);

        $emitter = new DirectEmitter(FooBarEntity::class);
        $emitter->getEntities()->push([$requested, $unidentified, $notRequested, $otherType]);
        $emitted = \iterable_to_array($emitter->emit(['a', 'c'], $context, new EmitterStack([], FooBarEntity::class)));

        static::assertSame(FooBarEntity::class, $emitter->supports());
        static::assertSame([$requested], \array_values($emitted));
    }

    public function testEmitterIsOnlyUsableInDirectEmissions(): void
    {
        $context = $this->createMock(EmitContextInterface::class);
        $context->method('isDirectEmission')->willReturn(false);
        $emitter = new DirectEmitter(FooBarEntity::class);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('DirectEmitter: The DirectEmitter must not be used outside of a direct emission.');

        \iterable_to_array($emitter->emit(['a'], $context, new EmitterStack([], FooBarEntity::class)));
    }

    private function createEntity(DatasetEntityContract $entity, string $primaryKey): DatasetEntityContract
    {
        $entity->setPrimaryKey($primaryKey);

        return $entity;
    }
}
