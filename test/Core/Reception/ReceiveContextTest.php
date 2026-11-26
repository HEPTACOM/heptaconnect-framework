<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Reception;

use Heptacom\HeptaConnect\Core\Event\PostReceptionEvent;
use Heptacom\HeptaConnect\Core\Reception\PostProcessing\MarkAsFailedData;
use Heptacom\HeptaConnect\Core\Reception\ReceiveContext;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Portal\Base\Support\Contract\EntityStatusContract;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Event\PostReceptionEvent
 * @covers \Heptacom\HeptaConnect\Core\Portal\AbstractPortalNodeContext
 * @covers \Heptacom\HeptaConnect\Core\Reception\PostProcessing\MarkAsFailedData
 * @covers \Heptacom\HeptaConnect\Core\Reception\ReceiveContext
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Reception\Support\PostProcessorDataBag
 */
final class ReceiveContextTest extends TestCase
{
    public function testContextHoldsItsDependencies(): void
    {
        $container = $this->createMock(ContainerInterface::class);
        $entityStatus = $this->createMock(EntityStatusContract::class);
        $context = new ReceiveContext($container, ['config' => true], $entityStatus, []);

        static::assertSame($container, $context->getContainer());
        static::assertSame(['config' => true], $context->getConfig());
        static::assertSame($entityStatus, $context->getEntityStatus());
    }

    public function testPostProcessorsSubscribeToTheEventDispatcherOfEveryClone(): void
    {
        $handled = [];
        $postProcessor = new class($handled) implements EventSubscriberInterface {
            private array $handled;

            public function __construct(array &$handled)
            {
                $this->handled = &$handled;
            }

            public static function getSubscribedEvents(): array
            {
                return [PostReceptionEvent::class => 'handle'];
            }

            public function handle(PostReceptionEvent $event): void
            {
                $this->handled[] = $event;
            }
        };
        $context = new ReceiveContext($this->createMock(ContainerInterface::class), null, $this->createMock(EntityStatusContract::class), [$postProcessor]);
        $clone = clone $context;
        $event = new PostReceptionEvent($context);
        $cloneEvent = new PostReceptionEvent($clone);

        $context->getEventDispatcher()->dispatch($event);
        $clone->getEventDispatcher()->dispatch($cloneEvent);

        static::assertSame([$event, $cloneEvent], $handled);
        static::assertNotSame($context->getEventDispatcher(), $clone->getEventDispatcher());
    }

    public function testFailuresAreCollectedInThePostProcessingBagOfTheContextOnly(): void
    {
        $context = new ReceiveContext($this->createMock(ContainerInterface::class), null, $this->createMock(EntityStatusContract::class), []);
        $entity = new FooBarEntity();
        $throwable = new \RuntimeException('Reception failed');

        $context->markAsFailed($entity, $throwable);
        $clone = clone $context;

        /** @var MarkAsFailedData[] $failures */
        $failures = \iterable_to_array($context->getPostProcessingBag()->of(MarkAsFailedData::class));

        static::assertCount(1, $failures);
        static::assertSame($entity, $failures[0]->getEntity());
        static::assertSame($throwable, $failures[0]->getThrowable());
        static::assertSame([], \iterable_to_array($clone->getPostProcessingBag()->of(MarkAsFailedData::class)));
    }
}
