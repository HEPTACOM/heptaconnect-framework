<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Job\Type;

use Heptacom\HeptaConnect\Core\Job\Type\Emission;
use Heptacom\HeptaConnect\Core\Job\Type\Exploration;
use Heptacom\HeptaConnect\Core\Job\Type\Reception;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\RouteKeyInterface;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Job\Contract\JobContract
 * @covers \Heptacom\HeptaConnect\Core\Job\Type\AbstractJobType
 * @covers \Heptacom\HeptaConnect\Core\Job\Type\Reception
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct
 */
final class ReceptionTest extends TestCase
{
    public function testReceptionCarriesRouteAndEntityAsPayload(): void
    {
        $mapping = new MappingComponentStruct($this->createMock(PortalNodeKeyInterface::class), FooBarEntity::class, 'a');
        $routeKey = $this->createMock(RouteKeyInterface::class);
        $entity = new FooBarEntity();
        $job = new Reception($mapping, $routeKey, $entity);

        static::assertSame($mapping, $job->getMappingComponent());
        static::assertSame($routeKey, $job->getRouteKey());
        static::assertSame($entity, $job->getEntity());
        static::assertSame([
            'routeKey' => $routeKey,
            'entity' => $entity,
        ], $job->getPayload());
        static::assertSame(Reception::class, $job->getType());
    }

    public function testJobsWithoutPayloadAreTypedByTheirClass(): void
    {
        $mapping = new MappingComponentStruct($this->createMock(PortalNodeKeyInterface::class), FooBarEntity::class, 'a');
        $emission = new Emission($mapping);
        $exploration = new Exploration($mapping);

        static::assertSame($mapping, $emission->getMappingComponent());
        static::assertNull($emission->getPayload());
        static::assertSame(Emission::class, $emission->getType());
        static::assertNull($exploration->getPayload());
        static::assertSame(Exploration::class, $exploration->getType());
    }
}
