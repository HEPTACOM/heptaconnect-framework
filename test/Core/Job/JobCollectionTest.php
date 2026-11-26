<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Job;

use Heptacom\HeptaConnect\Core\Job\JobCollection;
use Heptacom\HeptaConnect\Core\Job\Type\Emission;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Job\JobCollection
 * @covers \Heptacom\HeptaConnect\Core\Job\Type\AbstractJobType
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct
 */
final class JobCollectionTest extends TestCase
{
    public function testOnlyJobsAreAccepted(): void
    {
        $job = new Emission(new MappingComponentStruct($this->createMock(PortalNodeKeyInterface::class), FooBarEntity::class, 'a'));
        $collection = new JobCollection([$job, new \stdClass(), 'job']);

        static::assertSame([$job], $collection->asArray());
    }
}
