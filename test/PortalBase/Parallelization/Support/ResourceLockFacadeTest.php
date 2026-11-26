<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Parallelization\Support;

use Heptacom\HeptaConnect\Portal\Base\Parallelization\Contract\ResourceLockingContract;
use Heptacom\HeptaConnect\Portal\Base\Parallelization\Exception\ResourceIsLockedException;
use Heptacom\HeptaConnect\Portal\Base\Parallelization\Support\ResourceLockFacade;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Parallelization\Exception\ResourceIsLockedException
 * @covers \Heptacom\HeptaConnect\Portal\Base\Parallelization\Support\ResourceLockFacade
 */
final class ResourceLockFacadeTest extends TestCase
{
    public function testWaitUntilChecksOnceWhenUnlocked(): void
    {
        $owner = $this->createMock(PortalNodeKeyInterface::class);
        $locking = $this->createMock(ResourceLockingContract::class);
        $locking->expects(static::once())
            ->method('isLocked')
            ->with('resource', $owner)
            ->willReturn(false);

        static::assertTrue((new ResourceLockFacade($locking))->waitUntil('resource', $owner, 2, 0));
    }

    public function testWaitUntilWaitsWithoutLimitUntilUnlocked(): void
    {
        $locking = $this->createMock(ResourceLockingContract::class);
        $locking->expects(static::exactly(3))
            ->method('isLocked')
            ->with('resource', null)
            ->willReturnOnConsecutiveCalls(true, true, false);

        static::assertTrue((new ResourceLockFacade($locking))->waitUntil('resource', null, 0, 0));
    }

    public function testWaitUntilGivesUpAfterTheIterations(): void
    {
        $locking = $this->createMock(ResourceLockingContract::class);
        $locking->expects(static::exactly(3))
            ->method('isLocked')
            ->willReturn(true);

        static::assertFalse((new ResourceLockFacade($locking))->waitUntil('resource', null, 2, 0));
    }

    public function testDoLockedRunsTheCallableBetweenLockAndRelease(): void
    {
        $owner = $this->createMock(PortalNodeKeyInterface::class);
        $calls = [];
        $locking = $this->createLockingRecorder($calls, $owner);

        (new ResourceLockFacade($locking))->doLocked(static function () use (&$calls): void {
            $calls[] = 'callable';
        }, 'resource', $owner);

        static::assertSame(['lock resource', 'callable', 'release resource'], $calls);
    }

    public function testDoLockedReleasesWhenTheCallableFails(): void
    {
        $calls = [];
        $locking = $this->createLockingRecorder($calls, null);

        try {
            (new ResourceLockFacade($locking))->doLocked(static function (): void {
                throw new \RuntimeException('Callable failed');
            }, 'resource', null);
            static::fail('The exception of the callable is expected to be thrown');
        } catch (\RuntimeException $exception) {
            static::assertSame('Callable failed', $exception->getMessage());
        }

        static::assertSame(['lock resource', 'release resource'], $calls);
    }

    public function testWaitAndDoLockedRunsTheCallableWhenUnlocked(): void
    {
        $owner = $this->createMock(PortalNodeKeyInterface::class);
        $calls = [];
        $locking = $this->createLockingRecorder($calls, $owner);
        $locking->method('isLocked')->willReturn(false);

        (new ResourceLockFacade($locking))->waitAndDoLocked(static function () use (&$calls): void {
            $calls[] = 'callable';
        }, 'resource', $owner, 1, 0);

        static::assertSame(['lock resource', 'callable', 'release resource'], $calls);
    }

    public function testWaitAndDoLockedThrowsWhenTheResourceStaysLocked(): void
    {
        $owner = $this->createMock(PortalNodeKeyInterface::class);
        $locking = $this->createMock(ResourceLockingContract::class);
        $locking->method('isLocked')->willReturn(true);
        $locking->expects(static::never())->method('lock');
        $locking->expects(static::never())->method('release');

        try {
            (new ResourceLockFacade($locking))->waitAndDoLocked(static function (): void {
                static::fail('The callable must not run on a locked resource');
            }, 'resource', $owner, 1, 0);
            static::fail('A locked resource is expected to throw');
        } catch (ResourceIsLockedException $exception) {
            static::assertSame('The resource "resource" is locked', $exception->getMessage());
            static::assertSame(0, $exception->getCode());
            static::assertSame('resource', $exception->getResourceKey());
            static::assertSame($owner, $exception->getOwner());
            static::assertNull($exception->getPrevious());
        }
    }

    public function testResourceIsLockedExceptionKeepsThePreviousThrowable(): void
    {
        $previous = new \RuntimeException();
        $exception = new ResourceIsLockedException('resource', null, $previous);

        static::assertSame($previous, $exception->getPrevious());
        static::assertNull($exception->getOwner());
    }

    /**
     * @param string[] $calls
     *
     * @return ResourceLockingContract&\PHPUnit\Framework\MockObject\MockObject
     */
    private function createLockingRecorder(array &$calls, ?PortalNodeKeyInterface $owner): ResourceLockingContract
    {
        $locking = $this->createMock(ResourceLockingContract::class);
        $locking->expects(static::once())
            ->method('lock')
            ->with('resource', $owner)
            ->willReturnCallback(static function (string $resourceKey) use (&$calls): void {
                $calls[] = 'lock ' . $resourceKey;
            });
        $locking->expects(static::once())
            ->method('release')
            ->with('resource', $owner)
            ->willReturnCallback(static function (string $resourceKey) use (&$calls): void {
                $calls[] = 'release ' . $resourceKey;
            });

        return $locking;
    }
}
