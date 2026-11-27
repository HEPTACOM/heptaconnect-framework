<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Parallelization;

use Heptacom\HeptaConnect\Core\Parallelization\Contract\ResourceLockStorageContract;
use Heptacom\HeptaConnect\Core\Parallelization\ResourceLocking;
use Heptacom\HeptaConnect\Portal\Base\Parallelization\Exception\ResourceIsLockedException;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\StorageKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract;
use Heptacom\HeptaConnect\Storage\Base\Exception\UnsupportedStorageKeyException;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Parallelization\ResourceLocking
 * @covers \Heptacom\HeptaConnect\Portal\Base\Parallelization\Exception\ResourceIsLockedException
 * @covers \Heptacom\HeptaConnect\Storage\Base\Exception\UnsupportedStorageKeyException
 */
final class ResourceLockingTest extends TestCase
{
    private array $locks = [];

    private array $calls = [];

    private StorageKeyInterface $owner;

    private StorageKeyInterface $unsupportedOwner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->createMock(PortalNodeKeyInterface::class);
        $this->unsupportedOwner = $this->createMock(PortalNodeKeyInterface::class);
    }

    public function testResourcesAreLockedPerOwner(): void
    {
        $locking = $this->createLocking();

        static::assertFalse($locking->isLocked('resource', $this->owner));
        $locking->lock('resource', $this->owner);
        static::assertTrue($locking->isLocked('resource', $this->owner));
        static::assertFalse($locking->isLocked('resource', null));

        $locking->lock('resource', null);
        static::assertTrue($locking->isLocked('resource', null));
        static::assertTrue($locking->isLocked('resource', $this->unsupportedOwner));

        static::assertSame([
            ['has', 'owner-1resource'],
            ['has', 'owner-1resource'],
            ['create', 'owner-1resource'],
            ['has', 'owner-1resource'],
            ['has', 'ownerlessresource'],
            ['has', 'ownerlessresource'],
            ['create', 'ownerlessresource'],
            ['has', 'ownerlessresource'],
            ['has', 'ownerlessresource'],
        ], $this->calls);
    }

    public function testLockedResourceCanNotBeLockedAgain(): void
    {
        $locking = $this->createLocking();
        $locking->lock('resource', $this->owner);

        try {
            $locking->lock('resource', $this->owner);
            static::fail('The resource is expected to be locked');
        } catch (ResourceIsLockedException $exception) {
            static::assertSame('owner-1resource', $exception->getResourceKey());
            static::assertSame($this->owner, $exception->getOwner());
        }

        static::assertSame(['owner-1resource'], $this->locks);
    }

    public function testOnlyLockedResourcesAreReleased(): void
    {
        $locking = $this->createLocking();
        $locking->lock('resource', $this->owner);
        $this->calls = [];

        $locking->release('other', $this->owner);
        $locking->release('resource', $this->owner);

        static::assertFalse($locking->isLocked('resource', $this->owner));
        static::assertSame([
            ['has', 'owner-1other'],
            ['has', 'owner-1resource'],
            ['delete', 'owner-1resource'],
            ['has', 'owner-1resource'],
        ], $this->calls);
    }

    private function createLocking(): ResourceLocking
    {
        $storage = $this->createMock(ResourceLockStorageContract::class);
        $storage->method('has')->willReturnCallback(function (string $key): bool {
            $this->calls[] = ['has', $key];

            return \in_array($key, $this->locks, true);
        });
        $storage->method('create')->willReturnCallback(function (string $key): void {
            $this->calls[] = ['create', $key];
            $this->locks[] = $key;
        });
        $storage->method('delete')->willReturnCallback(function (string $key): void {
            $this->calls[] = ['delete', $key];
            $this->locks = \array_values(\array_diff($this->locks, [$key]));
        });

        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $storageKeyGenerator->method('serialize')->willReturnCallback(function (StorageKeyInterface $key): string {
            if ($key === $this->owner) {
                return 'owner-1';
            }

            throw new UnsupportedStorageKeyException(\get_class($key));
        });

        return new ResourceLocking($storage, $storageKeyGenerator);
    }
}
