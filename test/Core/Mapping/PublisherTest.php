<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Mapping;

use Heptacom\HeptaConnect\Core\Job\Contract\JobDispatcherContract;
use Heptacom\HeptaConnect\Core\Job\JobCollection;
use Heptacom\HeptaConnect\Core\Job\Type\Emission;
use Heptacom\HeptaConnect\Core\Mapping\Publisher;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentCollection;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Job\JobCollection
 * @covers \Heptacom\HeptaConnect\Core\Job\Type\AbstractJobType
 * @covers \Heptacom\HeptaConnect\Core\Mapping\Publisher
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct
 */
final class PublisherTest extends TestCase
{
    public function testEveryMappingIsDispatchedAsEmission(): void
    {
        $mappingA = new MappingComponentStruct($this->createMock(PortalNodeKeyInterface::class), FooBarEntity::class, 'a');
        $mappingB = new MappingComponentStruct($this->createMock(PortalNodeKeyInterface::class), FooBarEntity::class, 'b');
        $dispatched = [];
        $jobDispatcher = $this->createMock(JobDispatcherContract::class);
        $jobDispatcher->expects(static::once())
            ->method('dispatch')
            ->willReturnCallback(static function (JobCollection $jobs) use (&$dispatched): void {
                foreach ($jobs as $job) {
                    $dispatched[] = [\get_class($job), $job->getMappingComponent()];
                }
            });

        (new Publisher($jobDispatcher))->publishBatch(new MappingComponentCollection([$mappingA, $mappingB]));

        static::assertSame([[Emission::class, $mappingA], [Emission::class, $mappingB]], $dispatched);
    }

    public function testNothingIsDispatchedWithoutMappings(): void
    {
        $jobDispatcher = $this->createMock(JobDispatcherContract::class);
        $jobDispatcher->expects(static::never())->method('dispatch');

        (new Publisher($jobDispatcher))->publishBatch(new MappingComponentCollection());
    }
}
