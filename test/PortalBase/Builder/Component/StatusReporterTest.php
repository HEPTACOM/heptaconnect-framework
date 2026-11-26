<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Builder\Component;

use Heptacom\HeptaConnect\Portal\Base\Builder\Component\StatusReporter;
use Heptacom\HeptaConnect\Portal\Base\Builder\Token\StatusReporterToken;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\ConfigurationContract;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterContract;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterStackInterface;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReportingContextInterface;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\BindThisTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\StatusReporter
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Exception\InvalidResultException
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\ResolveArgumentsTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\StatusReporterToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterContract
 */
final class StatusReporterTest extends TestCase
{
    public function testClosureIsOnlyKeptWhenTheTokenHasIt(): void
    {
        $token = new StatusReporterToken(StatusReporterContract::TOPIC_HEALTH);
        $statusReporter = new StatusReporter($token);

        static::assertSame(StatusReporterContract::TOPIC_HEALTH, $statusReporter->supportsTopic());
        static::assertNull($statusReporter->getRunMethod());

        $run = static fn (): bool => true;
        $token->setRun($run);

        static::assertSame($run, (new StatusReporter($token))->getRunMethod());
    }

    public function testRunGetsServicesAndABoolIsReportedForTheTopic(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $context = $this->createContext([LoggerInterface::class => $logger]);
        $arguments = [];

        $token = new StatusReporterToken(StatusReporterContract::TOPIC_HEALTH);
        $token->setRun(static function (
            LoggerInterface $logger,
            StatusReportingContextInterface $context
        ) use (&$arguments): bool {
            $arguments = [$logger, $context];

            return true;
        });

        static::assertSame(
            [StatusReporterContract::TOPIC_HEALTH => true, 'next' => 'reporter'],
            (new StatusReporter($token))->report($context, $this->createStack())
        );
        static::assertSame([$logger, $context], $arguments);
    }

    public function testAnArrayIsReportedAsIs(): void
    {
        $token = new StatusReporterToken(StatusReporterContract::TOPIC_INFO);
        $token->setRun(static fn (): array => ['version' => '1.0', 'mode' => 'test']);

        static::assertSame(
            ['version' => '1.0', 'mode' => 'test', 'next' => 'reporter'],
            (new StatusReporter($token))->report($this->createContext([]), $this->createStack())
        );
    }

    public function testOtherResultsAreReportedAsFailure(): void
    {
        $token = new StatusReporterToken(StatusReporterContract::TOPIC_HEALTH);
        $token->setRun(static fn (): string => 'healthy');

        static::assertSame(
            [
                StatusReporterContract::TOPIC_HEALTH => false,
                'exception' => 'Short-noted StatusReporter failed in run to return bool|array',
                'next' => 'reporter',
            ],
            (new StatusReporter($token))->report($this->createContext([]), $this->createStack())
        );
    }

    public function testExceptionsAreReportedAsFailure(): void
    {
        $token = new StatusReporterToken(StatusReporterContract::TOPIC_HEALTH);
        $token->setRun(static function (): bool {
            throw new \RuntimeException('API is down');
        });

        static::assertSame(
            [
                StatusReporterContract::TOPIC_HEALTH => false,
                'exception' => 'API is down',
                'next' => 'reporter',
            ],
            (new StatusReporter($token))->report($this->createContext([]), $this->createStack())
        );
    }

    public function testStatusReporterWithoutClosureReportsOnlyTheNextReporters(): void
    {
        static::assertSame(
            ['next' => 'reporter'],
            (new StatusReporter(new StatusReporterToken(StatusReporterContract::TOPIC_HEALTH)))
                ->report($this->createContext([]), $this->createStack())
        );
    }

    /**
     * @param array<string, mixed> $services
     */
    private function createContext(array $services): StatusReportingContextInterface
    {
        $config = $this->createMock(ConfigurationContract::class);
        $config->method('keys')->willReturn([]);
        $services[ConfigurationContract::class] = $config;

        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->willReturnCallback(static fn (string $id): bool => \array_key_exists($id, $services));
        $container->method('get')->willReturnCallback(static fn (string $id) => $services[$id] ?? null);

        $context = $this->createMock(StatusReportingContextInterface::class);
        $context->method('getContainer')->willReturn($container);

        return $context;
    }

    private function createStack(): StatusReporterStackInterface
    {
        $stack = $this->createMock(StatusReporterStackInterface::class);
        $stack->method('next')->willReturn(['next' => 'reporter']);

        return $stack;
    }
}
