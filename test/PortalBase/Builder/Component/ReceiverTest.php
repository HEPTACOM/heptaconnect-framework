<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Builder\Component;

use Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection;
use Heptacom\HeptaConnect\Portal\Base\Builder\Component\Receiver;
use Heptacom\HeptaConnect\Portal\Base\Builder\Token\ReceiverToken;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\ConfigurationContract;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiveContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiverStackInterface;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\FirstEntity;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\DatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\BindThisTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\Receiver
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\ResolveArgumentsTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\ReceiverToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiverContract
 */
final class ReceiverTest extends TestCase
{
    public function testClosuresAreOnlyKeptWhenTheTokenHasThem(): void
    {
        $token = new ReceiverToken(FirstEntity::class);
        $receiver = new Receiver($token);

        static::assertSame(FirstEntity::class, $receiver->supports());
        static::assertNull($receiver->getRunMethod());
        static::assertNull($receiver->getBatchMethod());

        $run = static function (): void {
        };
        $batch = static function (): void {
        };
        $token->setRun($run);
        $token->setBatch($batch);
        $receiver = new Receiver($token);

        static::assertSame($run, $receiver->getRunMethod());
        static::assertSame($batch, $receiver->getBatchMethod());
    }

    public function testBatchGetsTheEntitiesAndServices(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $context = $this->createContext([LoggerInterface::class => $logger]);
        $entities = new TypedDatasetEntityCollection(FirstEntity::class, [new FirstEntity(), new FirstEntity()]);
        $calls = [];

        $token = new ReceiverToken(FirstEntity::class);
        $token->setBatch(static function (
            TypedDatasetEntityCollection $entities,
            LoggerInterface $logger,
            ReceiveContextInterface $context
        ) use (&$calls): void {
            $calls[] = [$entities, $logger, $context];
        });

        $context->expects(static::never())->method('markAsFailed');

        $received = \iterable_to_array((new Receiver($token))->receive($entities, $context, $this->createStack()));

        static::assertSame(\iterable_to_array($entities), $received);
        static::assertSame([[$entities, $logger, $context]], $calls);
    }

    public function testRunGetsEveryEntityAndServices(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $context = $this->createContext([LoggerInterface::class => $logger]);
        $first = new FirstEntity();
        $second = new FirstEntity();
        $calls = [];

        $token = new ReceiverToken(FirstEntity::class);
        $token->setRun(static function (FirstEntity $entity, LoggerInterface $logger) use (&$calls): void {
            $calls[] = [$entity, $logger];
        });

        $context->expects(static::never())->method('markAsFailed');

        $received = \iterable_to_array((new Receiver($token))->receive(
            new TypedDatasetEntityCollection(FirstEntity::class, [$first, $second]),
            $context,
            $this->createStack()
        ));

        static::assertSame([$first, $second], $received);
        static::assertSame([[$first, $logger], [$second, $logger]], $calls);
    }

    public function testReceiverWithoutClosuresPassesTheEntitiesOn(): void
    {
        $context = $this->createContext([]);
        $entity = new FirstEntity();

        $context->expects(static::never())->method('markAsFailed');

        $received = \iterable_to_array((new Receiver(new ReceiverToken(FirstEntity::class)))->receive(
            new TypedDatasetEntityCollection(FirstEntity::class, [$entity]),
            $context,
            $this->createStack()
        ));

        static::assertSame([$entity], $received);
    }

    /**
     * @param array<string, mixed> $services
     *
     * @return ReceiveContextInterface&\PHPUnit\Framework\MockObject\MockObject
     */
    private function createContext(array $services): ReceiveContextInterface
    {
        $config = $this->createMock(ConfigurationContract::class);
        $config->method('keys')->willReturn([]);
        $services[ConfigurationContract::class] = $config;

        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->willReturnCallback(static fn (string $id): bool => \array_key_exists($id, $services));
        $container->method('get')->willReturnCallback(static fn (string $id) => $services[$id] ?? null);

        $context = $this->createMock(ReceiveContextInterface::class);
        $context->method('getContainer')->willReturn($container);

        return $context;
    }

    private function createStack(): ReceiverStackInterface
    {
        $stack = $this->createMock(ReceiverStackInterface::class);
        $stack->method('next')->willReturn([]);

        return $stack;
    }
}
