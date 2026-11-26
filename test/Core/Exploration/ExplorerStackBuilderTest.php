<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Exploration;

use Heptacom\HeptaConnect\Core\Exploration\ExplorerStackBuilder;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExploreContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExplorerContract;
use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExplorerStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Exploration\ExplorerCollection;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Exploration\ExplorerStackBuilder
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Exploration\ExplorerCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Exploration\ExplorerStack
 */
final class ExplorerStackBuilderTest extends TestCase
{
    public function testStackBuilderManualOrder(): void
    {
        $stackBuilder = new ExplorerStackBuilder(
            new ExplorerCollection(),
            FooBarEntity::class,
            $this->createMock(LoggerInterface::class),
        );

        $calc = [];

        $explorer1 = $this->createMock(ExplorerContract::class);
        $explorer1->method('explore')
            ->willReturnCallback(
                static function (ExploreContextInterface $c, ExplorerStackInterface $s) use (&$calc): iterable {
                    $calc[] = 1;

                    return $s->next($c);
                }
            );
        $explorer1->method('supports')->willReturn(FooBarEntity::class);
        $explorer2 = $this->createMock(ExplorerContract::class);
        $explorer2->method('explore')
            ->willReturnCallback(
                static function (ExploreContextInterface $c, ExplorerStackInterface $s) use (&$calc): iterable {
                    $calc[] = 2;

                    return $s->next($c);
                }
            );
        $explorer2->method('supports')->willReturn(FooBarEntity::class);
        $stackBuilder->push($explorer1); // resembles source
        $stackBuilder->push($explorer2); // resembles decorators
        $stack = $stackBuilder->build();
        $stack->next($this->createMock(ExploreContextInterface::class));

        static::assertEquals([2, 1], $calc);
    }

    public function testStackBuilderOrderFromCtor(): void
    {
        $calc = [];

        $explorer1 = $this->createMock(ExplorerContract::class);
        $explorer1->method('explore')
            ->willReturnCallback(
                static function (ExploreContextInterface $c, ExplorerStackInterface $s) use (&$calc): iterable {
                    $calc[] = 1;

                    return $s->next($c);
                }
            );
        $explorer1->method('supports')->willReturn(FooBarEntity::class);
        $explorer2 = $this->createMock(ExplorerContract::class);
        $explorer2->method('explore')
            ->willReturnCallback(
                static function (ExploreContextInterface $c, ExplorerStackInterface $s) use (&$calc): iterable {
                    $calc[] = 2;

                    return $s->next($c);
                }
            );
        $explorer2->method('supports')->willReturn(FooBarEntity::class);

        $stackBuilder = new ExplorerStackBuilder(
            new ExplorerCollection([$explorer1, $explorer2, $explorer2]),
            FooBarEntity::class,
            $this->createMock(LoggerInterface::class),
        );

        $stackBuilder->pushSource();
        $stackBuilder->pushDecorators();
        $stack = $stackBuilder->build();
        $stack->next($this->createMock(ExploreContextInterface::class));

        static::assertEquals([2, 1], $calc);
    }

    public function testEveryStepIsLoggedAndTheStackRunsClonesInReverseOrder(): void
    {
        $logs = [];
        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('debug')->willReturnCallback(static function ($message, array $context = []) use (&$logs): void {
            $logs[] = [$message, $context];
        });

        $source = $this->createExplorer(FooBarEntity::class);
        $decorator = $this->createExplorer(FooBarEntity::class);
        $arbitrary = $this->createExplorer(FooBarEntity::class);
        $unsupported = $this->createExplorer(\stdClass::class);
        $stackBuilder = new ExplorerStackBuilder(
            new ExplorerCollection([$source, $unsupported, $decorator]),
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
            ['ExplorerStackBuilder: Tried to push an arbitrary explorer, but it does not support type ' . FooBarEntity::class . '.', ['explorer' => $unsupported]],
            ['ExplorerStackBuilder: Pushed an arbitrary explorer.', ['explorer' => $arbitrary]],
            ['ExplorerStackBuilder: Pushed the source explorer.', ['explorer' => $source]],
            ['ExplorerStackBuilder: Pushed the source explorer.', ['explorer' => $source]],
            ['ExplorerStackBuilder: Pushed a decorator explorer.', ['explorer' => $decorator]],
            ['ExplorerStackBuilder: Pushed a decorator explorer.', ['explorer' => $decorator]],
            ['ExplorerStackBuilder: Built explorer stack.', []],
        ], $logs);

        $logs = [];
        \iterable_to_array($stack->next($this->createMock(ExploreContextInterface::class)));

        static::assertCount(3, $logs);

        foreach ([$decorator, $source, $arbitrary] as $index => $explorer) {
            static::assertSame('Execute FlowComponent explorer', $logs[$index][0]);
            static::assertInstanceOf(\get_class($explorer), $logs[$index][1]['explorer']);
            static::assertNotSame($explorer, $logs[$index][1]['explorer']);
        }
    }

    public function testWithoutSourceNothingIsPushed(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::never())->method('debug');
        $stackBuilder = new ExplorerStackBuilder(
            new ExplorerCollection([$this->createExplorer(\stdClass::class)]),
            FooBarEntity::class,
            $logger,
        );

        static::assertTrue($stackBuilder->pushSource()->pushDecorators()->isEmpty());
    }

    private function createExplorer(string $supports): ExplorerContract
    {
        $explorer = $this->createMock(ExplorerContract::class);
        $explorer->method('supports')->willReturn($supports);
        $explorer->method('explore')->willReturnCallback(static fn (ExploreContextInterface $context, ExplorerStackInterface $stack): iterable => $stack->next($context));

        return $explorer;
    }
}
