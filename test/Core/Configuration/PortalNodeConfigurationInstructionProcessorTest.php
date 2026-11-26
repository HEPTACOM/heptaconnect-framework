<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Configuration;

use Heptacom\HeptaConnect\Core\Bridge\PortalNode\Configuration\ClosureInstructionToken;
use Heptacom\HeptaConnect\Core\Bridge\PortalNode\Configuration\Contract\InstructionLoaderInterface;
use Heptacom\HeptaConnect\Core\Bridge\PortalNode\Configuration\Contract\InstructionTokenContract;
use Heptacom\HeptaConnect\Core\Configuration\PortalNodeConfigurationInstructionProcessor;
use Heptacom\HeptaConnect\Core\Portal\Contract\PortalRegistryInterface;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarPortal;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarPortalExtension;
use Heptacom\HeptaConnect\Core\Test\Fixture\UninstantiablePortal;
use Heptacom\HeptaConnect\Core\Test\Fixture\UninstantiablePortalExtension;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalExtensionContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\PortalExtensionCollection;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\StorageKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract;
use Heptacom\HeptaConnect\Storage\Base\Exception\UnsupportedStorageKeyException;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Bridge\PortalNode\Configuration\ClosureInstructionToken
 * @covers \Heptacom\HeptaConnect\Core\Bridge\PortalNode\Configuration\Contract\InstructionTokenContract
 * @covers \Heptacom\HeptaConnect\Core\Configuration\PortalNodeConfigurationInstructionProcessor
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PackageContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\PortalExtensionCollection
 * @covers \Heptacom\HeptaConnect\Storage\Base\Exception\UnsupportedStorageKeyException
 */
final class PortalNodeConfigurationInstructionProcessorTest extends TestCase
{
    public function testMatchPortalClassName(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $logger = $this->createMock(LoggerInterface::class);
        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $portalRegistry = $this->createMock(PortalRegistryInterface::class);
        $instructionLoader = $this->createMock(InstructionLoaderInterface::class);

        $storageKeyGenerator->method('deserialize')
            ->willReturnCallback(static function (string $s) use ($portalNodeKey) {
                if (\in_array($s, ['PortalNode:1234', 'portal-alias'], true)) {
                    return $portalNodeKey;
                }

                throw new UnsupportedStorageKeyException(PortalNodeKeyInterface::class);
            });

        $portalNodeKey->method('equals')
            ->willReturnCallback(static fn (StorageKeyInterface $s) => $s === $portalNodeKey);
        $portalNodeKey->method('withoutAlias')->willReturnSelf();
        $portalNodeKey->method('withAlias')->willReturnSelf();
        $storageKeyGenerator->method('serialize')
            ->with($portalNodeKey)
            ->willReturn('PortalNode:1234');
        $portalRegistry->method('getPortal')
            ->with($portalNodeKey)
            ->willReturn(new FooBarPortal());
        $portalRegistry->method('getPortalExtensions')
            ->with($portalNodeKey)
            ->willReturn(new PortalExtensionCollection([new FooBarPortalExtension()]));
        $instructionLoader->method('loadInstructions')->willReturn([
            new ClosureInstructionToken(FooBarPortal::class, static fn (\Closure $l) => \array_replace($l(), ['portal-class' => true])),
            new ClosureInstructionToken(FooBarPortalExtension::class, static fn (\Closure $l) => \array_replace($l(), ['portal-ext-class' => true])),
            new ClosureInstructionToken('PortalNode:1234', static fn (\Closure $l) => \array_replace($l(), ['key' => true])),
            new ClosureInstructionToken('portal-alias', static fn (\Closure $l) => \array_replace($l(), ['portal-alias' => true])),

            new ClosureInstructionToken(PortalContract::class, static fn (\Closure $l) => \array_replace($l(), ['portal-base-class' => true])),
            new ClosureInstructionToken(PortalExtensionContract::class, static fn (\Closure $l) => \array_replace($l(), ['portal-ext-base-class' => true])),

            new ClosureInstructionToken(UninstantiablePortal::class, static fn (\Closure $l) => \array_replace($l(), ['wrong-portal-class' => true])),
            new ClosureInstructionToken(UninstantiablePortalExtension::class, static fn (\Closure $l) => \array_replace($l(), ['wrong-portal-ext-class' => true])),
            new ClosureInstructionToken(LoggerInterface::class, static fn (\Closure $l) => \array_replace($l(), ['wrong-interface' => true])),
            new ClosureInstructionToken('PortalNode:abcd', static fn (\Closure $l) => \array_replace($l(), ['wrong-key' => true])),
            new ClosureInstructionToken('foo-bar', static fn (\Closure $l) => \array_replace($l(), ['wrong-portal-alias' => true])),
        ]);

        $processor = new PortalNodeConfigurationInstructionProcessor(
            $logger,
            $storageKeyGenerator,
            $portalRegistry,
            [$instructionLoader]
        );

        static::assertSame([
            'portal-class' => true,
            'portal-ext-class' => true,
            'key' => true,
            'portal-alias' => true,
            'portal-base-class' => true,
            'portal-ext-base-class' => true,
        ], $processor->read($portalNodeKey, static fn () => []));
    }

    public function testMatchSerializedPortalNodeKeyWithAndWithoutAlias(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $withoutAlias = $this->createMock(PortalNodeKeyInterface::class);
        $withAlias = $this->createMock(PortalNodeKeyInterface::class);
        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $portalRegistry = $this->createMock(PortalRegistryInterface::class);
        $instructionLoader = $this->createMock(InstructionLoaderInterface::class);

        $portalNodeKey->method('withoutAlias')->willReturn($withoutAlias);
        $portalNodeKey->method('withAlias')->willReturn($withAlias);
        $storageKeyGenerator->method('deserialize')
            ->willThrowException(new UnsupportedStorageKeyException(PortalNodeKeyInterface::class));
        $storageKeyGenerator->method('serialize')
            ->willReturnCallback(static fn (StorageKeyInterface $key): string => $key === $withoutAlias ? 'PortalNode:1234' : 'portal-alias');
        $portalRegistry->method('getPortal')->willReturn(new FooBarPortal());
        $portalRegistry->method('getPortalExtensions')->willReturn(new PortalExtensionCollection());
        $instructionLoader->method('loadInstructions')->willReturn([
            new ClosureInstructionToken(LoggerInterface::class, static fn (\Closure $l) => \array_replace($l(), ['wrong-interface' => true])),
            new ClosureInstructionToken('foo-bar', static fn (\Closure $l) => \array_replace($l(), ['wrong-portal-alias' => true])),
            new ClosureInstructionToken('PortalNode:1234', static fn (\Closure $l) => \array_replace($l(), ['key' => true])),
            new ClosureInstructionToken('portal-alias', static fn (\Closure $l) => \array_replace($l(), ['portal-alias' => true])),
            new ClosureInstructionToken(FooBarPortal::class, static fn (\Closure $l) => \array_replace($l(), ['portal-class' => true])),
        ]);

        $processor = new PortalNodeConfigurationInstructionProcessor(
            $this->createMock(LoggerInterface::class),
            $storageKeyGenerator,
            $portalRegistry,
            [$instructionLoader]
        );

        static::assertSame([
            'key' => true,
            'portal-alias' => true,
            'portal-class' => true,
        ], $processor->read($portalNodeKey, static fn () => []));
    }

    public function testInstructionsAreAppliedInOrderAroundTheReadConfiguration(): void
    {
        $instructionLoader = $this->createMock(InstructionLoaderInterface::class);
        $instructionLoader->method('loadInstructions')->willReturn([
            new ClosureInstructionToken(FooBarPortal::class, static fn (\Closure $l) => \array_merge($l(), ['first'])),
            new class(FooBarPortal::class) extends InstructionTokenContract {
            },
            new ClosureInstructionToken(FooBarPortal::class, static fn (\Closure $l) => \array_merge($l(), ['second'])),
        ]);

        $processor = new PortalNodeConfigurationInstructionProcessor(
            $this->createMock(LoggerInterface::class),
            $this->createMock(StorageKeyGeneratorContract::class),
            $this->createFooBarPortalRegistry(),
            [$instructionLoader]
        );

        static::assertSame(['read', 'first', 'second'], $processor->read(
            $this->createMock(PortalNodeKeyInterface::class),
            static fn () => ['read']
        ));
    }

    public function testInstructionsAreLoadedOnce(): void
    {
        $instructionLoader = $this->createMock(InstructionLoaderInterface::class);
        $instructionLoader->expects(static::once())->method('loadInstructions')->willReturn([
            new ClosureInstructionToken(FooBarPortal::class, static fn (\Closure $l) => \array_merge($l(), ['instruction'])),
        ]);

        $processor = new PortalNodeConfigurationInstructionProcessor(
            $this->createMock(LoggerInterface::class),
            $this->createMock(StorageKeyGeneratorContract::class),
            $this->createFooBarPortalRegistry(),
            [$instructionLoader]
        );
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);

        static::assertSame(['instruction'], $processor->read($portalNodeKey, static fn () => []));
        static::assertSame(['instruction'], $processor->read($portalNodeKey, static fn () => []));
    }

    public function testFailingInstructionLoaderIsLoggedAndSkipped(): void
    {
        $exception = new \RuntimeException('Loading failed');
        $failingLoader = $this->createMock(InstructionLoaderInterface::class);
        $failingLoader->method('loadInstructions')->willThrowException($exception);
        $firstLoader = $this->createMock(InstructionLoaderInterface::class);
        $firstLoader->method('loadInstructions')->willReturn([
            new ClosureInstructionToken(FooBarPortal::class, static fn (\Closure $l) => \array_merge($l(), ['first'])),
        ]);
        $lastLoader = $this->createMock(InstructionLoaderInterface::class);
        $lastLoader->method('loadInstructions')->willReturn([
            new ClosureInstructionToken(FooBarPortal::class, static fn (\Closure $l) => \array_merge($l(), ['last'])),
        ]);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('critical')
            ->with('Failed loading instructions', [
                'class' => \get_class($failingLoader),
                'exception' => $exception,
                'code' => 1647826121,
            ]);

        $processor = new PortalNodeConfigurationInstructionProcessor(
            $logger,
            $this->createMock(StorageKeyGeneratorContract::class),
            $this->createFooBarPortalRegistry(),
            [$firstLoader, $failingLoader, $lastLoader]
        );

        static::assertSame(['first', 'last'], $processor->read(
            $this->createMock(PortalNodeKeyInterface::class),
            static fn () => []
        ));
    }

    public function testWritePassesThePayloadOn(): void
    {
        $processor = new PortalNodeConfigurationInstructionProcessor(
            $this->createMock(LoggerInterface::class),
            $this->createMock(StorageKeyGeneratorContract::class),
            $this->createMock(PortalRegistryInterface::class),
            []
        );
        $written = null;

        $processor->write(
            $this->createMock(PortalNodeKeyInterface::class),
            ['limit' => 10],
            static function (array $payload) use (&$written): void {
                $written = $payload;
            }
        );

        static::assertSame(['limit' => 10], $written);
    }

    private function createFooBarPortalRegistry(): PortalRegistryInterface
    {
        $result = $this->createMock(PortalRegistryInterface::class);
        $result->method('getPortal')->willReturn(new FooBarPortal());
        $result->method('getPortalExtensions')->willReturn(new PortalExtensionCollection());

        return $result;
    }
}
