<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Job\Handler;

use Heptacom\HeptaConnect\Core\Exploration\Contract\ExploreServiceInterface;
use Heptacom\HeptaConnect\Core\Exploration\Exception\NoExplorerForEntityTypesException;
use Heptacom\HeptaConnect\Core\Job\Handler\ExplorationHandler;
use Heptacom\HeptaConnect\Core\Job\JobData;
use Heptacom\HeptaConnect\Core\Job\JobDataCollection;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\FirstEntity;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Fail\JobFailPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Fail\JobFailResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Finish\JobFinishPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Finish\JobFinishResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartResult;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Job\JobFailActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Job\JobFinishActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Job\JobStartActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\JobKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract;
use Heptacom\HeptaConnect\Storage\Base\JobKeyCollection;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Exploration\Exception\NoExplorerForEntityTypesException
 * @covers \Heptacom\HeptaConnect\Core\Job\Handler\ExplorationHandler
 * @covers \Heptacom\HeptaConnect\Core\Job\JobData
 * @covers \Heptacom\HeptaConnect\Core\Job\JobDataCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Fail\JobFailPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Fail\JobFailResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Finish\JobFinishPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Finish\JobFinishResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\JobKeyCollection
 */
final class ExplorationHandlerTest extends TestCase
{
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

    private PortalNodeKeyInterface $portalNode;

    private PortalNodeKeyInterface $samePortalNode;

    private PortalNodeKeyInterface $otherPortalNode;

    private int $errorReporting;

    protected function setUp(): void
    {
        parent::setUp();

        // reading the types of a portal node must not raise a notice, which PHP 7.4 hides by default
        $this->errorReporting = \error_reporting(\E_ALL);
        $this->portalNode = $this->createMock(PortalNodeKeyInterface::class);
        $this->samePortalNode = $this->createMock(PortalNodeKeyInterface::class);
        $this->otherPortalNode = $this->createMock(PortalNodeKeyInterface::class);
    }

    protected function tearDown(): void
    {
        \error_reporting($this->errorReporting);

        parent::tearDown();
    }

    public function testJobsOfOnePortalNodeAreExploredTogetherAndFinished(): void
    {
        $jobA = $this->createJob($this->portalNode, FooBarEntity::class);
        $jobB = $this->createJob($this->samePortalNode, FirstEntity::class);

        $this->createHandler(null)->triggerExplorations(new JobDataCollection([$jobA, $jobB]));

        static::assertSame([], $this->logs);
        static::assertSame([
            ['start', [$jobA->getJobKey(), $jobB->getJobKey()], null],
            ['explore', $this->samePortalNode, [FooBarEntity::class, FirstEntity::class]],
            ['finish', [$jobA->getJobKey(), $jobB->getJobKey()], null],
        ], $this->calls);
    }

    public function testJobsThatAreAlreadyStartedAreExploredAgainAndLogged(): void
    {
        $this->startedBefore = true;
        $job = $this->createJob($this->portalNode, FooBarEntity::class);

        $this->createHandler(null)->triggerExplorations(new JobDataCollection([$job]));

        static::assertSame([
            ['notice', 'Jobs that are already started are run again', [
                'code' => 1795775833,
                'jobKeys' => [$job->getJobKey()],
            ]],
        ], $this->logs);
        static::assertSame([
            ['start', [$job->getJobKey()], null],
            ['explore', $this->portalNode, [FooBarEntity::class]],
            ['finish', [$job->getJobKey()], null],
        ], $this->calls);
    }

    public function testAFailingStartStopsOnlyItsPortalNode(): void
    {
        $jobA = $this->createJob($this->portalNode, FooBarEntity::class);
        $jobB = $this->createJob($this->otherPortalNode, FirstEntity::class);
        $this->throwingStartJobKeys = [$jobA->getJobKey()];

        $this->createHandler(null)->triggerExplorations(new JobDataCollection([$jobA, $jobB]));

        static::assertCount(1, $this->logs);
        static::assertSame('error', $this->logs[0][0]);
        static::assertSame('Handling of the jobs stopped, so they may stay started: Start failed', $this->logs[0][1]);
        static::assertSame(1795776019, $this->logs[0][2]['code']);
        static::assertSame([$jobA->getJobKey()], $this->logs[0][2]['jobKeys']);
        static::assertSame(4321, $this->logs[0][2]['exception']->getCode());
        static::assertSame([
            ['start', [$jobA->getJobKey()], null],
            ['start', [$jobB->getJobKey()], null],
            ['explore', $this->otherPortalNode, [FirstEntity::class]],
            ['finish', [$jobB->getJobKey()], null],
        ], $this->calls);
    }

    public function testAFailingLoggerLeavesTheJobsFailedAndTheNextPortalNodeIsExplored(): void
    {
        $jobA = $this->createJob($this->portalNode, FooBarEntity::class);
        $jobB = $this->createJob($this->otherPortalNode, FirstEntity::class);
        $this->throwingLogger = true;

        $this->createHandler($this->portalNode)->triggerExplorations(new JobDataCollection([$jobA, $jobB]));

        static::assertSame([
            ['start', [$jobA->getJobKey()], null],
            ['explore', $this->portalNode, [FooBarEntity::class]],
            ['fail', [$jobA->getJobKey()], 'Explorer failed' . \PHP_EOL . 'Code: 1234'],
            ['start', [$jobB->getJobKey()], null],
            ['explore', $this->otherPortalNode, [FirstEntity::class]],
            ['finish', [$jobB->getJobKey()], null],
        ], $this->calls);
        static::assertSame(['error', 'error'], \array_column($this->logs, 0));
    }

    public function testFailedExplorationFailsTheJobs(): void
    {
        $jobA = $this->createJob($this->portalNode, FooBarEntity::class);
        $jobB = $this->createJob($this->portalNode, FirstEntity::class);

        $this->createHandler($this->portalNode)->triggerExplorations(new JobDataCollection([$jobA, $jobB]));

        static::assertSame([
            ['error', 'Explorer failed', [
                'code' => 1686752879,
                'jobKeys' => [$jobA->getJobKey(), $jobB->getJobKey()],
            ]],
        ], $this->logs);
        static::assertSame([
            ['start', [$jobA->getJobKey(), $jobB->getJobKey()], null],
            ['explore', $this->portalNode, [FooBarEntity::class, FirstEntity::class]],
            ['fail', [$jobA->getJobKey(), $jobB->getJobKey()], 'Explorer failed' . \PHP_EOL . 'Code: 1234'],
        ], $this->calls);
    }

    public function testJobsOfEveryPortalNodeAreExploredSeparately(): void
    {
        $jobA = $this->createJob($this->portalNode, FooBarEntity::class);
        $jobB = $this->createJob($this->otherPortalNode, FirstEntity::class);
        $jobC = $this->createJob($this->portalNode, FirstEntity::class);

        $this->createHandler(null)->triggerExplorations(new JobDataCollection([$jobA, $jobB, $jobC]));

        static::assertSame([], $this->logs);
        static::assertSame([
            ['start', [$jobA->getJobKey(), $jobC->getJobKey()], null],
            ['explore', $this->portalNode, [FooBarEntity::class, FirstEntity::class]],
            ['finish', [$jobA->getJobKey(), $jobC->getJobKey()], null],
            ['start', [$jobB->getJobKey()], null],
            ['explore', $this->otherPortalNode, [FirstEntity::class]],
            ['finish', [$jobB->getJobKey()], null],
        ], $this->calls);
    }

    public function testFailedExplorationOfOnePortalNodeDoesNotStopTheNextOne(): void
    {
        $jobA = $this->createJob($this->portalNode, FooBarEntity::class);
        $jobB = $this->createJob($this->otherPortalNode, FirstEntity::class);

        $this->createHandler($this->portalNode)->triggerExplorations(new JobDataCollection([$jobA, $jobB]));

        static::assertSame([
            ['error', 'Explorer failed', [
                'code' => 1686752879,
                'jobKeys' => [$jobA->getJobKey()],
            ]],
        ], $this->logs);
        static::assertSame([
            ['start', [$jobA->getJobKey()], null],
            ['explore', $this->portalNode, [FooBarEntity::class]],
            ['fail', [$jobA->getJobKey()], 'Explorer failed' . \PHP_EOL . 'Code: 1234'],
            ['start', [$jobB->getJobKey()], null],
            ['explore', $this->otherPortalNode, [FirstEntity::class]],
            ['finish', [$jobB->getJobKey()], null],
        ], $this->calls);
    }

    public function testOnlyTheJobsOfTypesWithoutExplorerFail(): void
    {
        $jobA = $this->createJob($this->portalNode, FooBarEntity::class);
        $jobB = $this->createJob($this->portalNode, FirstEntity::class);
        $jobC = $this->createJob($this->portalNode, FooBarEntity::class);
        $message = 'The portal node has no explorer for the entity types ' . FooBarEntity::class;

        $this->createHandler(null, [FooBarEntity::class])->triggerExplorations(new JobDataCollection([$jobA, $jobB, $jobC]));

        static::assertSame([
            ['error', $message, [
                'code' => 1686752879,
                'jobKeys' => [$jobA->getJobKey(), $jobC->getJobKey()],
            ]],
        ], $this->logs);
        static::assertSame([
            ['start', [$jobA->getJobKey(), $jobB->getJobKey(), $jobC->getJobKey()], null],
            ['explore', $this->portalNode, [FooBarEntity::class, FirstEntity::class, FooBarEntity::class]],
            ['fail', [$jobA->getJobKey(), $jobC->getJobKey()], $message . \PHP_EOL . 'Code: 1795775343'],
            ['finish', [$jobB->getJobKey()], null],
        ], $this->calls);
    }

    public function testNothingFinishesWhenNoTypeHasAnExplorerAndTheNextPortalNodeIsExplored(): void
    {
        $job = $this->createJob($this->portalNode, FooBarEntity::class);
        $otherJob = $this->createJob($this->otherPortalNode, FirstEntity::class);

        $this->createHandler(null, [FooBarEntity::class])->triggerExplorations(new JobDataCollection([$job, $otherJob]));

        static::assertSame([
            ['start', [$job->getJobKey()], null],
            ['explore', $this->portalNode, [FooBarEntity::class]],
            ['fail', [$job->getJobKey()], 'The portal node has no explorer for the entity types ' . FooBarEntity::class . \PHP_EOL . 'Code: 1795775343'],
            ['start', [$otherJob->getJobKey()], null],
            ['explore', $this->otherPortalNode, [FirstEntity::class]],
            ['finish', [$otherJob->getJobKey()], null],
        ], $this->calls);
    }

    /**
     * @param string[] $typesWithoutExplorer
     */
    private function createHandler(?PortalNodeKeyInterface $failingPortalNode, array $typesWithoutExplorer = []): ExplorationHandler
    {
        $exploreService = $this->createMock(ExploreServiceInterface::class);
        $exploreService->method('explore')->willReturnCallback(
            function (PortalNodeKeyInterface $portalNodeKey, ?array $dataTypes) use ($failingPortalNode, $typesWithoutExplorer): void {
                $this->calls[] = ['explore', $portalNodeKey, $dataTypes];

                if ($portalNodeKey === $failingPortalNode) {
                    throw new \RuntimeException('Explorer failed', 1234);
                }

                $unexploredTypes = \array_values(\array_intersect($typesWithoutExplorer, $dataTypes ?? []));

                if ($unexploredTypes !== []) {
                    throw new NoExplorerForEntityTypesException($portalNodeKey, $unexploredTypes, 1795775343);
                }
            }
        );

        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $storageKeyGenerator->method('serialize')->willReturnCallback(
            fn (PortalNodeKeyInterface $portalNodeKey): string => $portalNodeKey === $this->otherPortalNode ? 'other-portal-node' : 'portal-node'
        );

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

        $logger = $this->createMock(LoggerInterface::class);

        foreach (['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info'] as $level) {
            $logger->method($level)->willReturnCallback(function ($message, array $context = []) use ($level): void {
                $this->logs[] = [$level, $message, $context];

                if ($this->throwingLogger) {
                    throw new \RuntimeException('Logger failed');
                }
            });
        }

        return new ExplorationHandler(
            $exploreService,
            $storageKeyGenerator,
            $jobStartAction,
            $jobFinishAction,
            $jobFailAction,
            $logger
        );
    }

    private function createJob(PortalNodeKeyInterface $portalNodeKey, string $entityType): JobData
    {
        return new JobData(
            new MappingComponentStruct($portalNodeKey, $entityType, $entityType . '_NO_ID'),
            null,
            $this->createMock(JobKeyInterface::class)
        );
    }
}
