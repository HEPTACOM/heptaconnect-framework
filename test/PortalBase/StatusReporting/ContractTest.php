<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\StatusReporting;

use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterContract;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterStackInterface;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReportingContextInterface;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\StatusReporterCollection;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\StatusReporterStack;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\StatusReporting\StatusReporterCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\StatusReporting\StatusReporterStack
 */
final class ContractTest extends TestCase
{
    public function testReportMergesTheRunIntoTheNextReport(): void
    {
        $reporter = $this->createStatusReporter(StatusReporterContract::TOPIC_HEALTH, [
            'own' => 1,
            'shared' => 'own',
        ]);
        $context = $this->createMock(StatusReportingContextInterface::class);
        $stack = $this->createMock(StatusReporterStackInterface::class);
        $stack->expects(static::once())
            ->method('next')
            ->with($context)
            ->willReturn([
                'shared' => 'next',
                'next' => 2,
            ]);

        static::assertSame([
            'health' => true,
            'own' => 1,
            'shared' => 'next',
            'next' => 2,
        ], $reporter->report($context, $stack));
    }

    public function testStackReportsEveryReporterAndLogsThem(): void
    {
        $first = $this->createStatusReporter(StatusReporterContract::TOPIC_HEALTH, ['first' => 1]);
        $second = $this->createStatusReporter(StatusReporterContract::TOPIC_HEALTH, ['second' => 2]);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::exactly(2))
            ->method('debug')
            ->withConsecutive(
                ['Execute FlowComponent status reporter', ['status_reporter' => $first]],
                ['Execute FlowComponent status reporter', ['status_reporter' => $second]]
            );

        $stack = new StatusReporterStack([$first, $second], $logger);

        static::assertSame([
            'health' => true,
            'first' => 1,
            'second' => 2,
        ], $stack->next($this->createMock(StatusReportingContextInterface::class)));
    }

    public function testEmptyStackReportsNothing(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::never())->method('debug');

        $stack = new StatusReporterStack([], $logger);

        static::assertSame([], $stack->next($this->createMock(StatusReportingContextInterface::class)));
    }

    public function testCollectionFiltersByTopic(): void
    {
        $health = $this->createStatusReporter(StatusReporterContract::TOPIC_HEALTH, []);
        $info = $this->createStatusReporter(StatusReporterContract::TOPIC_INFO, []);
        $collection = new StatusReporterCollection([$health, $info]);

        static::assertSame([$info], \iterable_to_array($collection->bySupportedTopic(StatusReporterContract::TOPIC_INFO), false));
    }

    private function createStatusReporter(string $topic, array $report): StatusReporterContract
    {
        return new class($topic, $report) extends StatusReporterContract {
            private string $topic;

            private array $report;

            public function __construct(string $topic, array $report)
            {
                $this->topic = $topic;
                $this->report = $report;
            }

            public function supportsTopic(): string
            {
                return $this->topic;
            }

            protected function run(StatusReportingContextInterface $context): array
            {
                return \array_merge([$this->topic => true], parent::run($context), $this->report);
            }
        };
    }
}
