<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Job;

use Heptacom\HeptaConnect\Core\Job\Contract\EmissionHandlerInterface;
use Heptacom\HeptaConnect\Core\Job\Contract\ExplorationHandlerInterface;
use Heptacom\HeptaConnect\Core\Job\Contract\ReceptionHandlerInterface;
use Heptacom\HeptaConnect\Core\Job\DelegatingJobActor;
use Heptacom\HeptaConnect\Core\Job\JobDataCollection;
use Heptacom\HeptaConnect\Core\Job\Type\Emission;
use Heptacom\HeptaConnect\Core\Job\Type\Exploration;
use Heptacom\HeptaConnect\Core\Job\Type\Reception;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Job\DelegatingJobActor
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 */
final class DelegatingJobActorTest extends TestCase
{
    /**
     * @dataProvider provideJobTypes
     */
    public function testJobsAreDelegatedToTheHandlerOfTheirType(string $type): void
    {
        $jobs = new JobDataCollection();

        $emissionHandler = $this->createMock(EmissionHandlerInterface::class);
        $emissionHandler->expects($type === Emission::class ? static::once() : static::never())
            ->method('triggerEmission')
            ->with(static::identicalTo($jobs));

        $receptionHandler = $this->createMock(ReceptionHandlerInterface::class);
        $receptionHandler->expects($type === Reception::class ? static::once() : static::never())
            ->method('triggerReception')
            ->with(static::identicalTo($jobs));

        $explorationHandler = $this->createMock(ExplorationHandlerInterface::class);
        $explorationHandler->expects($type === Exploration::class ? static::once() : static::never())
            ->method('triggerExplorations')
            ->with(static::identicalTo($jobs));

        $actor = new DelegatingJobActor($emissionHandler, $receptionHandler, $explorationHandler);
        $actor->performJobs($type, $jobs);
    }

    public static function provideJobTypes(): iterable
    {
        yield 'emission' => [Emission::class];
        yield 'reception' => [Reception::class];
        yield 'exploration' => [Exploration::class];
        yield 'unknown' => [\stdClass::class];
    }
}
