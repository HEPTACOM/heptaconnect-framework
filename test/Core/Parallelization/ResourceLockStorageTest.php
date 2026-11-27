<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Parallelization;

use Heptacom\HeptaConnect\Core\Parallelization\ResourceLockStorage;
use Heptacom\HeptaConnect\Portal\Base\Parallelization\Exception\ResourceIsLockedException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Lock\Exception\LockConflictedException;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\LockInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Parallelization\ResourceLockStorage
 * @covers \Heptacom\HeptaConnect\Portal\Base\Parallelization\Exception\ResourceIsLockedException
 */
final class ResourceLockStorageTest extends TestCase
{
    public function testCreateAcquiresANonReleasingLock(): void
    {
        $lock = $this->createMock(LockInterface::class);
        $lock->expects(static::once())->method('acquire')->willReturn(true);

        (new ResourceLockStorage($this->createLockFactory($lock, 300.0, false)))->create('resource');
    }

    /**
     * @dataProvider provideFailingAcquisitions
     */
    public function testCreateFailsWhenTheLockIsNotAcquired(bool $throws): void
    {
        $lock = $this->createMock(LockInterface::class);

        if ($throws) {
            $lock->method('acquire')->willThrowException(new LockConflictedException());
        } else {
            $lock->method('acquire')->willReturn(false);
        }

        $this->expectException(ResourceIsLockedException::class);
        $this->expectExceptionMessage('The resource "resource" is locked');

        (new ResourceLockStorage($this->createLockFactory($lock, 300.0, false)))->create('resource');
    }

    public static function provideFailingAcquisitions(): iterable
    {
        yield 'not acquired' => [false];
        yield 'acquisition failed' => [true];
    }

    public function testHasChecksTheNonReleasingLock(): void
    {
        $lock = $this->createMock(LockInterface::class);
        $lock->expects(static::once())->method('isAcquired')->willReturn(true);

        static::assertTrue((new ResourceLockStorage($this->createLockFactory($lock, 300.0, false)))->has('resource'));
    }

    public function testDeleteReleasesTheLock(): void
    {
        $lock = $this->createMock(LockInterface::class);
        $lock->expects(static::once())->method('release');

        $lockFactory = $this->createMock(LockFactory::class);
        $lockFactory->expects(static::once())->method('createLock')->with('resource')->willReturn($lock);

        (new ResourceLockStorage($lockFactory))->delete('resource');
    }

    private function createLockFactory(LockInterface $lock, float $ttl, bool $autoRelease): LockFactory
    {
        $lockFactory = $this->createMock(LockFactory::class);
        $lockFactory->expects(static::once())
            ->method('createLock')
            ->with('resource', $ttl, $autoRelease)
            ->willReturn($lock);

        return $lockFactory;
    }
}
