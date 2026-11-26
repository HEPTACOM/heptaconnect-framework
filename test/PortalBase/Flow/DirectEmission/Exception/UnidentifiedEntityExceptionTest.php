<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Flow\DirectEmission\Exception;

use Heptacom\HeptaConnect\Portal\Base\Flow\DirectEmission\Exception\UnidentifiedEntityException;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\FirstEntity;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Flow\DirectEmission\Exception\UnidentifiedEntityException
 */
final class UnidentifiedEntityExceptionTest extends TestCase
{
    public function testExceptionNamesTheTypeOfTheEntity(): void
    {
        $entity = new FirstEntity();
        $exception = new UnidentifiedEntityException($entity);

        static::assertSame($entity, $exception->getEntity());
        static::assertSame(
            'DirectEmissionFlow: Direct emission was attempted for an unidentified entity of type ' . FirstEntity::class . '. It is missing its primary key.',
            $exception->getMessage()
        );
    }
}
