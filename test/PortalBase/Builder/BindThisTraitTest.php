<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Builder;

use Heptacom\HeptaConnect\Portal\Base\Builder\Component\StatusReporter;
use Heptacom\HeptaConnect\Portal\Base\Builder\Token\StatusReporterToken;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\ConfigurationContract;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterContract;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterStackInterface;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReportingContextInterface;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\BindThisTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\StatusReporter
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\ResolveArgumentsTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\StatusReporterToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterContract
 */
final class BindThisTraitTest extends TestCase
{
    /**
     * @dataProvider provideClosures
     */
    public function testErrorHandlerIsRestoredAfterBinding(\Closure $run): void
    {
        $token = new StatusReporterToken(StatusReporterContract::TOPIC_HEALTH);
        $token->setRun($run);
        $errorHandler = static fn (): bool => false;

        \set_error_handler($errorHandler);

        try {
            $report = (new StatusReporter($token))->report($this->createContext(), $this->createStack());
        } finally {
            $currentErrorHandler = \set_error_handler(null);
            \restore_error_handler();
            \restore_error_handler();
        }

        static::assertSame($errorHandler, $currentErrorHandler);
        static::assertSame([StatusReporterContract::TOPIC_HEALTH => true], $report);
    }

    /**
     * @return iterable<string, array{\Closure}>
     */
    public function provideClosures(): iterable
    {
        yield 'static closure, that cannot be bound' => [
            static fn (): bool => true,
        ];

        yield 'closure, that is bound to the flow component' => [
            function (): array {
                /* @var StatusReporterContract $this */
                return [$this->supportsTopic() => true];
            },
        ];
    }

    private function createContext(): StatusReportingContextInterface
    {
        $config = $this->createMock(ConfigurationContract::class);
        $config->method('keys')->willReturn([]);

        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->willReturnCallback(static fn (string $id) => [
            ConfigurationContract::class => $config,
        ][$id] ?? null);

        $context = $this->createMock(StatusReportingContextInterface::class);
        $context->method('getContainer')->willReturn($container);

        return $context;
    }

    private function createStack(): StatusReporterStackInterface
    {
        $stack = $this->createMock(StatusReporterStackInterface::class);
        $stack->method('next')->willReturn([]);

        return $stack;
    }
}
