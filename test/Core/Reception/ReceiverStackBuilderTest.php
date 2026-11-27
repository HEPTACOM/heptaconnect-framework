<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Reception;

use Heptacom\HeptaConnect\Core\Reception\ReceiverStackBuilder;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiveContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiverContract;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiverStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Reception\ReceiverCollection;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Reception\ReceiverStackBuilder
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Reception\ReceiverStack
 * @covers \Heptacom\HeptaConnect\Portal\Base\Reception\ReceiverCollection
 */
final class ReceiverStackBuilderTest extends TestCase
{
    public function testStackBuilderManualOrder(): void
    {
        $stackBuilder = new ReceiverStackBuilder(
            new ReceiverCollection(),
            FooBarEntity::class,
            $this->createMock(LoggerInterface::class),
        );

        $calc = [];

        $receiver1 = $this->createMock(ReceiverContract::class);
        $receiver1->method('receive')
            ->willReturnCallback(
                static function (TypedDatasetEntityCollection $e, ReceiveContextInterface $c, ReceiverStackInterface $s) use (&$calc): iterable {
                    $calc[] = 1;

                    return $s->next($e, $c);
                }
            );
        $receiver1->method('supports')->willReturn(FooBarEntity::class);
        $receiver2 = $this->createMock(ReceiverContract::class);
        $receiver2->method('receive')
            ->willReturnCallback(
                static function (TypedDatasetEntityCollection $e, ReceiveContextInterface $c, ReceiverStackInterface $s) use (&$calc): iterable {
                    $calc[] = 2;

                    return $s->next($e, $c);
                }
            );
        $receiver2->method('supports')->willReturn(FooBarEntity::class);
        $stackBuilder->push($receiver1); // resembles source
        $stackBuilder->push($receiver2); // resembles decorators
        $stack = $stackBuilder->build();
        $stack->next(
            new TypedDatasetEntityCollection(FooBarEntity::class),
            $this->createMock(ReceiveContextInterface::class)
        );

        static::assertEquals([2, 1], $calc);
    }

    public function testStackBuilderOrderFromCtor(): void
    {
        $calc = [];

        $receiver1 = $this->createMock(ReceiverContract::class);
        $receiver1->method('receive')
            ->willReturnCallback(
                static function (TypedDatasetEntityCollection $e, ReceiveContextInterface $c, ReceiverStackInterface $s) use (&$calc): iterable {
                    $calc[] = 1;

                    return $s->next($e, $c);
                }
            );
        $receiver1->method('supports')->willReturn(FooBarEntity::class);
        $receiver2 = $this->createMock(ReceiverContract::class);
        $receiver2->method('receive')
            ->willReturnCallback(
                static function (TypedDatasetEntityCollection $e, ReceiveContextInterface $c, ReceiverStackInterface $s) use (&$calc): iterable {
                    $calc[] = 2;

                    return $s->next($e, $c);
                }
            );
        $receiver2->method('supports')->willReturn(FooBarEntity::class);

        $stackBuilder = new ReceiverStackBuilder(
            new ReceiverCollection([$receiver1, $receiver2, $receiver2]),
            FooBarEntity::class,
            $this->createMock(LoggerInterface::class),
        );

        $stackBuilder->pushSource();
        $stackBuilder->pushDecorators();
        $stack = $stackBuilder->build();
        $stack->next(
            new TypedDatasetEntityCollection(FooBarEntity::class),
            $this->createMock(ReceiveContextInterface::class)
        );

        static::assertEquals([2, 1], $calc);
    }

    public function testEveryStepIsLoggedAndTheStackRunsClonesInReverseOrder(): void
    {
        $logs = [];
        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('debug')->willReturnCallback(static function ($message, array $context = []) use (&$logs): void {
            $logs[] = [$message, $context];
        });

        $source = $this->createReceiver(FooBarEntity::class);
        $decorator = $this->createReceiver(FooBarEntity::class);
        $arbitrary = $this->createReceiver(FooBarEntity::class);
        $unsupported = $this->createReceiver(\stdClass::class);
        $stackBuilder = new ReceiverStackBuilder(
            new ReceiverCollection([$source, $unsupported, $decorator]),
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
            ['ReceiverStackBuilder: Tried to push an arbitrary receiver, but it does not support type ' . FooBarEntity::class . '.', ['receiver' => $unsupported]],
            ['ReceiverStackBuilder: Pushed an arbitrary receiver.', ['receiver' => $arbitrary]],
            ['ReceiverStackBuilder: Pushed the source receiver.', ['receiver' => $source]],
            ['ReceiverStackBuilder: Pushed the source receiver.', ['receiver' => $source]],
            ['ReceiverStackBuilder: Pushed a decorator receiver.', ['receiver' => $decorator]],
            ['ReceiverStackBuilder: Pushed a decorator receiver.', ['receiver' => $decorator]],
            ['ReceiverStackBuilder: Built receiver stack.', []],
        ], $logs);

        $logs = [];
        \iterable_to_array($stack->next(new TypedDatasetEntityCollection(FooBarEntity::class), $this->createMock(ReceiveContextInterface::class)));

        static::assertCount(3, $logs);

        foreach ([$decorator, $source, $arbitrary] as $index => $receiver) {
            static::assertSame('Execute FlowComponent receiver', $logs[$index][0]);
            static::assertInstanceOf(\get_class($receiver), $logs[$index][1]['receiver']);
            static::assertNotSame($receiver, $logs[$index][1]['receiver']);
        }
    }

    public function testWithoutSourceNothingIsPushed(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::never())->method('debug');
        $stackBuilder = new ReceiverStackBuilder(
            new ReceiverCollection([$this->createReceiver(\stdClass::class)]),
            FooBarEntity::class,
            $logger,
        );

        static::assertTrue($stackBuilder->pushSource()->pushDecorators()->isEmpty());
    }

    private function createReceiver(string $supports): ReceiverContract
    {
        $receiver = $this->createMock(ReceiverContract::class);
        $receiver->method('supports')->willReturn($supports);
        $receiver->method('receive')->willReturnCallback(static fn (TypedDatasetEntityCollection $entities, ReceiveContextInterface $context, ReceiverStackInterface $stack): iterable => $stack->next($entities, $context));

        return $receiver;
    }
}
