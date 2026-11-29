<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Job\Handler;

use Heptacom\HeptaConnect\Core\Emission\Contract\EmitServiceInterface;
use Heptacom\HeptaConnect\Core\Emission\Exception\NoEmitterForPortalNodesException;
use Heptacom\HeptaConnect\Core\Job\Handler\EmissionHandler;
use Heptacom\HeptaConnect\Core\Job\JobData;
use Heptacom\HeptaConnect\Core\Job\JobDataCollection;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct;
use Heptacom\HeptaConnect\Portal\Base\Mapping\TypedMappingComponentCollection;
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
use Heptacom\HeptaConnect\Storage\Base\JobKeyCollection;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Emission\Exception\NoEmitterForPortalNodesException
 * @covers \Heptacom\HeptaConnect\Core\Job\Handler\EmissionHandler
 * @covers \Heptacom\HeptaConnect\Core\Job\JobData
 * @covers \Heptacom\HeptaConnect\Core\Job\JobDataCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\TypedMappingComponentCollection
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Fail\JobFailPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Fail\JobFailResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Finish\JobFinishPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Finish\JobFinishResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\JobKeyCollection
 */
final class EmissionHandlerTest extends TestCase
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

    public function testJobsAreEmittedInChunksPerEntityTypeAndFinished(): void
    {
        $fooBarJobs = $this->createJobs(FooBarEntity::class, 11);
        $firstJobs = $this->createJobs(FirstEntity::class, 1);
        $jobs = new JobDataCollection(\array_merge(\array_slice($fooBarJobs, 0, 5), $firstJobs, \array_slice($fooBarJobs, 5)));

        $this->createHandler([])->triggerEmission($jobs);

        static::assertSame([], $this->logs);
        static::assertSame([
            ['start', $this->getJobKeys(\array_slice($fooBarJobs, 0, 10)), null],
            ['emit', FooBarEntity::class, $this->getMappings(\array_slice($fooBarJobs, 0, 10))],
            ['finish', $this->getJobKeys(\array_slice($fooBarJobs, 0, 10)), null],
            ['start', $this->getJobKeys(\array_slice($fooBarJobs, 10)), null],
            ['emit', FooBarEntity::class, $this->getMappings(\array_slice($fooBarJobs, 10))],
            ['finish', $this->getJobKeys(\array_slice($fooBarJobs, 10)), null],
            ['start', $this->getJobKeys($firstJobs), null],
            ['emit', FirstEntity::class, $this->getMappings($firstJobs)],
            ['finish', $this->getJobKeys($firstJobs), null],
        ], $this->calls);
    }

    public function testJobsThatAreAlreadyStartedAreEmittedAgainAndLogged(): void
    {
        $this->startedBefore = true;
        $jobs = $this->createJobs(FooBarEntity::class, 2);

        $this->createHandler([])->triggerEmission(new JobDataCollection($jobs));

        static::assertSame([
            ['notice', 'Jobs that are already started are run again', [
                'code' => 1795775834,
                'jobKeys' => $this->getJobKeys($jobs),
            ]],
        ], $this->logs);
        static::assertSame([
            ['start', $this->getJobKeys($jobs), null],
            ['emit', FooBarEntity::class, $this->getMappings($jobs)],
            ['finish', $this->getJobKeys($jobs), null],
        ], $this->calls);
    }

    public function testAFailingStartStopsOnlyItsChunk(): void
    {
        $jobs = $this->createJobs(FooBarEntity::class, 12);
        $firstChunk = \array_slice($jobs, 0, 10);
        $secondChunk = \array_slice($jobs, 10);
        $this->throwingStartJobKeys = [$jobs[0]->getJobKey()];

        $this->createHandler([])->triggerEmission(new JobDataCollection($jobs));

        static::assertCount(1, $this->logs);
        static::assertSame('Handling of the jobs stopped, so they may stay started: Start failed', $this->logs[0][1]);
        static::assertSame(1795776020, $this->logs[0][2]['code']);
        static::assertSame($this->getJobKeys($firstChunk), $this->logs[0][2]['jobKeys']);
        static::assertSame(4321, $this->logs[0][2]['exception']->getCode());
        static::assertSame([
            ['start', $this->getJobKeys($firstChunk), null],
            ['start', $this->getJobKeys($secondChunk), null],
            ['emit', FooBarEntity::class, $this->getMappings($secondChunk)],
            ['finish', $this->getJobKeys($secondChunk), null],
        ], $this->calls);
    }

    public function testAFailingLoggerLeavesTheChunkFailedAndTheNextChunkIsEmitted(): void
    {
        $jobs = $this->createJobs(FooBarEntity::class, 12);
        $firstChunk = \array_slice($jobs, 0, 10);
        $secondChunk = \array_slice($jobs, 10);
        $this->throwingLogger = true;

        $this->createHandler([$firstChunk[0]->getMappingComponent()->getExternalId()])
            ->triggerEmission(new JobDataCollection($jobs));

        static::assertSame([
            ['start', $this->getJobKeys($firstChunk), null],
            ['emit', FooBarEntity::class, $this->getMappings($firstChunk)],
            ['fail', $this->getJobKeys($firstChunk), 'Emitter failed' . \PHP_EOL . 'Code: 1234'],
            ['start', $this->getJobKeys($secondChunk), null],
            ['emit', FooBarEntity::class, $this->getMappings($secondChunk)],
            ['finish', $this->getJobKeys($secondChunk), null],
        ], $this->calls);
        static::assertSame(['error', 'error'], \array_column($this->logs, 0));
    }

    public function testFailedEmissionFailsTheChunkAndContinuesWithTheNextChunk(): void
    {
        $jobs = $this->createJobs(FooBarEntity::class, 12);
        $firstChunk = \array_slice($jobs, 0, 10);
        $secondChunk = \array_slice($jobs, 10);

        $this->createHandler([$firstChunk[3]->getMappingComponent()->getExternalId()])
            ->triggerEmission(new JobDataCollection($jobs));

        static::assertSame([
            ['error', 'Emitter failed', [
                'code' => 1686752874,
                'jobKeys' => $this->getJobKeys($firstChunk),
            ]],
        ], $this->logs);
        static::assertSame([
            ['start', $this->getJobKeys($firstChunk), null],
            ['emit', FooBarEntity::class, $this->getMappings($firstChunk)],
            ['fail', $this->getJobKeys($firstChunk), 'Emitter failed' . \PHP_EOL . 'Code: 1234'],
            ['start', $this->getJobKeys($secondChunk), null],
            ['emit', FooBarEntity::class, $this->getMappings($secondChunk)],
            ['finish', $this->getJobKeys($secondChunk), null],
        ], $this->calls);
    }

    public function testOnlyTheJobsOfPortalNodesWithoutEmitterFail(): void
    {
        $jobsA = $this->createJobs(FooBarEntity::class, 2);
        $jobsB = $this->createJobs(FooBarEntity::class, 2);
        $jobs = [$jobsA[0], $jobsB[0], $jobsA[1], $jobsB[1]];
        $message = '1 portal nodes have no emitter for the entity type ' . FooBarEntity::class;

        $this->createHandler([], [$jobsA[0]->getMappingComponent()->getPortalNodeKey()])
            ->triggerEmission(new JobDataCollection($jobs));

        static::assertSame([
            ['error', $message, [
                'code' => 1686752874,
                'jobKeys' => $this->getJobKeys($jobsA),
            ]],
        ], $this->logs);
        static::assertSame([
            ['start', $this->getJobKeys($jobs), null],
            ['emit', FooBarEntity::class, $this->getMappings($jobs)],
            ['fail', $this->getJobKeys($jobsA), $message . \PHP_EOL . 'Code: 1795775344'],
            ['finish', $this->getJobKeys($jobsB), null],
        ], $this->calls);
    }

    public function testNothingFinishesWhenNoPortalNodeHasAnEmitterAndTheNextChunkIsEmitted(): void
    {
        $jobs = $this->createJobs(FooBarEntity::class, 12);
        $firstChunk = \array_slice($jobs, 0, 10);
        $secondChunk = \array_slice($jobs, 10);
        $message = '1 portal nodes have no emitter for the entity type ' . FooBarEntity::class . \PHP_EOL . 'Code: 1795775344';

        $this->createHandler([], [$jobs[0]->getMappingComponent()->getPortalNodeKey()])
            ->triggerEmission(new JobDataCollection($jobs));

        static::assertSame([
            ['start', $this->getJobKeys($firstChunk), null],
            ['emit', FooBarEntity::class, $this->getMappings($firstChunk)],
            ['fail', $this->getJobKeys($firstChunk), $message],
            ['start', $this->getJobKeys($secondChunk), null],
            ['emit', FooBarEntity::class, $this->getMappings($secondChunk)],
            ['fail', $this->getJobKeys($secondChunk), $message],
        ], $this->calls);
    }

    /**
     * @param string[]                 $failingExternalIds
     * @param PortalNodeKeyInterface[] $portalNodesWithoutEmitter
     */
    private function createHandler(array $failingExternalIds, array $portalNodesWithoutEmitter = []): EmissionHandler
    {
        $emitService = $this->createMock(EmitServiceInterface::class);
        $emitService->method('emit')->willReturnCallback(
            function (TypedMappingComponentCollection $mappings) use ($failingExternalIds, $portalNodesWithoutEmitter): void {
                $this->calls[] = ['emit', $mappings->getType(), $mappings->asArray()];

                foreach ($mappings as $mapping) {
                    if (\in_array($mapping->getExternalId(), $failingExternalIds, true)) {
                        throw new \RuntimeException('Emitter failed', 1234);
                    }
                }

                if ($portalNodesWithoutEmitter !== []) {
                    throw new NoEmitterForPortalNodesException($mappings->getType(), $portalNodesWithoutEmitter, 1795775344);
                }
            }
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

        return new EmissionHandler($emitService, $jobStartAction, $jobFinishAction, $jobFailAction, $logger);
    }

    /**
     * @return JobData[]
     */
    private function createJobs(string $entityType, int $count): array
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('equals')->willReturnCallback(
            static fn (PortalNodeKeyInterface $other): bool => $other === $portalNodeKey
        );
        $result = [];

        for ($index = 0; $index < $count; ++$index) {
            $result[] = new JobData(
                new MappingComponentStruct($portalNodeKey, $entityType, $entityType . '-' . $index),
                null,
                $this->createMock(JobKeyInterface::class)
            );
        }

        return $result;
    }

    /**
     * @param JobData[] $jobs
     *
     * @return JobKeyInterface[]
     */
    private function getJobKeys(array $jobs): array
    {
        return \array_map(static fn (JobData $job): JobKeyInterface => $job->getJobKey(), $jobs);
    }

    /**
     * @param JobData[] $jobs
     */
    private function getMappings(array $jobs): array
    {
        return \array_map(static fn (JobData $job) => $job->getMappingComponent(), $jobs);
    }
}
