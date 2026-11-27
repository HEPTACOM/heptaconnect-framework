<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Emission;

use Heptacom\HeptaConnect\Core\Configuration\Contract\ConfigurationServiceInterface;
use Heptacom\HeptaConnect\Core\Emission\EmitContextFactory;
use Heptacom\HeptaConnect\Core\Portal\PortalStackServiceContainerFactory;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Action\IdentityError\Create\IdentityErrorCreatePayload;
use Heptacom\HeptaConnect\Storage\Base\Action\IdentityError\Create\IdentityErrorCreatePayloads;
use Heptacom\HeptaConnect\Storage\Base\Action\IdentityError\Create\IdentityErrorCreateResults;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\IdentityError\IdentityErrorCreateActionInterface;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Emission\EmitContext
 * @covers \Heptacom\HeptaConnect\Core\Emission\EmitContextFactory
 * @covers \Heptacom\HeptaConnect\Core\Portal\AbstractPortalNodeContext
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\IdentityError\Create\IdentityErrorCreatePayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\IdentityError\Create\IdentityErrorCreatePayloads
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\IdentityError\Create\IdentityErrorCreateResults
 */
final class EmitContextFactoryTest extends TestCase
{
    public function testContextIsCreatedForThePortalNodeAndIsNoDirectEmissionByDefault(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $container = $this->createMock(ContainerInterface::class);
        $factory = $this->createFactory($portalNodeKey, $container, $this->createMock(IdentityErrorCreateActionInterface::class));

        $context = $factory->createContext($portalNodeKey);

        static::assertSame($container, $context->getContainer());
        static::assertSame(['config' => true], $context->getConfig());
        static::assertFalse($context->isDirectEmission());
        static::assertTrue($factory->createContext($portalNodeKey, true)->isDirectEmission());
    }

    public function testFailuresAreStoredAsIdentityErrorOfThePortalNode(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->with(PortalNodeKeyInterface::class)->willReturn($portalNodeKey);
        $throwable = new \RuntimeException('Emission failed');
        $created = [];
        $identityErrorCreateAction = $this->createMock(IdentityErrorCreateActionInterface::class);
        $identityErrorCreateAction->expects(static::once())
            ->method('create')
            ->willReturnCallback(static function (IdentityErrorCreatePayloads $payloads) use (&$created): IdentityErrorCreateResults {
                /** @var IdentityErrorCreatePayload $payload */
                foreach ($payloads as $payload) {
                    $created[] = [
                        $payload->getMappingComponent()->getPortalNodeKey(),
                        $payload->getMappingComponent()->getEntityType(),
                        $payload->getMappingComponent()->getExternalId(),
                        $payload->getThrowable(),
                    ];
                }

                return new IdentityErrorCreateResults();
            });

        $context = $this->createFactory($portalNodeKey, $container, $identityErrorCreateAction)->createContext($portalNodeKey);
        $context->markAsFailed('a', FooBarEntity::class, $throwable);

        static::assertSame([[$portalNodeKey, FooBarEntity::class, 'a', $throwable]], $created);
    }

    private function createFactory(
        PortalNodeKeyInterface $portalNodeKey,
        ContainerInterface $container,
        IdentityErrorCreateActionInterface $identityErrorCreateAction
    ): EmitContextFactory {
        $containerFactory = $this->createMock(PortalStackServiceContainerFactory::class);
        $containerFactory->method('create')->with($portalNodeKey)->willReturn($container);
        $configurationService = $this->createMock(ConfigurationServiceInterface::class);
        $configurationService->method('getPortalNodeConfiguration')->with($portalNodeKey)->willReturn(['config' => true]);

        return new EmitContextFactory($configurationService, $containerFactory, $identityErrorCreateAction);
    }
}
