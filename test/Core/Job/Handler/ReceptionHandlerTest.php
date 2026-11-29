<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Job\Handler;

use Heptacom\HeptaConnect\Core\Job\Exception\ReceptionJobHandlingException;
use Heptacom\HeptaConnect\Core\Job\Handler\ReceptionHandler;
use Heptacom\HeptaConnect\Core\Job\JobData;
use Heptacom\HeptaConnect\Core\Job\JobDataCollection;
use Heptacom\HeptaConnect\Core\Job\Type\Reception;
use Heptacom\HeptaConnect\Core\Reception\Contract\ReceiveServiceInterface;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection;
use Heptacom\HeptaConnect\Portal\Base\Mapping\Contract\MappingInterface;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappedDatasetEntityCollection;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappedDatasetEntityStruct;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\StorageKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\Support\Contract\DeepObjectIteratorContract;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Map\IdentityMapPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Map\IdentityMapResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Reflect\IdentityReflectPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Fail\JobFailPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Fail\JobFailResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Finish\JobFinishPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Finish\JobFinishResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Get\RouteGetCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Get\RouteGetResult;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Identity\IdentityMapActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Identity\IdentityReflectActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Job\JobFailActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Job\JobFinishActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Job\JobStartActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Route\RouteGetActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\JobKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\RouteKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract;
use Heptacom\HeptaConnect\Storage\Base\Enum\RouteCapability;
use Heptacom\HeptaConnect\Storage\Base\Exception\UnsupportedStorageKeyException;
use Heptacom\HeptaConnect\Storage\Base\JobKeyCollection;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\LockInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Job\Exception\ReceptionJobHandlingException
 * @covers \Heptacom\HeptaConnect\Core\Job\Handler\ReceptionHandler
 * @covers \Heptacom\HeptaConnect\Core\Job\JobData
 * @covers \Heptacom\HeptaConnect\Core\Job\JobDataCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\AttachmentCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\DatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappedDatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappedDatasetEntityStruct
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Map\IdentityMapPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Map\IdentityMapResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Reflect\IdentityReflectPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Fail\JobFailPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Fail\JobFailResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Finish\JobFinishPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Finish\JobFinishResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Route\Get\RouteGetCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Route\Get\RouteGetResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Exception\UnsupportedStorageKeyException
 * @covers \Heptacom\HeptaConnect\Storage\Base\JobKeyCollection
 * @covers \Heptacom\HeptaConnect\Storage\Base\RouteKeyCollection
 */
final class ReceptionHandlerTest extends TestCase
{
    private const LOCK_PREFIX = 'ca9137ba5ec646078043b96030a00e70_';

    private array $calls = [];

    private array $logs = [];

    /**
     * Whether the storage reports every job as already started.
     */
    private bool $startedBefore = false;

    /**
     * Job keys whose start fails in the storage.
     *
     * @var JobKeyInterface[]
     */
    private array $throwingStartJobKeys = [];

    private bool $throwingLogger = false;

    private bool $throwingFail = false;

    /**
     * Pairs of serialized name and storage key, as one name can belong to several equal keys.
     */
    private array $keys = [];

    /**
     * Pairs of storage keys, that are equal to each other.
     */
    private array $equalKeys = [];

    /**
     * @var array<string, StorageKeyInterface|null>
     */
    private array $deserializeOverrides = [];

    /**
     * @var string[]
     */
    private array $unacquirableLocks = [];

    /**
     * @var RouteGetResult[]
     */
    private array $routes = [];

    /**
     * @var string[]
     */
    private array $failingPrimaryKeys = [];

    private PortalNodeKeyInterface $source;

    private PortalNodeKeyInterface $otherSource;

    private PortalNodeKeyInterface $target;

    private PortalNodeKeyInterface $otherTarget;

    private int $errorReporting;

    protected function setUp(): void
    {
        parent::setUp();

        // reading a missing payload or route entry must not raise a notice, which PHP 7.4 hides by default
        $this->errorReporting = \error_reporting(\E_ALL);

        $this->source = $this->createPortalNodeKey('source');
        $this->otherSource = $this->createPortalNodeKey('source-2');
        $this->target = $this->createPortalNodeKey('target');
        $this->otherTarget = $this->createPortalNodeKey('target-2');
    }

    protected function tearDown(): void
    {
        \error_reporting($this->errorReporting);

        parent::tearDown();
    }

    public function testValidJobsAreGroupedLockedReceivedAndFinished(): void
    {
        $route = $this->createRouteKey('route-1');
        $sameRoute = $this->createRouteKey('route-1');
        $otherRoute = $this->createRouteKey('route-2');
        $this->makeEqual($route, $sameRoute);

        $this->routes = [
            $this->createRoute($route, $this->source, $this->target),
            $this->createRoute($otherRoute, $this->source, $this->otherTarget),
        ];

        $entityA = $this->createEntity('a');
        $entityB = $this->createEntity('b');
        $entityA2 = $this->createEntity('a');
        $entityC = $this->createEntity('c');
        $jobA = $this->createJob($route, $entityA, 'a');
        $jobB = $this->createJob($sameRoute, $entityB, 'b');
        $jobA2 = $this->createJob($route, $entityA2, 'a');
        $jobC = $this->createJob($otherRoute, $entityC, 'c');

        $this->createHandler()->triggerReception(new JobDataCollection([$jobA, $jobB, $jobA2, $jobC]));

        $jobKeys = [$jobA->getJobKey(), $jobA2->getJobKey(), $jobB->getJobKey()];
        $entities = [$entityA, $entityA2, $entityB];

        static::assertSame([], $this->logs);
        static::assertSame([
            ['routes', [$route, $otherRoute]],
            ['lock', $this->lockName('source', 'target', 'a')],
            ['lock', $this->lockName('source', 'target', 'b')],
            ['lock', $this->lockName('source', 'target-2', 'c')],
            ['map', $this->source, $entities],
            ['reflect', $this->target, $entities],
            ['start', $jobKeys, null],
            ['receive', $this->target, FooBarEntity::class, $entities],
            ['finish', $jobKeys, null],
            ['map', $this->source, [$entityC]],
            ['reflect', $this->otherTarget, [$entityC]],
            ['start', [$jobC->getJobKey()], null],
            ['receive', $this->otherTarget, FooBarEntity::class, [$entityC]],
            ['finish', [$jobC->getJobKey()], null],
            ['release', $this->lockName('source', 'target', 'a')],
            ['release', $this->lockName('source', 'target', 'b')],
            ['release', $this->lockName('source', 'target-2', 'c')],
        ], $this->calls);
    }

    /**
     * @dataProvider provideInvalidJobs
     */
    public function testInvalidJobIsLoggedAndSkipped(string $case, int $expectedCode): void
    {
        $route = $this->createRouteKey('route-1');
        $this->routes = [$this->createRoute($route, $this->source, $this->target)];

        $invalidJob = $this->createInvalidJob($case);
        $entity = $this->createEntity('a');
        $validJob = $this->createJob($route, $entity, 'a');

        $this->createHandler()->triggerReception(new JobDataCollection([$invalidJob, $validJob]));

        static::assertCount(1, $this->logs);
        static::assertSame('critical', $this->logs[0][0]);
        static::assertSame('Reception job preparation failed', $this->logs[0][1]);
        static::assertSame(['code', 'exception'], \array_keys($this->logs[0][2]));
        static::assertSame($expectedCode, $this->logs[0][2]['code']);

        $exception = $this->logs[0][2]['exception'];

        if ($exception instanceof ReceptionJobHandlingException) {
            static::assertSame($invalidJob, $exception->getJobData());
            static::assertSame('Reception job could not be processed', $exception->getMessage());
            static::assertSame($expectedCode, $exception->getCode());
        } else {
            static::assertInstanceOf(UnsupportedStorageKeyException::class, $exception);
        }

        static::assertSame('routes', $this->calls[0][0]);
        static::assertContains($route, $this->calls[0][1]);
        static::assertSame([
            ['lock', $this->lockName('source', 'target', 'a')],
            ['map', $this->source, [$entity]],
            ['reflect', $this->target, [$entity]],
            ['start', [$validJob->getJobKey()], null],
            ['receive', $this->target, FooBarEntity::class, [$entity]],
            ['finish', [$validJob->getJobKey()], null],
            ['release', $this->lockName('source', 'target', 'a')],
        ], \array_slice($this->calls, 1));
    }

    public static function provideInvalidJobs(): iterable
    {
        yield 'no payload' => ['no payload', 1636503503];
        yield 'no route key' => ['no route key', 1636503503];
        yield 'no entity' => ['no entity', 1636503504];
        yield 'unknown route' => ['unknown route', 1636503505];
        yield 'route without reception' => ['route without reception', 1636503506];
        yield 'other entity type' => ['other entity type', 1636503507];
        yield 'other external id' => ['other external id', 1636503508];
        yield 'unsupported storage key' => ['unsupported storage key', 0];
    }

    public function testJobsThatAreAlreadyStartedAreReceivedAgainAndLogged(): void
    {
        $this->startedBefore = true;
        $route = $this->createRouteKey('route-1');
        $this->routes = [$this->createRoute($route, $this->source, $this->target)];
        $entity = $this->createEntity('a');
        $job = $this->createJob($route, $entity, 'a');

        $this->createHandler()->triggerReception(new JobDataCollection([$job]));

        static::assertSame([[
            'notice',
            'Jobs that are already started are run again',
            ['code' => 1795775835, 'jobKeys' => [$job->getJobKey()]],
        ]], $this->logs);
        static::assertSame([
            ['routes', [$route]],
            ['lock', $this->lockName('source', 'target', 'a')],
            ['map', $this->source, [$entity]],
            ['reflect', $this->target, [$entity]],
            ['start', [$job->getJobKey()], null],
            ['receive', $this->target, FooBarEntity::class, [$entity]],
            ['finish', [$job->getJobKey()], null],
            ['release', $this->lockName('source', 'target', 'a')],
        ], $this->calls);
    }

    public function testAFailingStartStopsOnlyItsGroup(): void
    {
        $route = $this->createRouteKey('route-1');
        $otherRoute = $this->createRouteKey('route-2');
        $this->routes = [
            $this->createRoute($route, $this->source, $this->target),
            $this->createRoute($otherRoute, $this->source, $this->otherTarget),
        ];
        $entityA = $this->createEntity('a');
        $entityC = $this->createEntity('c');
        $jobA = $this->createJob($route, $entityA, 'a');
        $jobC = $this->createJob($otherRoute, $entityC, 'c');
        $this->throwingStartJobKeys = [$jobA->getJobKey()];

        $this->createHandler()->triggerReception(new JobDataCollection([$jobA, $jobC]));

        static::assertCount(1, $this->logs);
        static::assertSame('Handling of the jobs stopped, so they may stay started: Start failed', $this->logs[0][1]);
        static::assertSame(1795776021, $this->logs[0][2]['code']);
        static::assertSame([$jobA->getJobKey()], $this->logs[0][2]['jobKeys']);
        static::assertSame([
            ['routes', [$route, $otherRoute]],
            ['lock', $this->lockName('source', 'target', 'a')],
            ['lock', $this->lockName('source', 'target-2', 'c')],
            ['map', $this->source, [$entityA]],
            ['reflect', $this->target, [$entityA]],
            ['start', [$jobA->getJobKey()], null],
            ['map', $this->source, [$entityC]],
            ['reflect', $this->otherTarget, [$entityC]],
            ['start', [$jobC->getJobKey()], null],
            ['receive', $this->otherTarget, FooBarEntity::class, [$entityC]],
            ['finish', [$jobC->getJobKey()], null],
            ['release', $this->lockName('source', 'target', 'a')],
            ['release', $this->lockName('source', 'target-2', 'c')],
        ], $this->calls);
    }

    public function testAFailingFailOfLockedJobsIsLoggedAndTheOtherGroupsAreReceived(): void
    {
        $route = $this->createRouteKey('route-1');
        $this->routes = [$this->createRoute($route, $this->source, $this->target)];
        $this->unacquirableLocks = [$this->lockName('source', 'target', 'a')];
        $this->throwingFail = true;
        $entityA = $this->createEntity('a');
        $entityB = $this->createEntity('b');
        $jobA = $this->createJob($route, $entityA, 'a');
        $jobB = $this->createJob($route, $entityB, 'b');

        $this->createHandler()->triggerReception(new JobDataCollection([$jobA, $jobB]));

        static::assertCount(1, $this->logs);
        static::assertSame('Handling of the jobs stopped, so they may stay started: Fail failed', $this->logs[0][1]);
        static::assertSame([$jobA->getJobKey()], $this->logs[0][2]['jobKeys']);
        static::assertSame([
            ['routes', [$route]],
            ['lock', $this->lockName('source', 'target', 'a')],
            ['fail', [$jobA->getJobKey()], 'Another process receives the same entity at the same time'],
            ['lock', $this->lockName('source', 'target', 'b')],
            ['map', $this->source, [$entityB]],
            ['reflect', $this->target, [$entityB]],
            ['start', [$jobB->getJobKey()], null],
            ['receive', $this->target, FooBarEntity::class, [$entityB]],
            ['finish', [$jobB->getJobKey()], null],
            ['release', $this->lockName('source', 'target', 'b')],
        ], $this->calls);
    }

    public function testGroupWithLockHeldElsewhereIsFailed(): void
    {
        $route = $this->createRouteKey('route-1');
        $this->routes = [$this->createRoute($route, $this->source, $this->target)];
        $this->unacquirableLocks = [$this->lockName('source', 'target', 'a')];

        $entityA = $this->createEntity('a');
        $entityB = $this->createEntity('b');
        $entityC = $this->createEntity('c');
        $jobA = $this->createJob($route, $entityA, 'a');
        $jobB = $this->createJob($route, $entityB, 'b');
        $jobC = $this->createJob($route, $entityC, 'c');

        $this->createHandler()->triggerReception(new JobDataCollection([$jobA, $jobB, $jobC]));

        $jobKeys = [$jobB->getJobKey(), $jobC->getJobKey()];

        static::assertSame([[
            'error',
            'Reception job failed, as another process receives the same entity',
            ['code' => 1795722768, 'jobKeys' => [$jobA->getJobKey()]],
        ]], $this->logs);
        static::assertSame([
            ['routes', [$route]],
            ['lock', $this->lockName('source', 'target', 'a')],
            ['fail', [$jobA->getJobKey()], 'Another process receives the same entity at the same time'],
            ['lock', $this->lockName('source', 'target', 'b')],
            ['lock', $this->lockName('source', 'target', 'c')],
            ['map', $this->source, [$entityB, $entityC]],
            ['reflect', $this->target, [$entityB, $entityC]],
            ['start', $jobKeys, null],
            ['receive', $this->target, FooBarEntity::class, [$entityB, $entityC]],
            ['finish', $jobKeys, null],
            ['release', $this->lockName('source', 'target', 'b')],
            ['release', $this->lockName('source', 'target', 'c')],
        ], $this->calls);
    }

    public function testFailedReceptionFailsTheJobsAndContinuesWithTheNextGroup(): void
    {
        $route = $this->createRouteKey('route-1');
        $otherRoute = $this->createRouteKey('route-2');
        $this->routes = [
            $this->createRoute($route, $this->source, $this->target),
            $this->createRoute($otherRoute, $this->otherSource, $this->target),
        ];
        $this->failingPrimaryKeys = ['a'];

        $entityA = $this->createEntity('a');
        $entityB = $this->createEntity('b');
        $jobA = $this->createJob($route, $entityA, 'a');
        $jobB = $this->createJob($otherRoute, $entityB, 'b');

        $this->createHandler()->triggerReception(new JobDataCollection([$jobA, $jobB]));

        static::assertSame([
            ['error', 'Receiver failed', [
                'code' => 1686752889,
                'jobKeys' => [$jobA->getJobKey()],
            ]],
        ], $this->logs);
        static::assertSame([
            ['routes', [$route, $otherRoute]],
            ['lock', $this->lockName('source', 'target', 'a')],
            ['lock', $this->lockName('source-2', 'target', 'b')],
            ['map', $this->source, [$entityA]],
            ['reflect', $this->target, [$entityA]],
            ['start', [$jobA->getJobKey()], null],
            ['receive', $this->target, FooBarEntity::class, [$entityA]],
            ['fail', [$jobA->getJobKey()], 'Receiver failed' . \PHP_EOL . 'Code: 1234'],
            ['map', $this->otherSource, [$entityB]],
            ['reflect', $this->target, [$entityB]],
            ['start', [$jobB->getJobKey()], null],
            ['receive', $this->target, FooBarEntity::class, [$entityB]],
            ['finish', [$jobB->getJobKey()], null],
            ['release', $this->lockName('source', 'target', 'a')],
            ['release', $this->lockName('source-2', 'target', 'b')],
        ], $this->calls);
    }

    public function testGroupWithSourceThatIsNoPortalNodeIsSkipped(): void
    {
        $route = $this->createRouteKey('route-1');
        $otherRoute = $this->createRouteKey('route-2');
        $this->routes = [
            $this->createRoute($route, $this->source, $this->target),
            $this->createRoute($otherRoute, $this->otherSource, $this->target),
        ];
        $this->deserializeOverrides['source'] = $this->createMock(RouteKeyInterface::class);

        $entityA = $this->createEntity('a');
        $entityB = $this->createEntity('b');
        $jobA = $this->createJob($route, $entityA, 'a');
        $jobB = $this->createJob($otherRoute, $entityB, 'b');

        $this->createHandler()->triggerReception(new JobDataCollection([$jobA, $jobB]));

        static::assertSame([], $this->logs);
        static::assertSame([
            ['routes', [$route, $otherRoute]],
            ['lock', $this->lockName('source', 'target', 'a')],
            ['lock', $this->lockName('source-2', 'target', 'b')],
            ['map', $this->otherSource, [$entityB]],
            ['reflect', $this->target, [$entityB]],
            ['start', [$jobB->getJobKey()], null],
            ['receive', $this->target, FooBarEntity::class, [$entityB]],
            ['finish', [$jobB->getJobKey()], null],
            ['release', $this->lockName('source', 'target', 'a')],
            ['release', $this->lockName('source-2', 'target', 'b')],
        ], $this->calls);
    }

    public function testGroupWithTargetThatIsNoPortalNodeIsSkipped(): void
    {
        $route = $this->createRouteKey('route-1');
        $otherRoute = $this->createRouteKey('route-2');
        $this->routes = [
            $this->createRoute($route, $this->source, $this->target),
            $this->createRoute($otherRoute, $this->source, $this->otherTarget),
        ];
        $this->deserializeOverrides['target'] = $this->createMock(RouteKeyInterface::class);

        $entityA = $this->createEntity('a');
        $entityB = $this->createEntity('b');
        $jobA = $this->createJob($route, $entityA, 'a');
        $jobB = $this->createJob($otherRoute, $entityB, 'b');

        $this->createHandler()->triggerReception(new JobDataCollection([$jobA, $jobB]));

        static::assertSame([], $this->logs);
        static::assertSame([
            ['routes', [$route, $otherRoute]],
            ['lock', $this->lockName('source', 'target', 'a')],
            ['lock', $this->lockName('source', 'target-2', 'b')],
            ['map', $this->source, [$entityB]],
            ['reflect', $this->otherTarget, [$entityB]],
            ['start', [$jobB->getJobKey()], null],
            ['receive', $this->otherTarget, FooBarEntity::class, [$entityB]],
            ['finish', [$jobB->getJobKey()], null],
            ['release', $this->lockName('source', 'target', 'a')],
            ['release', $this->lockName('source', 'target-2', 'b')],
        ], $this->calls);
    }

    public function testLocksAreReleasedWhenTheStorageFails(): void
    {
        $route = $this->createRouteKey('route-1');
        $this->routes = [$this->createRoute($route, $this->source, $this->target)];
        $this->deserializeOverrides['source'] = null;

        $jobA = $this->createJob($route, $this->createEntity('a'), 'a');

        try {
            $this->createHandler()->triggerReception(new JobDataCollection([$jobA]));
            static::fail('The storage key exception is expected to be thrown');
        } catch (UnsupportedStorageKeyException $exception) {
        }

        static::assertSame([
            ['routes', [$route]],
            ['lock', $this->lockName('source', 'target', 'a')],
            ['release', $this->lockName('source', 'target', 'a')],
        ], $this->calls);
    }

    private function createHandler(): ReceptionHandler
    {
        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $storageKeyGenerator->method('serialize')->willReturnCallback(function (StorageKeyInterface $key): string {
            foreach ($this->keys as [$name, $knownKey]) {
                if ($knownKey === $key) {
                    return $name;
                }
            }

            throw new UnsupportedStorageKeyException(\get_class($key));
        });
        $storageKeyGenerator->method('deserialize')->willReturnCallback(function (string $name): StorageKeyInterface {
            if (\array_key_exists($name, $this->deserializeOverrides)) {
                $override = $this->deserializeOverrides[$name];

                if ($override instanceof StorageKeyInterface) {
                    return $override;
                }

                throw new UnsupportedStorageKeyException(StorageKeyInterface::class);
            }

            foreach ($this->keys as [$knownName, $key]) {
                if ($knownName === $name) {
                    return $key;
                }
            }

            throw new UnsupportedStorageKeyException(StorageKeyInterface::class);
        });

        $lockFactory = $this->createMock(LockFactory::class);
        $lockFactory->method('createLock')->willReturnCallback(function (string $name): LockInterface {
            $this->calls[] = ['lock', $name];

            $lock = $this->createMock(LockInterface::class);
            $lock->method('acquire')->willReturn(!\in_array($name, $this->unacquirableLocks, true));
            $lock->method('isAcquired')->willReturn(true);
            $lock->method('release')->willReturnCallback(function () use ($name): void {
                $this->calls[] = ['release', $name];
            });

            return $lock;
        });

        $receiveService = $this->createMock(ReceiveServiceInterface::class);
        $receiveService->method('receive')->willReturnCallback(
            function (TypedDatasetEntityCollection $entities, PortalNodeKeyInterface $portalNodeKey): void {
                $this->calls[] = ['receive', $portalNodeKey, $entities->getType(), $entities->asArray()];

                foreach ($entities as $entity) {
                    if (\in_array($entity->getPrimaryKey(), $this->failingPrimaryKeys, true)) {
                        throw new \RuntimeException('Receiver failed', 1234);
                    }
                }
            }
        );

        $objectIterator = $this->createMock(DeepObjectIteratorContract::class);
        $objectIterator->method('iterate')->willReturnArgument(0);

        $routeGetAction = $this->createMock(RouteGetActionInterface::class);
        $routeGetAction->method('get')->willReturnCallback(function (RouteGetCriteria $criteria): iterable {
            $this->calls[] = ['routes', $criteria->getRouteKeys()->asArray()];

            return $this->routes;
        });

        $logger = $this->createMock(LoggerInterface::class);

        foreach (['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info'] as $level) {
            $logger->method($level)->willReturnCallback(function ($message, array $context = []) use ($level): void {
                $this->logs[] = [$level, $message, $context];

                if ($this->throwingLogger) {
                    throw new \RuntimeException('Logger failed');
                }
            });
        }

        $jobStartAction = $this->createMock(JobStartActionInterface::class);
        $jobStartAction->method('start')->willReturnCallback(function (JobStartPayload $payload): JobStartResult {
            $this->calls[] = ['start', $payload->getJobKeys()->asArray(), $payload->getMessage()];

            foreach ($payload->getJobKeys() as $jobKey) {
                if (\in_array($jobKey, $this->throwingStartJobKeys, true)) {
                    throw new \RuntimeException('Start failed', 4321);
                }
            }

            return $this->startedBefore
                ? new JobStartResult(new JobKeyCollection(), $payload->getJobKeys())
                : new JobStartResult($payload->getJobKeys(), new JobKeyCollection());
        });

        $jobFinishAction = $this->createMock(JobFinishActionInterface::class);
        $jobFinishAction->method('finish')->willReturnCallback(function (JobFinishPayload $payload): JobFinishResult {
            $this->calls[] = ['finish', $payload->getJobKeys()->asArray(), $payload->getMessage()];

            return new JobFinishResult($payload->getJobKeys(), new JobKeyCollection());
        });

        $jobFailAction = $this->createMock(JobFailActionInterface::class);
        $jobFailAction->method('fail')->willReturnCallback(function (JobFailPayload $payload): JobFailResult {
            $this->calls[] = ['fail', $payload->getJobKeys()->asArray(), $payload->getMessage()];

            if ($this->throwingFail) {
                throw new \RuntimeException('Fail failed', 5432);
            }

            return new JobFailResult($payload->getJobKeys(), new JobKeyCollection());
        });

        $identityMapAction = $this->createMock(IdentityMapActionInterface::class);
        $identityMapAction->method('map')->willReturnCallback(function (IdentityMapPayload $payload): IdentityMapResult {
            $entities = $payload->getEntityCollection()->asArray();
            $this->calls[] = ['map', $payload->getPortalNodeKey(), $entities];

            return new IdentityMapResult(new MappedDatasetEntityCollection(\array_map(
                fn (DatasetEntityContract $entity): MappedDatasetEntityStruct => new MappedDatasetEntityStruct(
                    $this->createMock(MappingInterface::class),
                    $entity
                ),
                $entities
            )));
        });

        $identityReflectAction = $this->createMock(IdentityReflectActionInterface::class);
        $identityReflectAction->method('reflect')->willReturnCallback(function (IdentityReflectPayload $payload): void {
            $this->calls[] = [
                'reflect',
                $payload->getPortalNodeKey(),
                \iterable_to_array($payload->getMappedDatasetEntities()->column('getDatasetEntity')),
            ];
        });

        return new ReceptionHandler(
            $lockFactory,
            $storageKeyGenerator,
            $receiveService,
            $objectIterator,
            $routeGetAction,
            $logger,
            $jobStartAction,
            $jobFinishAction,
            $identityMapAction,
            $identityReflectAction,
            $jobFailAction
        );
    }

    private function createInvalidJob(string $case): JobData
    {
        $entity = $this->createEntity('x');

        switch ($case) {
            case 'no payload':
                return $this->createJobData(null, 'x');
            case 'no route key':
                return $this->createJobData([Reception::ENTITY => $entity], 'x');
            case 'no entity':
                return $this->createJobData([Reception::ROUTE_KEY => $this->routes[0]->getRouteKey()], 'x');
            case 'unknown route':
                return $this->createJob($this->createRouteKey('route-unknown'), $entity, 'x');
            case 'route without reception':
                $route = $this->createRouteKey('route-without-reception');
                $this->routes[] = $this->createRoute($route, $this->source, $this->target, []);

                return $this->createJob($route, $entity, 'x');
            case 'other entity type':
                $otherEntity = new class() extends DatasetEntityContract {
                };
                $otherEntity->setPrimaryKey('x');

                return $this->createJob($this->routes[0]->getRouteKey(), $otherEntity, 'x');
            case 'other external id':
                return $this->createJob($this->routes[0]->getRouteKey(), $entity, 'y');
            case 'unsupported storage key':
                $route = $this->createRouteKey('route-unsupported');
                $this->routes[] = $this->createRoute(
                    $route,
                    $this->source,
                    $this->createMock(PortalNodeKeyInterface::class)
                );

                return $this->createJob($route, $entity, 'x');
        }

        throw new \LogicException('Unknown case ' . $case);
    }

    private function createJob(RouteKeyInterface $routeKey, DatasetEntityContract $entity, string $externalId): JobData
    {
        return $this->createJobData([
            Reception::ROUTE_KEY => $routeKey,
            Reception::ENTITY => $entity,
        ], $externalId);
    }

    private function createJobData(?array $payload, string $externalId): JobData
    {
        return new JobData(
            new MappingComponentStruct($this->source, FooBarEntity::class, $externalId),
            $payload,
            $this->createMock(JobKeyInterface::class)
        );
    }

    private function createEntity(string $primaryKey): FooBarEntity
    {
        $entity = new FooBarEntity();
        $entity->setPrimaryKey($primaryKey);

        return $entity;
    }

    private function createRoute(
        RouteKeyInterface $routeKey,
        PortalNodeKeyInterface $source,
        PortalNodeKeyInterface $target,
        array $capabilities = [RouteCapability::RECEPTION]
    ): RouteGetResult {
        return new RouteGetResult($routeKey, $source, $target, FooBarEntity::class, $capabilities);
    }

    private function createPortalNodeKey(string $name): PortalNodeKeyInterface
    {
        $key = $this->createMock(PortalNodeKeyInterface::class);
        $key->method('withoutAlias')->willReturnSelf();
        $this->keys[] = [$name, $key];

        return $key;
    }

    private function createRouteKey(string $name): RouteKeyInterface
    {
        $key = $this->createMock(RouteKeyInterface::class);
        $key->method('equals')->willReturnCallback(
            fn (StorageKeyInterface $other): bool => $other === $key || \in_array([$key, $other], $this->equalKeys, true)
        );
        $this->keys[] = [$name, $key];

        return $key;
    }

    private function makeEqual(RouteKeyInterface $first, RouteKeyInterface $second): void
    {
        $this->equalKeys[] = [$first, $second];
        $this->equalKeys[] = [$second, $first];
    }

    private function lockName(string $source, string $target, string $externalId): string
    {
        return self::LOCK_PREFIX . \md5(\implode('_', [$source, $target, FooBarEntity::class, $externalId]));
    }
}
