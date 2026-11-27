<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Reception;

use Heptacom\HeptaConnect\Core\Configuration\Contract\ConfigurationServiceInterface;
use Heptacom\HeptaConnect\Core\Event\PostReceptionEvent;
use Heptacom\HeptaConnect\Core\Portal\PortalStackServiceContainerFactory;
use Heptacom\HeptaConnect\Core\Reception\Contract\PostProcessorContract;
use Heptacom\HeptaConnect\Core\Reception\ReceiveContextFactory;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\Support\Contract\EntityStatusContract;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Event\PostReceptionEvent
 * @covers \Heptacom\HeptaConnect\Core\Portal\AbstractPortalNodeContext
 * @covers \Heptacom\HeptaConnect\Core\Reception\Contract\PostProcessorContract
 * @covers \Heptacom\HeptaConnect\Core\Reception\ReceiveContext
 * @covers \Heptacom\HeptaConnect\Core\Reception\ReceiveContextFactory
 * @covers \Heptacom\HeptaConnect\Portal\Base\Reception\Support\PostProcessorDataBag
 */
final class ReceiveContextFactoryTest extends TestCase
{
    /**
     * @dataProvider providePostProcessorIterables
     */
    public function testContextIsCreatedForThePortalNode(bool $asIterator): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $container = $this->createMock(ContainerInterface::class);
        $entityStatus = $this->createMock(EntityStatusContract::class);
        $postProcessor = new class() extends PostProcessorContract {
            public array $handled = [];

            public function handle(PostReceptionEvent $event): void
            {
                $this->handled[] = $event;
            }
        };

        $containerFactory = $this->createMock(PortalStackServiceContainerFactory::class);
        $containerFactory->expects(static::once())->method('create')->with($portalNodeKey)->willReturn($container);
        $configurationService = $this->createMock(ConfigurationServiceInterface::class);
        $configurationService->expects(static::once())
            ->method('getPortalNodeConfiguration')
            ->with($portalNodeKey)
            ->willReturn(['config' => true]);

        $factory = new ReceiveContextFactory(
            $configurationService,
            $containerFactory,
            $entityStatus,
            $asIterator ? new \ArrayIterator([$postProcessor]) : [$postProcessor]
        );
        $context = $factory->createContext($portalNodeKey);
        $event = new PostReceptionEvent($context);
        $context->getEventDispatcher()->dispatch($event);

        static::assertSame($container, $context->getContainer());
        static::assertSame(['config' => true], $context->getConfig());
        static::assertSame($entityStatus, $context->getEntityStatus());
        static::assertSame([$event], $postProcessor->handled);
    }

    public static function providePostProcessorIterables(): iterable
    {
        yield 'array' => [false];
        yield 'iterator' => [true];
    }
}
