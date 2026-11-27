<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Flow\MessageQueueFlow;

use Heptacom\HeptaConnect\Core\Flow\MessageQueueFlow\Message\JobMessage;
use Heptacom\HeptaConnect\Core\Flow\MessageQueueFlow\MessageHandler;
use Heptacom\HeptaConnect\Core\Job\Contract\DelegatingJobActorContract;
use Heptacom\HeptaConnect\Core\Job\JobData;
use Heptacom\HeptaConnect\Core\Job\JobDataCollection;
use Heptacom\HeptaConnect\Core\Job\Type\Emission;
use Heptacom\HeptaConnect\Core\Job\Type\Exploration;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Get\JobGetCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Get\JobGetResult;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Job\JobGetActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\JobKeyInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Flow\MessageQueueFlow\Message\JobMessage
 * @covers \Heptacom\HeptaConnect\Core\Flow\MessageQueueFlow\MessageHandler
 * @covers \Heptacom\HeptaConnect\Core\Job\JobData
 * @covers \Heptacom\HeptaConnect\Core\Job\JobDataCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Get\JobGetCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Get\JobGetResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\JobKeyCollection
 */
final class MessageHandlerTest extends TestCase
{
    private array $performed = [];

    private array $logs = [];

    public function testHandledMessageIsTheJobMessage(): void
    {
        static::assertSame(
            [JobMessage::class => ['method' => 'handleJob']],
            \iterable_to_array(MessageHandler::getHandledMessages())
        );
    }

    public function testJobsAreLoadedAndPerformedGroupedByType(): void
    {
        $emissionA = $this->createJob(Emission::class, ['a' => 1]);
        $exploration = $this->createJob(Exploration::class, null);
        $emissionB = $this->createJob(Emission::class, null);
        $message = $this->createMessage([$emissionA, $exploration, $emissionB]);

        $jobGetAction = $this->createMock(JobGetActionInterface::class);
        $jobGetAction->expects(static::once())
            ->method('get')
            ->willReturnCallback(static function (JobGetCriteria $criteria) use ($message, $emissionA, $exploration, $emissionB): iterable {
                static::assertSame($message->getJobKeys()->asArray(), $criteria->getJobKeys()->asArray());

                return [$emissionA, $exploration, $emissionB];
            });

        $this->createHandler($jobGetAction, [])->handleJob($message);

        static::assertSame([], $this->logs);
        static::assertSame([
            [Emission::class, [
                [$emissionA->getMappingComponent(), ['a' => 1], $emissionA->getJobKey()],
                [$emissionB->getMappingComponent(), null, $emissionB->getJobKey()],
            ]],
            [Exploration::class, [
                [$exploration->getMappingComponent(), null, $exploration->getJobKey()],
            ]],
        ], $this->performed);
    }

    public function testJobsLoadedBeforeTheStorageFailedAreStillPerformed(): void
    {
        $emission = $this->createJob(Emission::class, null);
        $message = $this->createMessage([$emission]);
        $exception = new \RuntimeException('Storage failed');

        $jobGetAction = $this->createMock(JobGetActionInterface::class);
        $jobGetAction->method('get')->willReturnCallback(static function () use ($emission, $exception): iterable {
            yield $emission;

            throw $exception;
        });

        $this->createHandler($jobGetAction, [])->handleJob($message);

        static::assertSame([
            ['emergency', 'Jobs can not be loaded to be processed', [
                'jobKeys' => $message->getJobKeys()->asArray(),
                'exception' => $exception,
                'code' => 1647396033,
            ]],
        ], $this->logs);
        static::assertSame([
            [Emission::class, [
                [$emission->getMappingComponent(), null, $emission->getJobKey()],
            ]],
        ], $this->performed);
    }

    public function testFailingJobTypeIsLoggedAndTheNextTypeIsPerformed(): void
    {
        $emission = $this->createJob(Emission::class, null);
        $exploration = $this->createJob(Exploration::class, null);

        $jobGetAction = $this->createMock(JobGetActionInterface::class);
        $jobGetAction->method('get')->willReturn([$emission, $exploration]);

        $this->createHandler($jobGetAction, [Emission::class])
            ->handleJob($this->createMessage([$emission, $exploration]));

        static::assertCount(1, $this->logs);
        static::assertSame('emergency', $this->logs[0][0]);
        static::assertSame('Jobs can not be processed', $this->logs[0][1]);
        static::assertSame(['type', 'exception', 'jobData', 'code'], \array_keys($this->logs[0][2]));
        static::assertSame(Emission::class, $this->logs[0][2]['type']);
        static::assertSame('Actor failed', $this->logs[0][2]['exception']->getMessage());
        static::assertSame([$emission->getJobKey()], $this->logs[0][2]['jobData']);
        static::assertSame(1647396034, $this->logs[0][2]['code']);
        static::assertSame([
            [Emission::class, [
                [$emission->getMappingComponent(), null, $emission->getJobKey()],
            ]],
            [Exploration::class, [
                [$exploration->getMappingComponent(), null, $exploration->getJobKey()],
            ]],
        ], $this->performed);
    }

    /**
     * @param string[] $failingTypes
     */
    private function createHandler(JobGetActionInterface $jobGetAction, array $failingTypes): MessageHandler
    {
        $jobActor = $this->createMock(DelegatingJobActorContract::class);
        $jobActor->method('performJobs')->willReturnCallback(
            function (string $type, JobDataCollection $jobs) use ($failingTypes): void {
                $this->performed[] = [$type, \array_map(static fn (JobData $job): array => [
                    $job->getMappingComponent(),
                    $job->getPayload(),
                    $job->getJobKey(),
                ], $jobs->asArray())];

                if (\in_array($type, $failingTypes, true)) {
                    throw new \RuntimeException('Actor failed');
                }
            }
        );

        $logger = $this->createMock(LoggerInterface::class);

        foreach (['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info'] as $level) {
            $logger->method($level)->willReturnCallback(function ($message, array $context = []) use ($level): void {
                $this->logs[] = [$level, $message, $context];
            });
        }

        return new MessageHandler($jobGetAction, $jobActor, $logger);
    }

    private function createJob(string $type, ?array $payload): JobGetResult
    {
        return new JobGetResult(
            $type,
            $this->createMock(JobKeyInterface::class),
            new MappingComponentStruct($this->createMock(PortalNodeKeyInterface::class), FooBarEntity::class, 'a'),
            $payload
        );
    }

    /**
     * @param JobGetResult[] $jobs
     */
    private function createMessage(array $jobs): JobMessage
    {
        $message = new JobMessage();
        $message->getJobKeys()->push(\array_map(static fn (JobGetResult $job): JobKeyInterface => $job->getJobKey(), $jobs));

        return $message;
    }
}
