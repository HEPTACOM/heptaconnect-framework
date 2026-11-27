<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\StatusReporting;

use Heptacom\HeptaConnect\Core\Component\LogMessage;
use Heptacom\HeptaConnect\Core\Portal\FlowComponentRegistry;
use Heptacom\HeptaConnect\Core\Portal\PortalStackServiceContainerFactory;
use Heptacom\HeptaConnect\Core\StatusReporting\Contract\StatusReportingContextFactoryInterface;
use Heptacom\HeptaConnect\Core\StatusReporting\StatusReportingService;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterContract;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterStackInterface;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReportingContextInterface;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\StatusReporterCollection;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\StatusReporterStack;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Component\LogMessage
 * @covers \Heptacom\HeptaConnect\Core\StatusReporting\StatusReportingService
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\StatusReporting\StatusReporterCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\StatusReporting\StatusReporterStack
 */
final class StatusReportingServiceTest extends TestCase
{
    private PortalNodeKeyInterface $portalNodeKey;

    private PortalNodeKeyInterface $otherPortalNodeKey;

    private StatusReportingContextInterface $context;

    private array $logs = [];

    private array $reportedTopics = [];

    private \RuntimeException $exception;

    protected function setUp(): void
    {
        parent::setUp();

        $this->portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $this->otherPortalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $this->context = $this->createMock(StatusReportingContextInterface::class);
        $this->exception = new \RuntimeException('Reporter failed');
    }

    public function testEveryTopicIsReportedOnceWhenNoTopicIsGiven(): void
    {
        $service = $this->createService();

        static::assertSame([
            'health' => ['health' => true, 'decorated' => true],
            'analysis' => ['analysis' => false, 'count' => 3],
            'broken' => ['broken' => false, 'exception' => 'Reporter failed'],
        ], $service->report($this->portalNodeKey, null));
        static::assertSame(['health', 'health', 'analysis', 'broken'], $this->reportedTopics);

        static::assertCount(1, $this->logs);
        static::assertSame(LogMessage::STATUS_REPORT_NO_THROW(), $this->logs[0][0]);
        static::assertSame(['topic', 'portalNodeKey', 'stack', 'exception', 'context'], \array_keys($this->logs[0][1]));
        static::assertSame('broken', $this->logs[0][1]['topic']);
        static::assertSame($this->portalNodeKey, $this->logs[0][1]['portalNodeKey']);
        static::assertInstanceOf(StatusReporterStack::class, $this->logs[0][1]['stack']);
        static::assertSame($this->exception, $this->logs[0][1]['exception']);
        static::assertSame($this->context, $this->logs[0][1]['context']);
    }

    public function testCachedStacksAreUsedPerPortalNodeAndTopic(): void
    {
        $service = $this->createService();

        static::assertSame(['health' => ['health' => true, 'decorated' => true]], $service->report($this->portalNodeKey, 'health'));
        static::assertSame(['health' => ['health' => true, 'decorated' => true]], $service->report($this->portalNodeKey, 'health'));
        static::assertSame(['analysis' => ['analysis' => false, 'count' => 3]], $service->report($this->portalNodeKey, 'analysis'));
        static::assertSame(['health' => ['health' => 'other portal node']], $service->report($this->otherPortalNodeKey, 'health'));
        static::assertSame([], $this->logs);
    }

    public function testTopicWithoutStatusReporterIsLogged(): void
    {
        $service = $this->createService();

        static::assertSame(['unknown' => []], $service->report($this->portalNodeKey, 'unknown'));
        static::assertSame([
            [LogMessage::STATUS_REPORT_NO_STATUS_REPORTER_FOR_TYPE(), [
                'topic' => 'unknown',
                'portalNodeKey' => $this->portalNodeKey,
            ]],
        ], $this->logs);
    }

    private function createService(): StatusReportingService
    {
        $reporters = [
            $this->createReporter('health', static fn (StatusReporterStackInterface $stack, StatusReportingContextInterface $context): array => \array_merge(
                $stack->next($context),
                ['decorated' => true]
            )),
            $this->createReporter('analysis', static fn (): array => ['count' => 3]),
            $this->createReporter('health', static fn (): array => ['health' => true]),
            $this->createReporter('broken', function (): array {
                throw $this->exception;
            }),
        ];
        $otherReporters = [
            $this->createReporter('health', static fn (): array => ['health' => 'other portal node']),
        ];

        $containerFactory = $this->createMock(PortalStackServiceContainerFactory::class);
        $containerFactory->method('create')->willReturnCallback(
            fn (PortalNodeKeyInterface $portalNodeKey): ContainerInterface => $this->createContainer(
                $portalNodeKey === $this->portalNodeKey ? $reporters : $otherReporters
            )
        );

        $contextFactory = $this->createMock(StatusReportingContextFactoryInterface::class);
        $contextFactory->method('factory')->willReturn($this->context);

        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $storageKeyGenerator->method('serialize')->willReturnCallback(
            fn (PortalNodeKeyInterface $portalNodeKey): string => $portalNodeKey === $this->portalNodeKey ? 'portal-node' : 'other'
        );

        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('critical')->willReturnCallback(function ($message, array $context = []): void {
            $this->logs[] = [$message, $context];
        });

        return new StatusReportingService($logger, $storageKeyGenerator, $containerFactory, $contextFactory);
    }

    private function createContainer(array $reporters): ContainerInterface
    {
        $registry = $this->createMock(FlowComponentRegistry::class);
        $registry->method('getStatusReporters')->willReturn(new StatusReporterCollection($reporters));
        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->with(FlowComponentRegistry::class)->willReturn($registry);

        return $container;
    }

    private function createReporter(string $topic, \Closure $report): StatusReporterContract
    {
        $reporter = $this->createMock(StatusReporterContract::class);
        $reporter->method('supportsTopic')->willReturn($topic);
        $reporter->method('report')->willReturnCallback(
            function (StatusReportingContextInterface $context, StatusReporterStackInterface $stack) use ($topic, $report): array {
                static::assertSame($this->context, $context);
                $this->reportedTopics[] = $topic;

                return $report($stack, $context);
            }
        );

        return $reporter;
    }
}
