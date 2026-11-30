<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Portal;

use Heptacom\HeptaConnect\Core\Portal\PortalStorage;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\DenormalizerInterface;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\NormalizationRegistryContract;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\NormalizerInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Clear\PortalNodeStorageClearCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Delete\PortalNodeStorageDeleteCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Get\PortalNodeStorageGetCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Get\PortalNodeStorageGetResult;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Listing\PortalNodeStorageListCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Listing\PortalNodeStorageListResult;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Set\PortalNodeStorageSetItem;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Set\PortalNodeStorageSetPayload;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\PortalNodeStorage\PortalNodeStorageClearActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\PortalNodeStorage\PortalNodeStorageDeleteActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\PortalNodeStorage\PortalNodeStorageGetActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\PortalNodeStorage\PortalNodeStorageListActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\PortalNodeStorage\PortalNodeStorageSetActionInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Portal\PortalStorage
 * @covers \Heptacom\HeptaConnect\Dataset\Base\ScalarCollection\StringCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Clear\PortalNodeStorageClearCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Delete\PortalNodeStorageDeleteCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Get\PortalNodeStorageGetCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Listing\PortalNodeStorageListCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\PortalNodeStorageItemContract
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Set\PortalNodeStorageSetItem
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Set\PortalNodeStorageSetItems
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Set\PortalNodeStorageSetPayload
 */
final class PortalStorageTest extends TestCase
{
    private const TYPE = 'test-type';

    private PortalNodeKeyInterface $portalNodeKey;

    /**
     * @var PortalNodeStorageClearActionInterface&MockObject
     */
    private PortalNodeStorageClearActionInterface $clearAction;

    /**
     * @var PortalNodeStorageDeleteActionInterface&MockObject
     */
    private PortalNodeStorageDeleteActionInterface $deleteAction;

    /**
     * @var PortalNodeStorageGetActionInterface&MockObject
     */
    private PortalNodeStorageGetActionInterface $getAction;

    /**
     * @var PortalNodeStorageListActionInterface&MockObject
     */
    private PortalNodeStorageListActionInterface $listAction;

    /**
     * @var PortalNodeStorageSetActionInterface&MockObject
     */
    private PortalNodeStorageSetActionInterface $setAction;

    private array $errors = [];

    private array $warnings = [];

    private PortalStorage $storage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->errors = [];
        $this->warnings = [];
        $this->portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $this->clearAction = $this->createMock(PortalNodeStorageClearActionInterface::class);
        $this->deleteAction = $this->createMock(PortalNodeStorageDeleteActionInterface::class);
        $this->getAction = $this->createMock(PortalNodeStorageGetActionInterface::class);
        $this->listAction = $this->createMock(PortalNodeStorageListActionInterface::class);
        $this->setAction = $this->createMock(PortalNodeStorageSetActionInterface::class);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('error')->willReturnCallback(function ($message, array $context = []): void {
            $this->errors[] = [(string) $message, $context];
        });
        $logger->method('warning')->willReturnCallback(function ($message, array $context = []): void {
            $this->warnings[] = [(string) $message, $context];
        });

        $this->storage = new PortalStorage(
            $this->createNormalizationRegistry(),
            $this->clearAction,
            $this->deleteAction,
            $this->getAction,
            $this->listAction,
            $this->setAction,
            $logger,
            $this->portalNodeKey
        );
    }

    public function testGetReturnsTheDenormalizedValueOfTheRequestedKey(): void
    {
        $criteria = null;
        $this->getAction->expects(static::once())
            ->method('get')
            ->willReturnCallback(function (PortalNodeStorageGetCriteria $c) use (&$criteria): iterable {
                $criteria = $c;

                return [$this->createGetResult('42', 'stored')];
            });
        $this->deleteAction->expects(static::never())->method('delete');

        static::assertSame('denormalized stored', $this->storage->get(42, 'default'));
        static::assertInstanceOf(PortalNodeStorageGetCriteria::class, $criteria);
        static::assertSame($this->portalNodeKey, $criteria->getPortalNodeKey());
        static::assertSame(['42'], $criteria->getStorageKeys()->asArray());
        static::assertSame([], $this->errors);
        static::assertSame([], $this->warnings);
    }

    public function testGetReturnsTheDefaultForAMissingKey(): void
    {
        $this->getAction->method('get')->willReturn([]);
        $this->deleteAction->expects(static::never())->method('delete');

        static::assertSame('default', $this->storage->get('key', 'default'));
        static::assertSame([], $this->errors);
    }

    public function testGetDeletesAValueThatCanNotBeDenormalizedAndReturnsTheDefault(): void
    {
        $this->getAction->method('get')->willReturn([$this->createGetResult('42', 'unsupported')]);
        $criteria = $this->expectDelete();

        static::assertSame('default', $this->storage->get(42, 'default'));
        static::assertDeleteCriteria(['42'], $criteria);
        static::assertSame([], $this->errors);
        static::assertSame([
            ['Deleted a value from the portal storage, as it can not be read or is null', [
                'code' => 1795775134,
                'portalNodeKey' => $this->portalNodeKey,
                'key' => '42',
                'type' => self::TYPE,
            ]],
        ], $this->warnings);
    }

    /**
     * @dataProvider provideUnreadableValues
     */
    public function testGetLogsTheDeletionOfAnUnreadableValue(string $type, string $value, array $errorCodes): void
    {
        $this->getAction->method('get')->willReturn([
            new PortalNodeStorageGetResult($this->portalNodeKey, 'key', $type, $value),
        ]);
        $criteria = $this->expectDelete();

        static::assertSame('default', $this->storage->get('key', 'default'));
        static::assertDeleteCriteria(['key'], $criteria);
        static::assertSame($errorCodes, \array_map(static fn (array $error): int => $error[1]['code'], $this->errors));
        static::assertSame([
            ['Deleted a value from the portal storage, as it can not be read or is null', [
                'code' => 1795775134,
                'portalNodeKey' => $this->portalNodeKey,
                'key' => 'key',
                'type' => $type,
            ]],
        ], $this->warnings);
    }

    public function testGetLogsAFailingDeleteOfAnUnreadableValueAndNoDeletion(): void
    {
        $this->getAction->method('get')->willReturn([$this->createGetResult('key', 'unsupported')]);
        $exception = new \RuntimeException('delete failed');
        $this->deleteAction->expects(static::once())->method('delete')->willThrowException($exception);

        static::assertSame('default', $this->storage->get('key', 'default'));
        static::assertCount(1, $this->errors);
        static::assertSame(1631561839, $this->errors[0][1]['code']);
        static::assertSame($exception, $this->errors[0][1]['exception']);
        static::assertSame([], $this->warnings);
    }

    public function testGetLogsAFailingStorageAndReturnsTheDefault(): void
    {
        $exception = new \RuntimeException('get failed');
        $this->getAction->method('get')->willThrowException($exception);

        static::assertSame('default', $this->storage->get('key', 'default'));
        static::assertSame([
            ['Failed retrieving a value from the portal storage', [
                'code' => 1631561839,
                'exception' => $exception,
                'portalNodeKey' => $this->portalNodeKey,
                'key' => 'key',
            ]],
        ], $this->errors);
    }

    public function testGetLogsAMissingDenormalizer(): void
    {
        $otherPortalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $this->getAction->method('get')->willReturn([
            new PortalNodeStorageGetResult($otherPortalNodeKey, 'key', 'unknown-type', 'stored'),
        ]);

        static::assertSame('default', $this->storage->get('key', 'default'));
        static::assertSame([
            ['Failed retrieving a normalizer for a value from the portal storage', [
                'code' => 1631565257,
                'portalNodeKey' => $this->portalNodeKey,
                'key' => 'key',
            ]],
        ], $this->errors);
        static::assertSame($this->portalNodeKey, $this->warnings[0][1]['portalNodeKey']);
    }

    public function testGetLogsAFailingDenormalization(): void
    {
        $this->getAction->method('get')->willReturn([$this->createGetResult('key', 'broken')]);

        static::assertSame('default', $this->storage->get('key', 'default'));
        static::assertCount(1, $this->errors);
        static::assertSame('Failed denormalizing a portal storage value', $this->errors[0][0]);

        $context = $this->errors[0][1];

        static::assertInstanceOf(\RuntimeException::class, $context['exception']);
        static::assertSame('denormalization failed', $context['exception']->getMessage());

        unset($context['exception']);

        static::assertSame([
            'code' => 1651338621,
            'portalNodeKey' => $this->portalNodeKey,
            'key' => 'key',
            'type' => self::TYPE,
        ], $context);
    }

    public function testSetStoresTheNormalizedValueWithTheTimeToLive(): void
    {
        $captured = $this->expectSet();

        static::assertTrue($this->storage->set('key', 'value', 60));

        $payload = $captured['payload'] ?? null;

        static::assertInstanceOf(PortalNodeStorageSetPayload::class, $payload);
        static::assertSame($this->portalNodeKey, $payload->getPortalNodeKey());

        $items = $payload->getSets()->asArray();

        static::assertCount(1, $items);
        static::assertSetItem('key', 'normalized value', 'PT60S', $items[0]);
        static::assertSame([], $this->errors);
    }

    public function testSetPassesATimeToLiveIntervalAndAMissingTimeToLiveThrough(): void
    {
        $payloads = [];
        $this->setAction->expects(static::exactly(2))
            ->method('set')
            ->willReturnCallback(static function (PortalNodeStorageSetPayload $payload) use (&$payloads): void {
                $payloads[] = $payload;
            });
        $interval = new \DateInterval('P1D');

        static::assertTrue($this->storage->set('key', 'value', $interval));
        static::assertTrue($this->storage->set('key', 'value'));
        static::assertSame($interval, $payloads[0]->getSets()->asArray()[0]->getExpiresIn());
        static::assertNull($payloads[1]->getSets()->asArray()[0]->getExpiresIn());
    }

    public function testSetDropsATimeToLiveThatIsNoValidInterval(): void
    {
        $captured = $this->expectSet();

        static::assertTrue($this->storage->set('key', 'value', -5));
        static::assertNull($captured['payload']->getSets()->asArray()[0]->getExpiresIn());
    }

    public function testSetLogsAValueWithoutNormalizer(): void
    {
        $this->setAction->expects(static::never())->method('set');

        static::assertFalse($this->storage->set('key', 'no normalizer'));
        static::assertSame([
            ['Failed getting a normalizer for a value for storing a value in the portal storage', [
                'code' => 1631562097,
                'portalNodeKey' => $this->portalNodeKey,
                'key' => 'key',
            ]],
        ], $this->errors);
    }

    public function testSetLogsAFailingNormalization(): void
    {
        $this->setAction->expects(static::never())->method('set');

        static::assertFalse($this->storage->set('key', 'unnormalizable'));
        static::assertCount(1, $this->errors);
        static::assertSame('Failed normalizing a value for a value for storing it in the portal storage', $this->errors[0][0]);

        $context = $this->errors[0][1];

        static::assertInstanceOf(\RuntimeException::class, $context['exception']);
        static::assertSame('normalization failed', $context['exception']->getMessage());

        unset($context['exception']);

        static::assertSame([
            'code' => 1631562928,
            'portalNodeKey' => $this->portalNodeKey,
            'key' => 'key',
        ], $context);
    }

    public function testSetLogsANormalizationResultThatIsNoString(): void
    {
        $this->setAction->expects(static::never())->method('set');

        static::assertFalse($this->storage->set('key', 'non-string'));
        static::assertSame([
            ['Normalization result of a value for storing a value in the portal storage is not a string', [
                'code' => 1631562285,
                'portalNodeKey' => $this->portalNodeKey,
                'key' => 'key',
            ]],
        ], $this->errors);
    }

    public function testSetLogsAFailingStorage(): void
    {
        $exception = new \RuntimeException('set failed');
        $this->setAction->method('set')->willThrowException($exception);

        static::assertFalse($this->storage->set('key', 'value'));
        static::assertSame([
            ['Failed storing a value in the portal storage', [
                'code' => 1631387510,
                'exception' => $exception,
                'portalNodeKey' => $this->portalNodeKey,
                'key' => 'key',
            ]],
        ], $this->errors);
    }

    public function testListYieldsTheReadableValuesByTheirKey(): void
    {
        $criteria = null;
        $this->listAction->expects(static::once())
            ->method('list')
            ->willReturnCallback(function (PortalNodeStorageListCriteria $c) use (&$criteria): iterable {
                $criteria = $c;

                return [
                    $this->createListResult('a', 'stored a', self::TYPE),
                    $this->createListResult('b', 'stored b', 'exploding-type'),
                    $this->createListResult('c', 'stored c', self::TYPE),
                    $this->createListResult('d', 'unsupported', self::TYPE),
                    $this->createListResult('e', 'stored e', self::TYPE),
                ];
            });

        static::assertSame([
            'a' => 'denormalized stored a',
            'c' => 'denormalized stored c',
            'e' => 'denormalized stored e',
        ], \iterable_to_array($this->storage->list()));
        static::assertInstanceOf(PortalNodeStorageListCriteria::class, $criteria);
        static::assertSame($this->portalNodeKey, $criteria->getPortalNodeKey());
        static::assertCount(1, $this->errors);
        static::assertSame('Failed unpack a portal storage value for listing', $this->errors[0][0]);
        static::assertSame([
            'code' => 1651338559,
            'exception' => $this->errors[0][1]['exception'],
            'portalNodeKey' => $this->portalNodeKey,
        ], $this->errors[0][1]);
        static::assertInstanceOf(\LogicException::class, $this->errors[0][1]['exception']);
        static::assertSame([], $this->warnings);
    }

    public function testListLogsAFailingStorage(): void
    {
        $exception = new \RuntimeException('list failed');
        $this->listAction->method('list')->willThrowException($exception);

        static::assertSame([], \iterable_to_array($this->storage->list()));
        static::assertSame([
            ['Failed listing values from the portal storage', [
                'code' => 1646383738,
                'exception' => $exception,
                'portalNodeKey' => $this->portalNodeKey,
            ]],
        ], $this->errors);
    }

    public function testHasTellsWhetherAReadableValueIsStored(): void
    {
        $criteria = [];
        $this->getAction->expects(static::exactly(3))
            ->method('get')
            ->willReturnCallback(function (PortalNodeStorageGetCriteria $c) use (&$criteria): iterable {
                $criteria[] = $c;
                $key = $c->getStorageKeys()->asArray()[0] ?? '';

                if ($key === 'missing') {
                    return [];
                }

                return [$this->createGetResult($key, $key === 'unreadable' ? 'unsupported' : 'stored')];
            });

        static::assertTrue($this->storage->has(42));
        static::assertFalse($this->storage->has('unreadable'));
        static::assertFalse($this->storage->has('missing'));
        static::assertSame($this->portalNodeKey, $criteria[0]->getPortalNodeKey());
        static::assertSame(['42'], $criteria[0]->getStorageKeys()->asArray());
        static::assertSame([], $this->errors);
        static::assertSame([], $this->warnings);
    }

    public function testHasLogsAFailingStorage(): void
    {
        $exception = new \RuntimeException('get failed');
        $this->getAction->method('get')->willThrowException($exception);

        static::assertFalse($this->storage->has('key'));
        static::assertSame([
            ['Failed retrieving existence of a key in the portal storage', [
                'code' => 1631387470,
                'exception' => $exception,
                'portalNodeKey' => $this->portalNodeKey,
                'key' => 'key',
            ]],
        ], $this->errors);
    }

    public function testDeleteDeletesTheKey(): void
    {
        $criteria = $this->expectDelete();

        static::assertTrue($this->storage->delete(42));
        static::assertDeleteCriteria(['42'], $criteria);
    }

    public function testDeleteLogsAFailingStorage(): void
    {
        $exception = new \RuntimeException('delete failed');
        $this->deleteAction->method('delete')->willThrowException($exception);

        static::assertFalse($this->storage->delete('key'));
        static::assertSame([
            ['Failed deleting a key in the portal storage', [
                'code' => 1631387448,
                'exception' => $exception,
                'portalNodeKey' => $this->portalNodeKey,
                'key' => 'key',
            ]],
        ], $this->errors);
    }

    public function testClearClearsTheStorageOfThePortalNode(): void
    {
        $criteria = null;
        $this->clearAction->expects(static::once())
            ->method('clear')
            ->willReturnCallback(static function (PortalNodeStorageClearCriteria $c) use (&$criteria): void {
                $criteria = $c;
            });

        static::assertTrue($this->storage->clear());
        static::assertInstanceOf(PortalNodeStorageClearCriteria::class, $criteria);
        static::assertSame($this->portalNodeKey, $criteria->getPortalNodeKey());
    }

    public function testClearLogsAFailingStorage(): void
    {
        $exception = new \RuntimeException('clear failed');
        $this->clearAction->method('clear')->willThrowException($exception);

        static::assertFalse($this->storage->clear());
        static::assertSame([
            ['Failed clearing the portal storage', [
                'code' => 1631387430,
                'exception' => $exception,
                'portalNodeKey' => $this->portalNodeKey,
            ]],
        ], $this->errors);
    }

    public function testGetMultipleYieldsValuesAndDefaultsAndDeletesUnreadableValues(): void
    {
        $getCriteria = null;
        $this->getAction->expects(static::once())
            ->method('get')
            ->willReturnCallback(function (PortalNodeStorageGetCriteria $c) use (&$getCriteria): iterable {
                $getCriteria = $c;

                return [
                    $this->createGetResult('a', 'stored a'),
                    $this->createGetResult('b', 'unsupported'),
                    $this->createGetResult('c', 'stored c'),
                ];
            });
        $deleteCriteria = $this->expectDelete();

        $keys = [];
        $values = [];

        foreach ($this->storage->getMultiple(['a', 'b', 'c', 5, 'missing'], 'default') as $key => $value) {
            $keys[] = $key;
            $values[] = $value;
        }

        static::assertSame(['a', 'b', 'c', '5', 'missing'], $keys);
        static::assertSame(['denormalized stored a', 'default', 'denormalized stored c', 'default', 'default'], $values);
        static::assertInstanceOf(PortalNodeStorageGetCriteria::class, $getCriteria);
        static::assertSame($this->portalNodeKey, $getCriteria->getPortalNodeKey());
        static::assertSame(['a', 'b', 'c', '5', 'missing'], $getCriteria->getStorageKeys()->asArray());
        static::assertDeleteCriteria(['b'], $deleteCriteria);
        static::assertSame([], $this->errors);
        static::assertSame([
            ['Deleted a value from the portal storage, as it can not be read or is null', [
                'code' => 1795775134,
                'portalNodeKey' => $this->portalNodeKey,
                'key' => 'b',
                'type' => self::TYPE,
            ]],
        ], $this->warnings);
    }

    public function testGetMultipleLogsTheDeletionOfEveryUnreadableValue(): void
    {
        $unreadableValues = self::provideUnreadableValues();
        $unreadableKeys = \array_keys($unreadableValues);
        $getResults = [$this->createGetResult('readable', 'stored')];

        foreach ($unreadableValues as $key => [$type, $value]) {
            $getResults[] = new PortalNodeStorageGetResult($this->portalNodeKey, $key, $type, $value);
        }

        $this->getAction->method('get')->willReturn($getResults);
        $deleteCriteria = $this->expectDelete();

        static::assertSame(
            ['readable' => 'denormalized stored'] + \array_fill_keys($unreadableKeys, 'default'),
            \iterable_to_array($this->storage->getMultiple(\array_merge(['readable'], $unreadableKeys), 'default'))
        );
        static::assertDeleteCriteria($unreadableKeys, $deleteCriteria);
        static::assertSame([1631565257, 1651338621], \array_map(static fn (array $error): int => $error[1]['code'], $this->errors));
        static::assertSame(\array_map(fn (string $key): array => [
            'Deleted a value from the portal storage, as it can not be read or is null',
            [
                'code' => 1795775134,
                'portalNodeKey' => $this->portalNodeKey,
                'key' => $key,
                'type' => $unreadableValues[$key][0],
            ],
        ], $unreadableKeys), $this->warnings);
    }

    public function testGetMultipleDeletesNothingWhenEveryValueIsReadable(): void
    {
        $this->getAction->method('get')->willReturn([$this->createGetResult('a', 'stored a')]);
        $this->deleteAction->expects(static::never())->method('delete');

        static::assertSame(
            ['a' => 'denormalized stored a', 'missing' => 'default'],
            \iterable_to_array($this->storage->getMultiple(['a', 'missing'], 'default'))
        );
        static::assertSame([], $this->errors);
        static::assertSame([], $this->warnings);
    }

    public function testGetMultipleLogsAFailingDeleteAndYieldsTheRemainingDefaults(): void
    {
        $this->getAction->method('get')->willReturn([
            $this->createGetResult('a', 'stored a'),
            $this->createGetResult('b', 'unsupported'),
        ]);
        $exception = new \RuntimeException('delete failed');
        $this->deleteAction->expects(static::once())->method('delete')->willThrowException($exception);

        static::assertSame(
            ['a' => 'denormalized stored a', 'b' => 'default', 'missing' => 'default'],
            \iterable_to_array($this->storage->getMultiple(['a', 'b', 'missing'], 'default'))
        );
        static::assertSame([
            ['Failed deleting unreadable values in the portal storage', [
                'code' => 1795696405,
                'exception' => $exception,
                'portalNodeKey' => $this->portalNodeKey,
                'keys' => ['b'],
            ]],
        ], $this->errors);
        static::assertSame([], $this->warnings);
    }

    public function testGetMultipleLogsADeleteThatThrowsAnErrorAndYieldsTheRemainingDefaults(): void
    {
        $this->getAction->method('get')->willReturn([
            $this->createGetResult('a', 'stored a'),
            $this->createGetResult('b', 'unsupported'),
        ]);
        $error = new \TypeError('delete failed');
        $this->deleteAction->expects(static::once())->method('delete')->willThrowException($error);

        static::assertSame(
            ['a' => 'denormalized stored a', 'b' => 'default', 'missing' => 'default'],
            \iterable_to_array($this->storage->getMultiple(['a', 'b', 'missing'], 'default'))
        );
        static::assertCount(1, $this->errors);
        static::assertSame(1795696405, $this->errors[0][1]['code']);
        static::assertSame($error, $this->errors[0][1]['exception']);
    }

    public function testGetMultipleDeletesTheUnreadableValuesReadBeforeAFailingStorage(): void
    {
        $exception = new \RuntimeException('get failed');
        $this->getAction->method('get')->willReturnCallback(function () use ($exception): iterable {
            yield $this->createGetResult('a', 'unsupported');

            throw $exception;
        });
        $deleteCriteria = $this->expectDelete();

        static::assertSame(
            ['a' => 'default', 'b' => 'default'],
            \iterable_to_array($this->storage->getMultiple(['a', 'b'], 'default'))
        );
        static::assertDeleteCriteria(['a'], $deleteCriteria);
        static::assertCount(1, $this->errors);
        static::assertSame(1631563058, $this->errors[0][1]['code']);
        static::assertSame(['a'], \array_map(static fn (array $warning): string => $warning[1]['key'], $this->warnings));
    }

    public function testGetMultipleLogsAFailingStorageAndYieldsDefaults(): void
    {
        $exception = new \RuntimeException('get failed');
        $this->getAction->method('get')->willThrowException($exception);
        $this->deleteAction->expects(static::never())->method('delete');

        static::assertSame(
            ['a' => 'default', 'b' => 'default'],
            \iterable_to_array($this->storage->getMultiple(['a', 'b'], 'default'))
        );
        static::assertSame([
            ['Failed getting multiple values from the portal storage', [
                'code' => 1631563058,
                'exception' => $exception,
                'portalNodeKey' => $this->portalNodeKey,
                'keys' => ['a', 'b'],
            ]],
        ], $this->errors);
    }

    public function testSetMultipleStoresAllNormalizedValuesAtOnce(): void
    {
        $captured = $this->expectSet();

        static::assertTrue($this->storage->setMultiple(['a' => 'value a', 'b' => 'value b'], 30));

        $payload = $captured['payload'] ?? null;

        static::assertInstanceOf(PortalNodeStorageSetPayload::class, $payload);
        static::assertSame($this->portalNodeKey, $payload->getPortalNodeKey());

        $items = $payload->getSets()->asArray();

        static::assertCount(2, $items);
        static::assertSetItem('a', 'normalized value a', 'PT30S', $items[0]);
        static::assertSetItem('b', 'normalized value b', 'PT30S', $items[1]);
    }

    public function testSetMultipleStoresNothingWhenAValueCanNotBeNormalized(): void
    {
        $this->setAction->expects(static::never())->method('set');

        static::assertFalse($this->storage->setMultiple(['a' => 'value a', 'b' => 'no normalizer', 'c' => 'value c']));
        static::assertCount(1, $this->errors);
    }

    public function testSetMultipleLogsAFailingStorage(): void
    {
        $exception = new \RuntimeException('set failed');
        $this->setAction->method('set')->willThrowException($exception);

        static::assertFalse($this->storage->setMultiple(['a' => 'value a']));
        static::assertSame([
            ['Failed storing multiple values in the portal storage', [
                'code' => 1631387363,
                'exception' => $exception,
                'portalNodeKey' => $this->portalNodeKey,
            ]],
        ], $this->errors);
    }

    public function testDeleteMultipleDeletesAllKeysAtOnce(): void
    {
        $criteria = $this->expectDelete();

        static::assertTrue($this->storage->deleteMultiple(['a', 5]));
        static::assertDeleteCriteria(['a', '5'], $criteria);
    }

    public function testDeleteMultipleLogsAFailingStorage(): void
    {
        $exception = new \RuntimeException('delete failed');
        $this->deleteAction->method('delete')->willThrowException($exception);

        static::assertFalse($this->storage->deleteMultiple(['a', 'b']));
        static::assertSame([
            ['Failed deleting multiple keys in the portal storage', [
                'code' => 1631387202,
                'exception' => $exception,
                'portalNodeKey' => $this->portalNodeKey,
                'keys' => ['a', 'b'],
            ]],
        ], $this->errors);
    }

    /**
     * @return array<string, array{string, string, int[]}>
     */
    public static function provideUnreadableValues(): array
    {
        return [
            'unsupported' => [self::TYPE, 'unsupported', []],
            'denormalized to null' => [self::TYPE, 'null', []],
            'without denormalizer' => ['unknown-type', 'stored', [1631565257]],
            'failing denormalization' => [self::TYPE, 'broken', [1651338621]],
        ];
    }

    private static function assertDeleteCriteria(array $expectedKeys, \ArrayObject $captured): void
    {
        $criteria = $captured['criteria'] ?? null;

        static::assertInstanceOf(PortalNodeStorageDeleteCriteria::class, $criteria);
        static::assertSame($expectedKeys, $criteria->getStorageKeys()->asArray());
    }

    private static function assertSetItem(string $key, string $value, string $interval, PortalNodeStorageSetItem $item): void
    {
        static::assertSame($key, $item->getStorageKey());
        static::assertSame($value, $item->getValue());
        static::assertSame(self::TYPE, $item->getType());
        static::assertInstanceOf(\DateInterval::class, $item->getExpiresIn());
        static::assertSame($interval, $item->getExpiresIn()->format('PT%sS'));
    }

    /**
     * Captures the criteria of the one expected delete call.
     */
    private function expectDelete(): \ArrayObject
    {
        $captured = new \ArrayObject();
        $portalNodeKey = $this->portalNodeKey;

        $this->deleteAction->expects(static::once())
            ->method('delete')
            ->willReturnCallback(static function (PortalNodeStorageDeleteCriteria $criteria) use ($captured, $portalNodeKey): void {
                static::assertSame($portalNodeKey, $criteria->getPortalNodeKey());
                $captured['criteria'] = $criteria;
            });

        return $captured;
    }

    /**
     * Captures the payload of the one expected set call.
     */
    private function expectSet(): \ArrayObject
    {
        $captured = new \ArrayObject();

        $this->setAction->expects(static::once())
            ->method('set')
            ->willReturnCallback(static function (PortalNodeStorageSetPayload $payload) use ($captured): void {
                $captured['payload'] = $payload;
            });

        return $captured;
    }

    private function createGetResult(string $key, string $value): PortalNodeStorageGetResult
    {
        return new PortalNodeStorageGetResult($this->portalNodeKey, $key, self::TYPE, $value);
    }

    private function createListResult(string $key, string $value, string $type): PortalNodeStorageListResult
    {
        return new PortalNodeStorageListResult($this->portalNodeKey, $key, $type, $value);
    }

    private function createNormalizationRegistry(): NormalizationRegistryContract
    {
        $normalizer = $this->createMock(NormalizerInterface::class);
        $normalizer->method('getType')->willReturn(self::TYPE);
        $normalizer->method('normalize')->willReturnCallback(static function ($value) {
            if ($value === 'unnormalizable') {
                throw new \RuntimeException('normalization failed');
            }

            if ($value === 'non-string') {
                return ['non-string'];
            }

            return 'normalized ' . $value;
        });

        $denormalizer = $this->createMock(DenormalizerInterface::class);
        $denormalizer->method('getType')->willReturn(self::TYPE);
        $denormalizer->method('supportsDenormalization')
            ->willReturnCallback(static fn ($data): bool => $data !== 'unsupported');
        $denormalizer->method('denormalize')->willReturnCallback(static function ($data): ?string {
            if ($data === 'broken') {
                throw new \RuntimeException('denormalization failed');
            }

            if ($data === 'null') {
                return null;
            }

            return 'denormalized ' . $data;
        });

        $registry = $this->createMock(NormalizationRegistryContract::class);
        $registry->method('getNormalizer')->willReturnCallback(
            static fn ($value): ?NormalizerInterface => $value === 'no normalizer' ? null : $normalizer
        );
        $registry->method('getDenormalizer')->willReturnCallback(
            static function (string $type) use ($denormalizer): ?DenormalizerInterface {
                if ($type === 'exploding-type') {
                    throw new \LogicException('registry failed');
                }

                return $type === self::TYPE ? $denormalizer : null;
            }
        );

        return $registry;
    }
}
