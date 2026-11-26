<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Portal;

use Composer\Autoload\ClassLoader;
use Heptacom\HeptaConnect\Core\Portal\ComposerPortalLoader;
use Heptacom\HeptaConnect\Core\Portal\Contract\PortalFactoryContract;
use Heptacom\HeptaConnect\Core\Portal\PortalRegistry;
use Heptacom\HeptaConnect\Portal\Base\Portal\PortalExtensionCollection;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalExtension\Find\PortalExtensionFindResult;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Get\PortalNodeGetCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Get\PortalNodeGetResult;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\PortalExtension\PortalExtensionFindActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\PortalNode\PortalNodeGetActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract;
use Heptacom\HeptaConnect\Storage\Base\Exception\InvalidPortalNodeKeyException;
use Heptacom\HeptaConnect\Storage\Base\PreviewPortalNodeKey;
use HeptacomFixture\Portal\A\Portal;
use HeptacomFixture\Portal\Extension\PortalExtension;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Portal\PortalRegistry
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PackageContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\PortalExtensionCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\StorageKey\PortalNodeKeyCollection
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalExtension\Find\PortalExtensionFindResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Get\PortalNodeGetCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Get\PortalNodeGetResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Exception\InvalidPortalNodeKeyException
 * @covers \Heptacom\HeptaConnect\Storage\Base\PreviewPortalNodeKey
 */
final class PortalRegistryTest extends TestCase
{
    private ClassLoader $classLoader;

    protected function setUp(): void
    {
        parent::setUp();

        $this->classLoader = new ClassLoader();
        $this->classLoader->addPsr4('HeptacomFixture\\Portal\\A\\', __DIR__ . '/../../../test-composer-integration/portal-package/src/');
        $this->classLoader->addPsr4('HeptacomFixture\\Portal\\Extension\\', __DIR__ . '/../../../test-composer-integration/portal-package-extension/src/');
        $this->classLoader->register();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->classLoader->unregister();
    }

    public function testExtensionAvailability(): void
    {
        $portalFactory = $this->createMock(PortalFactoryContract::class);
        $portalLoader = $this->createMock(ComposerPortalLoader::class);
        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $portalNodeGetAction = $this->createMock(PortalNodeGetActionInterface::class);
        $portalExtensionFindAction = $this->createMock(PortalExtensionFindActionInterface::class);
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);

        $portalExtensionFindResult = new PortalExtensionFindResult();
        $portalExtensionFindResult->add(PortalExtension::class, true);

        $portalNodeGetAction->method('get')->willReturn([new PortalNodeGetResult($portalNodeKey, Portal::class)]);
        $storageKeyGenerator->method('serialize')->willReturn('foobar');
        $portalLoader->method('getPortalExtensions')->willReturn(new PortalExtensionCollection([new PortalExtension()]));
        $portalExtensionFindAction->method('find')->willReturn($portalExtensionFindResult);

        $portalRegistry = new PortalRegistry(
            $portalFactory,
            $portalLoader,
            $storageKeyGenerator,
            $portalNodeGetAction,
            $portalExtensionFindAction
        );

        $extensions = $portalRegistry->getPortalExtensions($portalNodeKey);
        static::assertSame(1, $extensions->count());
    }

    public function testExtensionUnavailability(): void
    {
        $portalFactory = $this->createMock(PortalFactoryContract::class);
        $portalLoader = $this->createMock(ComposerPortalLoader::class);
        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $portalNodeGetAction = $this->createMock(PortalNodeGetActionInterface::class);
        $portalExtensionFindAction = $this->createMock(PortalExtensionFindActionInterface::class);
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);

        $portalExtensionFindResult = new PortalExtensionFindResult();
        $portalExtensionFindResult->add(PortalExtension::class, false);

        $portalNodeGetAction->method('get')->willReturn([new PortalNodeGetResult($portalNodeKey, Portal::class)]);
        $storageKeyGenerator->method('serialize')->willReturn('foobar');
        $portalLoader->method('getPortalExtensions')->willReturn(new PortalExtensionCollection([new PortalExtension()]));
        $portalExtensionFindAction->method('find')->willReturn($portalExtensionFindResult);

        $portalRegistry = new PortalRegistry(
            $portalFactory,
            $portalLoader,
            $storageKeyGenerator,
            $portalNodeGetAction,
            $portalExtensionFindAction
        );

        $extensions = $portalRegistry->getPortalExtensions($portalNodeKey);
        static::assertSame(0, $extensions->count());
    }

    public function testPortalOfAPortalNodeIsInstantiatedOnce(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('withoutAlias')->willReturnSelf();
        $portal = new Portal();
        $criteria = [];

        $portalFactory = $this->createMock(PortalFactoryContract::class);
        $portalFactory->expects(static::once())
            ->method('instantiatePortal')
            ->with(Portal::class)
            ->willReturn($portal);
        $portalLoader = $this->createMock(ComposerPortalLoader::class);
        $portalLoader->method('getPortalExtensions')->willReturn(new PortalExtensionCollection());
        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $storageKeyGenerator->method('serialize')->willReturn('PortalNode:a');
        $portalNodeGetAction = $this->createMock(PortalNodeGetActionInterface::class);
        $portalNodeGetAction->expects(static::once())
            ->method('get')
            ->willReturnCallback(static function (PortalNodeGetCriteria $c) use (&$criteria, $portalNodeKey): iterable {
                $criteria[] = $c;

                return [new PortalNodeGetResult($portalNodeKey, Portal::class)];
            });

        $portalRegistry = new PortalRegistry(
            $portalFactory,
            $portalLoader,
            $storageKeyGenerator,
            $portalNodeGetAction,
            $this->createMock(PortalExtensionFindActionInterface::class)
        );

        static::assertSame($portal, $portalRegistry->getPortal($portalNodeKey));
        static::assertSame($portal, $portalRegistry->getPortal($portalNodeKey));
        static::assertCount(0, $portalRegistry->getPortalExtensions($portalNodeKey));
        static::assertCount(1, $criteria);
        static::assertSame([$portalNodeKey], $criteria[0]->getPortalNodeKeys()->asArray());
    }

    public function testPortalNodesWithoutPortalClassAreRejected(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('withoutAlias')->willReturnSelf();

        $portalFactory = $this->createMock(PortalFactoryContract::class);
        $portalFactory->expects(static::never())->method('instantiatePortal');
        $portalNodeGetAction = $this->createMock(PortalNodeGetActionInterface::class);
        $portalNodeGetAction->method('get')->willReturn([]);

        $portalRegistry = new PortalRegistry(
            $portalFactory,
            $this->createMock(ComposerPortalLoader::class),
            $this->createMock(StorageKeyGeneratorContract::class),
            $portalNodeGetAction,
            $this->createMock(PortalExtensionFindActionInterface::class)
        );

        try {
            $portalRegistry->getPortal($portalNodeKey);
        } catch (InvalidPortalNodeKeyException $exception) {
            static::assertSame($portalNodeKey, $exception->getPortalNodeKey());

            return;
        }

        static::fail('The portal node key was not rejected');
    }

    public function testPortalNodesWithAClassThatIsNoPortalAreRejected(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('withoutAlias')->willReturnSelf();

        $portalFactory = $this->createMock(PortalFactoryContract::class);
        $portalFactory->expects(static::never())->method('instantiatePortal');
        $portalNodeGetAction = $this->createMock(PortalNodeGetActionInterface::class);
        $portalNodeGetAction->method('get')->willReturn([new PortalNodeGetResult($portalNodeKey, \stdClass::class)]);

        $portalRegistry = new PortalRegistry(
            $portalFactory,
            $this->createMock(ComposerPortalLoader::class),
            $this->createMock(StorageKeyGeneratorContract::class),
            $portalNodeGetAction,
            $this->createMock(PortalExtensionFindActionInterface::class)
        );

        $this->expectException(InvalidPortalNodeKeyException::class);

        $portalRegistry->getPortal($portalNodeKey);
    }

    public function testExtensionsOfPortalNodesWithoutPortalClassAreRejected(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('withoutAlias')->willReturnSelf();

        $portalLoader = $this->createMock(ComposerPortalLoader::class);
        $portalLoader->expects(static::never())->method('getPortalExtensions');
        $portalNodeGetAction = $this->createMock(PortalNodeGetActionInterface::class);
        $portalNodeGetAction->method('get')->willReturn([]);

        $portalRegistry = new PortalRegistry(
            $this->createMock(PortalFactoryContract::class),
            $portalLoader,
            $this->createMock(StorageKeyGeneratorContract::class),
            $portalNodeGetAction,
            $this->createMock(PortalExtensionFindActionInterface::class)
        );

        try {
            $portalRegistry->getPortalExtensions($portalNodeKey);
        } catch (InvalidPortalNodeKeyException $exception) {
            static::assertSame($portalNodeKey, $exception->getPortalNodeKey());

            return;
        }

        static::fail('The portal node key was not rejected');
    }

    public function testPreviewPortalNodesNeedNoStorage(): void
    {
        $portalNodeKey = new PreviewPortalNodeKey(Portal::class);
        $portal = new Portal();
        $portalExtension = new PortalExtension();

        $portalFactory = $this->createMock(PortalFactoryContract::class);
        $portalFactory->method('instantiatePortal')->with(Portal::class)->willReturn($portal);
        $portalLoader = $this->createMock(ComposerPortalLoader::class);
        $portalLoader->expects(static::once())
            ->method('getPortalExtensions')
            ->willReturn(new PortalExtensionCollection([$portalExtension]));
        $portalNodeGetAction = $this->createMock(PortalNodeGetActionInterface::class);
        $portalNodeGetAction->expects(static::never())->method('get');
        $portalExtensionFindAction = $this->createMock(PortalExtensionFindActionInterface::class);
        $portalExtensionFindAction->expects(static::never())->method('find');

        $portalRegistry = new PortalRegistry(
            $portalFactory,
            $portalLoader,
            $this->createMock(StorageKeyGeneratorContract::class),
            $portalNodeGetAction,
            $portalExtensionFindAction
        );

        static::assertSame($portal, $portalRegistry->getPortal($portalNodeKey));
        static::assertSame([$portalExtension], $portalRegistry->getPortalExtensions($portalNodeKey)->asArray());
        static::assertSame([$portalExtension], $portalRegistry->getPortalExtensions($portalNodeKey)->asArray());
    }

    public function testActivityOfExtensionsIsOnlyLookedUpForSupportingExtensions(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('withoutAlias')->willReturnSelf();

        $portalLoader = $this->createMock(ComposerPortalLoader::class);
        $portalLoader->method('getPortalExtensions')->willReturn(new PortalExtensionCollection([new PortalExtension()]));
        $portalNodeGetAction = $this->createMock(PortalNodeGetActionInterface::class);
        $portalNodeGetAction->method('get')->willReturn([new PortalNodeGetResult($portalNodeKey, \ArrayObject::class)]);
        $portalExtensionFindAction = $this->createMock(PortalExtensionFindActionInterface::class);
        $portalExtensionFindAction->expects(static::never())->method('find');

        $portalRegistry = new PortalRegistry(
            $this->createMock(PortalFactoryContract::class),
            $portalLoader,
            $this->createMock(StorageKeyGeneratorContract::class),
            $portalNodeGetAction,
            $portalExtensionFindAction
        );

        static::assertCount(0, $portalRegistry->getPortalExtensions($portalNodeKey));
    }
}
