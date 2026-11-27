<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Job;

use Heptacom\HeptaConnect\Core\Flow\MessageQueueFlow\Message\JobMessage;
use Heptacom\HeptaConnect\Core\Job\JobCollection;
use Heptacom\HeptaConnect\Core\Job\JobDispatcher;
use Heptacom\HeptaConnect\Core\Job\Type\Emission;
use Heptacom\HeptaConnect\Core\Job\Type\Reception;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Create\JobCreatePayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Create\JobCreatePayloads;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Create\JobCreateResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Create\JobCreateResults;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Job\JobCreateActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\JobKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\RouteKeyInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Flow\MessageQueueFlow\Message\JobMessage
 * @covers \Heptacom\HeptaConnect\Core\Job\Contract\JobContract
 * @covers \Heptacom\HeptaConnect\Core\Job\JobCollection
 * @covers \Heptacom\HeptaConnect\Core\Job\JobDispatcher
 * @covers \Heptacom\HeptaConnect\Core\Job\Type\AbstractJobType
 * @covers \Heptacom\HeptaConnect\Core\Job\Type\Reception
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Create\JobCreatePayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Create\JobCreatePayloads
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Create\JobCreateResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Create\JobCreateResults
 * @covers \Heptacom\HeptaConnect\Storage\Base\JobKeyCollection
 */
final class JobDispatcherTest extends TestCase
{
    public function testJobsAreStoredAndTheirKeysDispatched(): void
    {
        $emissionMapping = new MappingComponentStruct($this->createMock(PortalNodeKeyInterface::class), FooBarEntity::class, 'a');
        $receptionMapping = new MappingComponentStruct($this->createMock(PortalNodeKeyInterface::class), FooBarEntity::class, 'b');
        $routeKey = $this->createMock(RouteKeyInterface::class);
        $entity = new FooBarEntity();
        $jobKeys = [
            $this->createMock(JobKeyInterface::class),
            $this->createMock(JobKeyInterface::class),
        ];
        $createdPayloads = [];
        $dispatchedMessages = [];

        $jobCreateAction = $this->createMock(JobCreateActionInterface::class);
        $jobCreateAction->expects(static::once())
            ->method('create')
            ->willReturnCallback(static function (JobCreatePayloads $payloads) use (&$createdPayloads, $jobKeys): JobCreateResults {
                $createdPayloads = \array_map(static fn (JobCreatePayload $payload): array => [
                    $payload->getJobType(),
                    $payload->getMapping(),
                    $payload->getJobPayload(),
                ], $payloads->asArray());

                return new JobCreateResults(\array_map(
                    static fn (JobKeyInterface $jobKey): JobCreateResult => new JobCreateResult($jobKey),
                    $jobKeys
                ));
            });

        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects(static::once())
            ->method('dispatch')
            ->willReturnCallback(static function (object $message) use (&$dispatchedMessages): Envelope {
                $dispatchedMessages[] = $message;

                return new Envelope($message);
            });

        $dispatcher = new JobDispatcher($bus, $jobCreateAction);
        $dispatcher->dispatch(new JobCollection([
            new Emission($emissionMapping),
            new Reception($receptionMapping, $routeKey, $entity),
        ]));

        static::assertSame([
            [Emission::class, $emissionMapping, null],
            [Reception::class, $receptionMapping, [
                Reception::ROUTE_KEY => $routeKey,
                Reception::ENTITY => $entity,
            ]],
        ], $createdPayloads);
        static::assertCount(1, $dispatchedMessages);
        static::assertInstanceOf(JobMessage::class, $dispatchedMessages[0]);
        static::assertSame($jobKeys, $dispatchedMessages[0]->getJobKeys()->asArray());
    }

    public function testNothingIsDispatchedWhenNoJobIsStored(): void
    {
        $jobCreateAction = $this->createMock(JobCreateActionInterface::class);
        $jobCreateAction->expects(static::once())->method('create')->willReturn(new JobCreateResults());

        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects(static::never())->method('dispatch');

        $dispatcher = new JobDispatcher($bus, $jobCreateAction);
        $dispatcher->dispatch(new JobCollection([
            new Emission(new MappingComponentStruct($this->createMock(PortalNodeKeyInterface::class), FooBarEntity::class, 'a')),
        ]));
    }
}
