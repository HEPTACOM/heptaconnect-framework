<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Storage\Base\Test\Exception;

use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\MappingNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Exception\IdentityConflictException;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Overview\RouteOverviewCriteria;
use Heptacom\HeptaConnect\Storage\Base\Bridge\Exception\StorageFacadeServiceException;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Create\CreatePayloadInterface;
use Heptacom\HeptaConnect\Storage\Base\Exception\CreateException;
use Heptacom\HeptaConnect\Storage\Base\Exception\DeleteException;
use Heptacom\HeptaConnect\Storage\Base\Exception\InvalidCreatePayloadException;
use Heptacom\HeptaConnect\Storage\Base\Exception\InvalidOverviewCriteriaException;
use Heptacom\HeptaConnect\Storage\Base\Exception\InvalidPortalNodeKeyException;
use Heptacom\HeptaConnect\Storage\Base\Exception\NotFoundException;
use Heptacom\HeptaConnect\Storage\Base\Exception\ReadException;
use Heptacom\HeptaConnect\Storage\Base\Exception\UnsharableOwnerException;
use Heptacom\HeptaConnect\Storage\Base\Exception\UnsupportedStorageKeyException;
use Heptacom\HeptaConnect\Storage\Base\Exception\UpdateException;
use Heptacom\HeptaConnect\Storage\Base\Test\Fixture\FirstEntity;
use Heptacom\HeptaConnect\Storage\Base\Test\Fixture\Simple;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Exception\IdentityConflictException
 * @covers \Heptacom\HeptaConnect\Storage\Base\Bridge\Exception\StorageFacadeServiceException
 * @covers \Heptacom\HeptaConnect\Storage\Base\Exception\CreateException
 * @covers \Heptacom\HeptaConnect\Storage\Base\Exception\DeleteException
 * @covers \Heptacom\HeptaConnect\Storage\Base\Exception\InvalidCreatePayloadException
 * @covers \Heptacom\HeptaConnect\Storage\Base\Exception\InvalidOverviewCriteriaException
 * @covers \Heptacom\HeptaConnect\Storage\Base\Exception\InvalidPortalNodeKeyException
 * @covers \Heptacom\HeptaConnect\Storage\Base\Exception\NotFoundException
 * @covers \Heptacom\HeptaConnect\Storage\Base\Exception\ReadException
 * @covers \Heptacom\HeptaConnect\Storage\Base\Exception\UnsharableOwnerException
 * @covers \Heptacom\HeptaConnect\Storage\Base\Exception\UnsupportedStorageKeyException
 * @covers \Heptacom\HeptaConnect\Storage\Base\Exception\UpdateException
 */
final class StorageExceptionTest extends TestCase
{
    /**
     * @dataProvider provideExceptions
     *
     * @param callable(): \Throwable $factory
     * @param array<string, mixed> $getters
     */
    public function testExceptionKeepsWhatItWasCreatedWith(
        callable $factory,
        string $message,
        int $code,
        ?\Throwable $previous,
        array $getters
    ): void {
        $exception = $factory();

        static::assertSame($message, $exception->getMessage());
        static::assertSame($code, $exception->getCode());
        static::assertSame($previous, $exception->getPrevious());

        foreach ($getters as $getter => $value) {
            static::assertSame($value, $exception->{$getter}(), $getter);
        }
    }

    public function provideExceptions(): iterable
    {
        $previous = new \RuntimeException('previous');
        $payload = $this->createMock(CreatePayloadInterface::class);
        $criteria = new RouteOverviewCriteria();
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('jsonSerialize')->willReturn(['id' => 'portal-node-1']);
        $mappingNodeKey = $this->createMock(MappingNodeKeyInterface::class);
        $owner = new Simple();
        $owner->setPrimaryKey('owner-key');
        $ownerWithoutKey = new FirstEntity();

        yield CreateException::class => [
            static fn () => new CreateException(11, $previous),
            'Creating failed',
            11,
            $previous,
            [],
        ];

        yield DeleteException::class => [
            static fn () => new DeleteException(12, $previous),
            'Deleting failed',
            12,
            $previous,
            [],
        ];

        yield UpdateException::class => [
            static fn () => new UpdateException(13, $previous),
            'Update failed',
            13,
            $previous,
            [],
        ];

        yield InvalidCreatePayloadException::class => [
            static fn () => new InvalidCreatePayloadException($payload, 14, $previous),
            'Create payload cannot be processed as it contains invalid values',
            14,
            $previous,
            ['getPayload' => $payload],
        ];

        yield InvalidOverviewCriteriaException::class => [
            static fn () => new InvalidOverviewCriteriaException($criteria, 15, $previous),
            'Overview criteria cannot be processed as it contains invalid values',
            15,
            $previous,
            ['getCriteria' => $criteria],
        ];

        yield InvalidPortalNodeKeyException::class => [
            static fn () => new InvalidPortalNodeKeyException($portalNodeKey, $previous),
            'Invalid portal node key: {"id":"portal-node-1"}',
            0,
            $previous,
            ['getPortalNodeKey' => $portalNodeKey],
        ];

        yield NotFoundException::class => [
            static fn () => new NotFoundException($previous),
            'The requested element could not be found',
            0,
            $previous,
            [],
        ];

        yield ReadException::class => [
            static fn () => new ReadException('the route', 16, $previous),
            'Failed to read the route',
            16,
            $previous,
            [],
        ];

        yield UnsharableOwnerException::class . ' with primary keys' => [
            static fn () => new UnsharableOwnerException(FirstEntity::class, 'expected-key', $owner, $previous),
            \sprintf(
                'Owner of class %s with primary key owner-key does not match %s and expected-key',
                Simple::class,
                FirstEntity::class
            ),
            0,
            $previous,
            [
                'getExpectedEntityType' => FirstEntity::class,
                'getExpectedPrimaryKey' => 'expected-key',
                'getOwner' => $owner,
            ],
        ];

        yield UnsharableOwnerException::class . ' without primary keys' => [
            static fn () => new UnsharableOwnerException(Simple::class, null, $ownerWithoutKey),
            \sprintf(
                'Owner of class %s with primary key <null> does not match %s and <null>',
                FirstEntity::class,
                Simple::class
            ),
            0,
            null,
            [
                'getExpectedEntityType' => Simple::class,
                'getExpectedPrimaryKey' => null,
                'getOwner' => $ownerWithoutKey,
            ],
        ];

        yield UnsupportedStorageKeyException::class => [
            static fn () => new UnsupportedStorageKeyException(PortalNodeKeyInterface::class, $previous),
            'Unsupported storage key class: ' . PortalNodeKeyInterface::class,
            0,
            $previous,
            ['getStorageKeyClass' => PortalNodeKeyInterface::class],
        ];

        yield IdentityConflictException::class => [
            static fn () => new IdentityConflictException('Conflict', 17, $portalNodeKey, $mappingNodeKey, 'external-1'),
            'Conflict',
            17,
            null,
            [
                'getPortalNodeKey' => $portalNodeKey,
                'getMappingNodeKey' => $mappingNodeKey,
                'getExternalId' => 'external-1',
            ],
        ];

        yield StorageFacadeServiceException::class => [
            static fn () => new StorageFacadeServiceException(PortalNodeKeyInterface::class, $previous),
            'Failed to get storage facade service ' . PortalNodeKeyInterface::class,
            1645567423,
            $previous,
            ['getService' => PortalNodeKeyInterface::class],
        ];
    }
}
