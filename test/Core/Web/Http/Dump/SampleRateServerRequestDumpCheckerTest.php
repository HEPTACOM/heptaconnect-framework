<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Web\Http\Dump;

use Heptacom\HeptaConnect\Core\Web\Http\Dump\SampleRateServerRequestCycleDumpChecker;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerStackIdentifier;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\ServerRequestCycle;
use Heptacom\HeptaConnect\Storage\Base\Action\WebHttpHandlerConfiguration\Find\WebHttpHandlerConfigurationFindCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\WebHttpHandlerConfiguration\Find\WebHttpHandlerConfigurationFindResult;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\WebHttpHandlerConfiguration\WebHttpHandlerConfigurationFindActionInterface;
use Http\Discovery\Psr17FactoryDiscovery;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\Dump\SampleRateServerRequestCycleDumpChecker
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerStackIdentifier
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\ServerRequestCycle
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\WebHttpHandlerConfiguration\Find\WebHttpHandlerConfigurationFindCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\WebHttpHandlerConfiguration\Find\WebHttpHandlerConfigurationFindResult
 */
class SampleRateServerRequestDumpCheckerTest extends TestCase
{
    public function testRequestShallBeDumped(): void
    {
        $configurationFindAction = $this->createMock(WebHttpHandlerConfigurationFindActionInterface::class);

        $configurationFindAction->method('find')
            ->willReturnCallback(static function (WebHttpHandlerConfigurationFindCriteria $criteria): WebHttpHandlerConfigurationFindResult {
                static::assertSame($criteria->getPath(), 'foo-bar');
                static::assertSame($criteria->getConfigurationKey(), 'dump-sample-rate');

                return new WebHttpHandlerConfigurationFindResult([
                    'value' => 100,
                ]);
            });

        $service = new SampleRateServerRequestCycleDumpChecker($configurationFindAction);

        $requestFactory = Psr17FactoryDiscovery::findServerRequestFactory();
        $request = $requestFactory->createServerRequest('GET', 'http://127.0.0.1/path');

        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('withoutAlias')->willReturnSelf();
        $portalNodeKey->method('withAlias')->willReturnSelf();

        static::assertTrue($service->shallDump(
            new HttpHandlerStackIdentifier($portalNodeKey, 'foo-bar'),
            new ServerRequestCycle($request, Psr17FactoryDiscovery::findResponseFactory()->createResponse())
        ));
    }

    public function testRequestShallNotBeDumped(): void
    {
        $configurationFindAction = $this->createMock(WebHttpHandlerConfigurationFindActionInterface::class);

        $configurationFindAction->method('find')
            ->willReturnCallback(static function (WebHttpHandlerConfigurationFindCriteria $criteria): WebHttpHandlerConfigurationFindResult {
                static::assertSame($criteria->getPath(), 'foo-bar');
                static::assertSame($criteria->getConfigurationKey(), 'dump-sample-rate');

                return new WebHttpHandlerConfigurationFindResult([
                    'value' => 0,
                ]);
            });

        $service = new SampleRateServerRequestCycleDumpChecker($configurationFindAction);

        $requestFactory = Psr17FactoryDiscovery::findServerRequestFactory();
        $request = $requestFactory->createServerRequest('GET', 'http://127.0.0.1/path');

        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('withoutAlias')->willReturnSelf();
        $portalNodeKey->method('withAlias')->willReturnSelf();

        static::assertFalse($service->shallDump(
            new HttpHandlerStackIdentifier($portalNodeKey, 'foo-bar'),
            new ServerRequestCycle($request, Psr17FactoryDiscovery::findResponseFactory()->createResponse())
        ));
    }

    /**
     * @dataProvider provideSampleRatesThatAlwaysDump
     */
    public function testRequestIsAlwaysDumpedWithAFullSampleRate(array $configuration): void
    {
        static::assertSame([true], $this->sampleDumpDecisions($configuration, 3000));
    }

    /**
     * @return iterable<string, array{0: array}>
     */
    public function provideSampleRatesThatAlwaysDump(): iterable
    {
        yield '100' => [['value' => 100]];
        yield 'above 100' => [['value' => 150]];
        yield '100 as string' => [['value' => '100']];
    }

    /**
     * @dataProvider provideSampleRatesThatNeverDump
     */
    public function testRequestIsNeverDumpedWithoutSampleRate(?array $configuration): void
    {
        static::assertSame([false], $this->sampleDumpDecisions($configuration, 3000));
    }

    /**
     * @return iterable<string, array{0: array|null}>
     */
    public function provideSampleRatesThatNeverDump(): iterable
    {
        yield 'no configuration' => [null];
        yield 'no value' => [[]];
        yield '0' => [['value' => 0]];
        yield 'below 0' => [['value' => -5]];
    }

    /**
     * @dataProvider provideSampleRatesThatSometimesDump
     */
    public function testRequestIsSometimesDumpedWithASampleRateBetween0And100(array $configuration): void
    {
        static::assertSame([false, true], $this->sampleDumpDecisions($configuration, 5000));
    }

    /**
     * @return iterable<string, array{0: array}>
     */
    public function provideSampleRatesThatSometimesDump(): iterable
    {
        yield '1' => [['value' => 1]];
        yield '99' => [['value' => 99]];
        yield '50 as string' => [['value' => '50']];
    }

    public function testSampleRateIsThePercentageOfDumpedRequests(): void
    {
        $configurationFindAction = $this->createMock(WebHttpHandlerConfigurationFindActionInterface::class);
        $configurationFindAction->method('find')->willReturn(new WebHttpHandlerConfigurationFindResult(['value' => 1]));

        $service = new SampleRateServerRequestCycleDumpChecker($configurationFindAction);
        $identifier = new HttpHandlerStackIdentifier($this->createMock(PortalNodeKeyInterface::class), 'foo-bar');
        $requestCycle = new ServerRequestCycle(
            Psr17FactoryDiscovery::findServerRequestFactory()->createServerRequest('GET', 'http://127.0.0.1/path'),
            Psr17FactoryDiscovery::findResponseFactory()->createResponse()
        );
        $dumps = 0;

        for ($sample = 0; $sample < 20000; ++$sample) {
            $dumps += (int) $service->shallDump($identifier, $requestCycle);
        }

        // 1 % of 20000 is 200 with a standard deviation of 14, so the bounds are more than 7 deviations away
        static::assertGreaterThan(100, $dumps);
        static::assertLessThan(300, $dumps);
    }

    /**
     * @return bool[] the distinct decisions in ascending order
     */
    private function sampleDumpDecisions(?array $configuration, int $samples): array
    {
        $configurationFindAction = $this->createMock(WebHttpHandlerConfigurationFindActionInterface::class);
        $configurationFindAction->method('find')->willReturn(new WebHttpHandlerConfigurationFindResult($configuration));

        $service = new SampleRateServerRequestCycleDumpChecker($configurationFindAction);
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $identifier = new HttpHandlerStackIdentifier($portalNodeKey, 'foo-bar');
        $requestCycle = new ServerRequestCycle(
            Psr17FactoryDiscovery::findServerRequestFactory()->createServerRequest('GET', 'http://127.0.0.1/path'),
            Psr17FactoryDiscovery::findResponseFactory()->createResponse()
        );
        $decisions = [];

        for ($sample = 0; $sample < $samples; ++$sample) {
            $decisions[(int) $service->shallDump($identifier, $requestCycle)] = true;
        }

        \ksort($decisions);

        return \array_map('boolval', \array_keys($decisions));
    }
}
