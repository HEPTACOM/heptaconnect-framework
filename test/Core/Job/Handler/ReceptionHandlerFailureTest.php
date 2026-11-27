<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Job\Handler;

use Heptacom\HeptaConnect\Core\Job\Handler\ReceptionHandler;
use Heptacom\HeptaConnect\Core\Job\JobData;
use Heptacom\HeptaConnect\Core\Job\JobDataCollection;
use Heptacom\HeptaConnect\Core\Job\Type\Reception;
use Heptacom\HeptaConnect\Core\Reception\Contract\ReceiveServiceInterface;
use Heptacom\HeptaConnect\Core\Reception\Support\FailedReceptionAttachable;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappedDatasetEntityCollection;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\StorageKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\Support\Contract\DeepObjectIteratorContract;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Map\IdentityMapResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Fail\JobFailPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Fail\JobFailResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Finish\JobFinishPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Finish\JobFinishResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartResult;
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
use Heptacom\HeptaConnect\Storage\Base\JobKeyCollection;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\FlockStore;

/**
 * @covers \Heptacom\HeptaConnect\Core\Job\Handler\ReceptionHandler
 * @covers \Heptacom\HeptaConnect\Core\Job\JobData
 * @covers \Heptacom\HeptaConnect\Core\Job\JobDataCollection
 * @covers \Heptacom\HeptaConnect\Core\Reception\Support\FailedReceptionAttachable
 * @covers \Heptacom\HeptaConnect\Dataset\Base\AttachmentCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\DatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\Contract\MappingComponentStructContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappedDatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct
 * @covers \Heptacom\HeptaConnect\Portal\Base\Support\Contract\DeepObjectIteratorContract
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
 * @covers \Heptacom\HeptaConnect\Storage\Base\JobKeyCollection
 * @covers \Heptacom\HeptaConnect\Storage\Base\RouteKeyCollection
 */
final class ReceptionHandlerFailureTest extends TestCase
{
    /**
     * @var JobFailPayload[]
     */
    private array $failed = [];

    /**
     * @var JobFinishPayload[]
     */
    private array $finished = [];

    /**
     * @var array<string, JobKeyInterface>
     */
    private array $jobKeys = [];

    public function testTheJobOfAnEntityMarkedAsFailedFailsAndTheOthersFinish(): void
    {
        $failure = new \RuntimeException('The entity is broken.', 42);

        $this->receive(['broken', 'received'], static function (FooBarEntity $entity) use ($failure): void {
            if ($entity->getPrimaryKey() === 'broken') {
                $entity->attach(FailedReceptionAttachable::fromThrowable($failure));
            }
        });

        static::assertCount(1, $this->failed);
        static::assertSame([$this->jobKeys['broken']], $this->failed[0]->getJobKeys()->asArray());
        static::assertSame('The entity is broken.' . \PHP_EOL . 'Code: 42', $this->failed[0]->getMessage());
        static::assertCount(1, $this->finished);
        static::assertSame([$this->jobKeys['received']], $this->finished[0]->getJobKeys()->asArray());
    }

    public function testTheJobsOfEntitiesWithTheSameFailureFailTogether(): void
    {
        $failure = new \RuntimeException('The receiver is broken.');

        $this->receive(['first', 'second'], static function (FooBarEntity $entity) use ($failure): void {
            $entity->attach(FailedReceptionAttachable::fromThrowable($failure));
        });

        static::assertCount(1, $this->failed);
        static::assertSame([$this->jobKeys['first'], $this->jobKeys['second']], $this->failed[0]->getJobKeys()->asArray());
        static::assertSame('The receiver is broken.' . \PHP_EOL . 'Code: 0', $this->failed[0]->getMessage());
        static::assertSame([], $this->finished);
    }

    public function testTheJobsOfEntitiesWithEqualFailuresFailTogether(): void
    {
        $this->receive(['first', 'second'], static function (FooBarEntity $entity): void {
            $entity->attach(FailedReceptionAttachable::fromThrowable(new \RuntimeException('API rate limit exceeded', 429)));
        });

        static::assertCount(1, $this->failed);
        static::assertSame([$this->jobKeys['first'], $this->jobKeys['second']], $this->failed[0]->getJobKeys()->asArray());
        static::assertSame('API rate limit exceeded' . \PHP_EOL . 'Code: 429', $this->failed[0]->getMessage());
        static::assertSame([], $this->finished);
    }

    public function testTheJobsOfEntitiesWithDifferentFailuresFailSeparately(): void
    {
        $this->receive(['first', 'second', 'third'], static function (FooBarEntity $entity): void {
            if ($entity->getPrimaryKey() === 'first') {
                $entity->attach(new FailedReceptionAttachable('The first is broken.', 1));
            }

            if ($entity->getPrimaryKey() === 'second') {
                $entity->attach(new FailedReceptionAttachable('The second is broken.', 'E2'));
            }
        });

        static::assertCount(2, $this->failed);
        static::assertSame([$this->jobKeys['first']], $this->failed[0]->getJobKeys()->asArray());
        static::assertSame('The first is broken.' . \PHP_EOL . 'Code: 1', $this->failed[0]->getMessage());
        static::assertSame([$this->jobKeys['second']], $this->failed[1]->getJobKeys()->asArray());
        static::assertSame('The second is broken.' . \PHP_EOL . 'Code: E2', $this->failed[1]->getMessage());
        static::assertCount(1, $this->finished);
        static::assertSame([$this->jobKeys['third']], $this->finished[0]->getJobKeys()->asArray());
    }

    public function testTheJobsFinishWhenNoEntityIsMarkedAsFailed(): void
    {
        $this->receive(['first', 'second'], static function (): void {
        });

        static::assertSame([], $this->failed);
        static::assertCount(1, $this->finished);
        static::assertSame([$this->jobKeys['first'], $this->jobKeys['second']], $this->finished[0]->getJobKeys()->asArray());
    }

    public function testTheJobsFailWhenTheReceptionThrows(): void
    {
        $this->receive(['first', 'second'], static function (): void {
            throw new \RuntimeException('The reception is broken.');
        });

        static::assertCount(1, $this->failed);
        static::assertSame([$this->jobKeys['first'], $this->jobKeys['second']], $this->failed[0]->getJobKeys()->asArray());
        static::assertSame([], $this->finished);
    }

    /**
     * Handles a reception job for every given external ID, on one route, while the reception does to each entity what
     * the given callable does.
     *
     * @param string[] $externalIds
     */
    private function receive(array $externalIds, callable $receiveEntity): void
    {
        $sourcePortalNodeKey = $this->createPortalNodeKey();
        $targetPortalNodeKey = $this->createPortalNodeKey();
        $routeKey = $this->createMock(RouteKeyInterface::class);
        $routeKey->method('equals')->willReturnCallback(
            static fn (StorageKeyInterface $other): bool => $other === $routeKey
        );
        $keys = ['route' => $routeKey, 'source' => $sourcePortalNodeKey, 'target' => $targetPortalNodeKey];

        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $storageKeyGenerator->method('serialize')->willReturnCallback(
            static fn (StorageKeyInterface $key): string => (string) \array_search($key, $keys, true)
        );
        $storageKeyGenerator->method('deserialize')->willReturnCallback(
            static fn (string $key): StorageKeyInterface => $keys[$key]
        );

        $routeGetAction = $this->createMock(RouteGetActionInterface::class);
        $routeGetAction->method('get')->willReturn([new RouteGetResult(
            $routeKey,
            $sourcePortalNodeKey,
            $targetPortalNodeKey,
            FooBarEntity::class,
            [RouteCapability::RECEPTION]
        )]);

        $receiveService = $this->createMock(ReceiveServiceInterface::class);
        $receiveService->method('receive')->willReturnCallback(static function (iterable $entities) use ($receiveEntity): void {
            foreach ($entities as $entity) {
                $receiveEntity($entity);
            }
        });

        $identityMapAction = $this->createMock(IdentityMapActionInterface::class);
        $identityMapAction->method('map')->willReturn(new IdentityMapResult(new MappedDatasetEntityCollection()));
        $jobStartAction = $this->createMock(JobStartActionInterface::class);
        $jobStartAction->method('start')->willReturn(new JobStartResult(new JobKeyCollection(), new JobKeyCollection()));
        $jobFinishAction = $this->createMock(JobFinishActionInterface::class);
        $jobFinishAction->method('finish')->willReturnCallback(function (JobFinishPayload $payload): JobFinishResult {
            $this->finished[] = $payload;

            return new JobFinishResult($payload->getJobKeys(), new JobKeyCollection());
        });
        $jobFailAction = $this->createMock(JobFailActionInterface::class);
        $jobFailAction->method('fail')->willReturnCallback(function (JobFailPayload $payload): JobFailResult {
            $this->failed[] = $payload;

            return new JobFailResult($payload->getJobKeys(), new JobKeyCollection());
        });

        $jobs = new JobDataCollection();

        foreach ($externalIds as $externalId) {
            $entity = new FooBarEntity();
            $entity->setPrimaryKey($externalId);
            $this->jobKeys[$externalId] = $this->createMock(JobKeyInterface::class);
            $jobs->push([new JobData(
                new MappingComponentStruct($sourcePortalNodeKey, FooBarEntity::class, $externalId),
                [Reception::ROUTE_KEY => $routeKey, Reception::ENTITY => $entity],
                $this->jobKeys[$externalId]
            )]);
        }

        (new ReceptionHandler(
            new LockFactory(new FlockStore()),
            $storageKeyGenerator,
            $receiveService,
            new DeepObjectIteratorContract(),
            $routeGetAction,
            $this->createMock(LoggerInterface::class),
            $jobStartAction,
            $jobFinishAction,
            $identityMapAction,
            $this->createMock(IdentityReflectActionInterface::class),
            $jobFailAction
        ))->triggerReception($jobs);
    }

    private function createPortalNodeKey(): PortalNodeKeyInterface
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('withoutAlias')->willReturnSelf();

        return $portalNodeKey;
    }
}
