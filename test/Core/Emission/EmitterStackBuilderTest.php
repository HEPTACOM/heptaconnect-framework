<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Emission;

use Heptacom\HeptaConnect\Core\Emission\EmitterStackBuilder;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterContract;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Emission\EmitterCollection;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Emission\EmitterStackBuilder
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\EmitterCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\EmitterStack
 */
final class EmitterStackBuilderTest extends TestCase
{
    public function testStackBuilderManualOrder(): void
    {
        $stackBuilder = new EmitterStackBuilder(
            new EmitterCollection(),
            FooBarEntity::class,
            $this->createMock(LoggerInterface::class),
        );

        $calc = [];

        $emitter1 = $this->createMock(EmitterContract::class);
        $emitter1->method('emit')
            ->willReturnCallback(
                static function (iterable $ids, EmitContextInterface $c, EmitterStackInterface $s) use (&$calc): iterable {
                    $calc[] = 1;

                    return $s->next($ids, $c);
                }
            );
        $emitter1->method('supports')->willReturn(FooBarEntity::class);

        $emitter2 = $this->createMock(EmitterContract::class);
        $emitter2->method('emit')
            ->willReturnCallback(
                static function (iterable $ids, EmitContextInterface $c, EmitterStackInterface $s) use (&$calc): iterable {
                    $calc[] = 2;

                    return $s->next($ids, $c);
                }
            );
        $emitter2->method('supports')->willReturn(FooBarEntity::class);
        $stackBuilder->push($emitter1); // resembles source
        $stackBuilder->push($emitter2); // resembles decorators
        $stack = $stackBuilder->build();
        $stack->next([], $this->createMock(EmitContextInterface::class));

        static::assertEquals([2, 1], $calc);
    }

    public function testStackBuilderOrderFromCtor(): void
    {
        $calc = [];

        $emitter1 = $this->createMock(EmitterContract::class);
        $emitter1->method('emit')
            ->willReturnCallback(
                static function (iterable $ids, EmitContextInterface $c, EmitterStackInterface $s) use (&$calc): iterable {
                    $calc[] = 1;

                    return $s->next($ids, $c);
                }
            );
        $emitter1->method('supports')->willReturn(FooBarEntity::class);

        $emitter2 = $this->createMock(EmitterContract::class);
        $emitter2->method('emit')
            ->willReturnCallback(
                static function (iterable $ids, EmitContextInterface $c, EmitterStackInterface $s) use (&$calc): iterable {
                    $calc[] = 2;

                    return $s->next($ids, $c);
                }
            );
        $emitter2->method('supports')->willReturn(FooBarEntity::class);

        $stackBuilder = new EmitterStackBuilder(
            new EmitterCollection([$emitter1, $emitter2, $emitter2]),
            FooBarEntity::class,
            $this->createMock(LoggerInterface::class),
        );
        $stackBuilder->pushSource();
        $stackBuilder->pushDecorators();
        $stack = $stackBuilder->build();
        $stack->next([], $this->createMock(EmitContextInterface::class));

        static::assertEquals([2, 1], $calc);
    }

    public function testEveryStepIsLoggedAndTheStackRunsClonesInReverseOrder(): void
    {
        $logs = [];
        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('debug')->willReturnCallback(static function ($message, array $context = []) use (&$logs): void {
            $logs[] = [$message, $context];
        });

        $source = $this->createEmitter(FooBarEntity::class);
        $decorator = $this->createEmitter(FooBarEntity::class);
        $arbitrary = $this->createEmitter(FooBarEntity::class);
        $unsupported = $this->createEmitter(\stdClass::class);
        $stackBuilder = new EmitterStackBuilder(
            new EmitterCollection([$source, $unsupported, $decorator]),
            FooBarEntity::class,
            $logger,
        );

        static::assertTrue($stackBuilder->isEmpty());
        static::assertSame($stackBuilder, $stackBuilder->push($unsupported));
        static::assertTrue($stackBuilder->isEmpty());
        static::assertSame($stackBuilder, $stackBuilder->push($arbitrary));
        static::assertFalse($stackBuilder->isEmpty());
        static::assertSame($stackBuilder, $stackBuilder->pushSource()->pushSource());
        static::assertSame($stackBuilder, $stackBuilder->pushDecorators()->pushDecorators());

        $stack = $stackBuilder->build();

        static::assertSame([
            ['EmitterStackBuilder: Tried to push an arbitrary emitter, but it does not support type ' . FooBarEntity::class . '.', ['emitter' => $unsupported]],
            ['EmitterStackBuilder: Pushed an arbitrary emitter.', ['emitter' => $arbitrary]],
            ['EmitterStackBuilder: Pushed the source emitter.', ['emitter' => $source]],
            ['EmitterStackBuilder: Pushed the source emitter.', ['emitter' => $source]],
            ['EmitterStackBuilder: Pushed a decorator emitter.', ['emitter' => $decorator]],
            ['EmitterStackBuilder: Pushed a decorator emitter.', ['emitter' => $decorator]],
            ['EmitterStackBuilder: Built emitter stack.', []],
        ], $logs);

        $logs = [];
        \iterable_to_array($stack->next([], $this->createMock(EmitContextInterface::class)));

        static::assertCount(3, $logs);

        foreach ([$decorator, $source, $arbitrary] as $index => $emitter) {
            static::assertSame('Execute FlowComponent emitter', $logs[$index][0]);
            static::assertInstanceOf(\get_class($emitter), $logs[$index][1]['emitter']);
            static::assertNotSame($emitter, $logs[$index][1]['emitter']);
        }
    }

    public function testWithoutSourceNothingIsPushed(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::never())->method('debug');
        $stackBuilder = new EmitterStackBuilder(
            new EmitterCollection([$this->createEmitter(\stdClass::class)]),
            FooBarEntity::class,
            $logger,
        );

        static::assertTrue($stackBuilder->pushSource()->pushDecorators()->isEmpty());
    }

    private function createEmitter(string $supports): EmitterContract
    {
        $emitter = $this->createMock(EmitterContract::class);
        $emitter->method('supports')->willReturn($supports);
        $emitter->method('emit')->willReturnCallback(static fn (iterable $ids, EmitContextInterface $context, EmitterStackInterface $stack): iterable => $stack->next($ids, $context));

        return $emitter;
    }
}
