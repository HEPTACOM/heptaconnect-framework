<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Configuration;

use Heptacom\HeptaConnect\Core\Configuration\ConfigurationService;
use Heptacom\HeptaConnect\Core\Configuration\Contract\PortalNodeConfigurationProcessorInterface;
use Heptacom\HeptaConnect\Core\Portal\Contract\PortalRegistryInterface;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarPortal;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalExtensionContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\PortalExtensionCollection;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeConfiguration\Get\PortalNodeConfigurationGetCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeConfiguration\Get\PortalNodeConfigurationGetResult;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeConfiguration\Set\PortalNodeConfigurationSetPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeConfiguration\Set\PortalNodeConfigurationSetPayloads;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\PortalNodeConfiguration\PortalNodeConfigurationGetActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\PortalNodeConfiguration\PortalNodeConfigurationSetActionInterface;
use Heptacom\HeptaConnect\Storage\Base\PreviewPortalNodeKey;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\UndefinedOptionsException;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @covers \Heptacom\HeptaConnect\Core\Configuration\ConfigurationService
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PackageContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalExtensionContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\PortalExtensionCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\StorageKey\PortalNodeKeyCollection
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeConfiguration\Get\PortalNodeConfigurationGetCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeConfiguration\Get\PortalNodeConfigurationGetResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeConfiguration\Set\PortalNodeConfigurationSetPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeConfiguration\Set\PortalNodeConfigurationSetPayloads
 * @covers \Heptacom\HeptaConnect\Storage\Base\PreviewPortalNodeKey
 */
final class ConfigurationServiceTest extends TestCase
{
    public function testConfigurationTemplateLoading(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $registry = $this->createMock(PortalRegistryInterface::class);
        $registry->method('getPortal')->willReturn(new class() extends PortalContract {
            public function getConfigurationTemplate(): OptionsResolver
            {
                return parent::getConfigurationTemplate()
                    ->setDefined(['limit'])
                    ->setDefault('limit', 100);
            }
        });
        $registry->method('getPortalExtensions')->willReturn(new PortalExtensionCollection());
        $portalNodeConfigGet = $this->createMock(PortalNodeConfigurationGetActionInterface::class);
        $portalNodeConfigSet = $this->createMock(PortalNodeConfigurationSetActionInterface::class);
        $portalNodeConfigGet->method('get')->willReturn([
            new PortalNodeConfigurationGetResult($portalNodeKey, []),
        ]);

        $configService = new ConfigurationService($registry, $portalNodeConfigGet, $portalNodeConfigSet, []);
        $config = $configService->getPortalNodeConfiguration($portalNodeKey);

        static::assertArrayHasKey('limit', $config);
        static::assertEquals(100, $config['limit']);
    }

    public function testConfigurationTemplateLoadingWithExtensionOverrides(): void
    {
        $registry = $this->createMock(PortalRegistryInterface::class);
        $registry->method('getPortal')->willReturn(new class() extends PortalContract {
            public function getConfigurationTemplate(): OptionsResolver
            {
                return parent::getConfigurationTemplate()
                    ->setDefined(['limit'])
                    ->setDefault('limit', 100);
            }
        });
        $registry->method('getPortalExtensions')->willReturn(new PortalExtensionCollection([
            new class() extends PortalExtensionContract {
                public function supports(): string
                {
                    return PortalContract::class;
                }

                public function extendConfiguration(OptionsResolver $template): OptionsResolver
                {
                    return parent::extendConfiguration($template)
                        ->setDefined(['offset'])
                        ->setDefault('offset', 1000)
                        ->setDefault('limit', 200);
                }
            },
        ]));

        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeConfigGet = $this->createMock(PortalNodeConfigurationGetActionInterface::class);
        $portalNodeConfigSet = $this->createMock(PortalNodeConfigurationSetActionInterface::class);
        $portalNodeConfigGet->method('get')->willReturn([
            new PortalNodeConfigurationGetResult($portalNodeKey, []),
        ]);

        $configService = new ConfigurationService($registry, $portalNodeConfigGet, $portalNodeConfigSet, []);
        $config = $configService->getPortalNodeConfiguration($portalNodeKey);
        static::assertArrayHasKey('limit', $config);
        static::assertEquals(200, $config['limit']);
        static::assertArrayHasKey('offset', $config);
        static::assertEquals(1000, $config['offset']);
    }

    public function testStoredConfigurationOfThePortalNodeIsRead(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeConfigGet = $this->createMock(PortalNodeConfigurationGetActionInterface::class);
        $portalNodeConfigGet->expects(static::once())
            ->method('get')
            ->willReturnCallback(static function (PortalNodeConfigurationGetCriteria $criteria) use ($portalNodeKey): iterable {
                static::assertSame([$portalNodeKey], \iterable_to_array($criteria->getPortalNodeKeys()));

                return [
                    new PortalNodeConfigurationGetResult($portalNodeKey, ['limit' => 5]),
                    new PortalNodeConfigurationGetResult($portalNodeKey, ['limit' => 6]),
                ];
            });

        $configService = new ConfigurationService(
            $this->createRegistry(),
            $portalNodeConfigGet,
            $this->createMock(PortalNodeConfigurationSetActionInterface::class),
            []
        );

        static::assertSame(['limit' => 5], $configService->getPortalNodeConfiguration($portalNodeKey));
    }

    public function testMissingStoredConfigurationIsReadAsEmpty(): void
    {
        $portalNodeConfigGet = $this->createMock(PortalNodeConfigurationGetActionInterface::class);
        $portalNodeConfigGet->expects(static::once())->method('get')->willReturn([]);

        $configService = new ConfigurationService(
            $this->createRegistry(),
            $portalNodeConfigGet,
            $this->createMock(PortalNodeConfigurationSetActionInterface::class),
            []
        );

        static::assertSame(['limit' => 100], $configService->getPortalNodeConfiguration($this->createMock(PortalNodeKeyInterface::class)));
    }

    public function testPreviewPortalNodeHasNoStoredConfiguration(): void
    {
        $portalNodeConfigGet = $this->createMock(PortalNodeConfigurationGetActionInterface::class);
        $portalNodeConfigGet->expects(static::never())->method('get');

        $configService = new ConfigurationService(
            $this->createRegistry(),
            $portalNodeConfigGet,
            $this->createMock(PortalNodeConfigurationSetActionInterface::class),
            []
        );

        static::assertSame(['limit' => 100], $configService->getPortalNodeConfiguration(new PreviewPortalNodeKey(FooBarPortal::class)));
    }

    public function testProcessorsDecorateReadingInOrder(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeConfigGet = $this->createMock(PortalNodeConfigurationGetActionInterface::class);
        $portalNodeConfigGet->method('get')->willReturn([
            new PortalNodeConfigurationGetResult($portalNodeKey, ['trace' => ['storage']]),
        ]);

        $configService = new ConfigurationService(
            $this->createRegistry(),
            $portalNodeConfigGet,
            $this->createMock(PortalNodeConfigurationSetActionInterface::class),
            [$this->createTracingProcessor('first'), $this->createTracingProcessor('second')]
        );

        static::assertSame(
            ['limit' => 100, 'trace' => ['storage', 'first', 'second']],
            $configService->getPortalNodeConfiguration($portalNodeKey)
        );
    }

    public function testSettingMergesIntoStoredConfigurationAndRemovesNullValues(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeConfigGet = $this->createMock(PortalNodeConfigurationGetActionInterface::class);
        $portalNodeConfigGet->method('get')->willReturn([
            new PortalNodeConfigurationGetResult($portalNodeKey, [
                'a' => 1,
                'b' => 2,
                'nested' => ['x' => 1, 'y' => 2],
            ]),
        ]);

        $configService = new ConfigurationService(
            $this->createRegistry(),
            $portalNodeConfigGet,
            $this->createExpectingSetAction($portalNodeKey, [
                'b' => 2,
                'nested' => ['x' => 1, 'z' => 3],
                'c' => 4,
                'new' => ['k' => 1],
            ]),
            []
        );

        $configService->setPortalNodeConfiguration($portalNodeKey, [
            'nested' => ['y' => null, 'z' => 3],
            'c' => 4,
            'a' => null,
            'new' => ['k' => 1],
        ]);
    }

    public function testSettingNullClearsConfiguration(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeConfigGet = $this->createMock(PortalNodeConfigurationGetActionInterface::class);
        $portalNodeConfigGet->expects(static::never())->method('get');

        $configService = new ConfigurationService(
            $this->createRegistry(),
            $portalNodeConfigGet,
            $this->createExpectingSetAction($portalNodeKey, []),
            []
        );

        $configService->setPortalNodeConfiguration($portalNodeKey, null);
    }

    public function testSettingAnInvalidConfigurationIsNotStored(): void
    {
        $portalNodeConfigGet = $this->createMock(PortalNodeConfigurationGetActionInterface::class);
        $portalNodeConfigGet->method('get')->willReturn([]);
        $portalNodeConfigSet = $this->createMock(PortalNodeConfigurationSetActionInterface::class);
        $portalNodeConfigSet->expects(static::never())->method('set');

        $configService = new ConfigurationService($this->createRegistry(), $portalNodeConfigGet, $portalNodeConfigSet, []);

        static::expectException(UndefinedOptionsException::class);

        $configService->setPortalNodeConfiguration($this->createMock(PortalNodeKeyInterface::class), ['unknown' => 1]);
    }

    public function testProcessorsDecorateWritingInOrder(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeConfigGet = $this->createMock(PortalNodeConfigurationGetActionInterface::class);
        $portalNodeConfigGet->method('get')->willReturn([]);

        $configService = new ConfigurationService(
            $this->createRegistry(),
            $portalNodeConfigGet,
            $this->createExpectingSetAction($portalNodeKey, ['trace' => ['input', 'second', 'first']]),
            [$this->createTracingProcessor('first'), $this->createTracingProcessor('second')]
        );

        $configService->setPortalNodeConfiguration($portalNodeKey, ['trace' => ['input']]);
    }

    private function createRegistry(): PortalRegistryInterface
    {
        $registry = $this->createMock(PortalRegistryInterface::class);
        $registry->method('getPortal')->willReturn(new class() extends PortalContract {
            public function getConfigurationTemplate(): OptionsResolver
            {
                return parent::getConfigurationTemplate()
                    ->setDefined(['limit', 'a', 'b', 'c', 'nested', 'new', 'trace'])
                    ->setDefault('limit', 100);
            }
        });
        $registry->method('getPortalExtensions')->willReturn(new PortalExtensionCollection());

        return $registry;
    }

    private function createExpectingSetAction(
        PortalNodeKeyInterface $portalNodeKey,
        array $expectedValue
    ): PortalNodeConfigurationSetActionInterface {
        $result = $this->createMock(PortalNodeConfigurationSetActionInterface::class);
        $result->expects(static::once())
            ->method('set')
            ->willReturnCallback(static function (PortalNodeConfigurationSetPayloads $payloads) use ($portalNodeKey, $expectedValue): void {
                /** @var PortalNodeConfigurationSetPayload[] $items */
                $items = \iterable_to_array($payloads);

                static::assertCount(1, $items);
                static::assertSame($portalNodeKey, $items[0]->getPortalNodeKey());
                static::assertSame($expectedValue, $items[0]->getValue());
            });

        return $result;
    }

    private function createTracingProcessor(string $name): PortalNodeConfigurationProcessorInterface
    {
        return new class($name) implements PortalNodeConfigurationProcessorInterface {
            private string $name;

            public function __construct(string $name)
            {
                $this->name = $name;
            }

            public function read(PortalNodeKeyInterface $portalNodeKey, \Closure $read): array
            {
                $result = $read();
                $result['trace'][] = $this->name;

                return $result;
            }

            public function write(PortalNodeKeyInterface $portalNodeKey, array $payload, \Closure $write): void
            {
                $payload['trace'][] = $this->name;
                $write($payload);
            }
        };
    }
}
