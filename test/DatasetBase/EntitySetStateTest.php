<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Dataset\Base\Test;

use Heptacom\HeptaConnect\Dataset\Base\AttachmentCollection;
use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Dataset\Base\ScalarCollection\IntegerCollection;
use Heptacom\HeptaConnect\Dataset\Base\Test\Fixture\SerializationDatasetEntity;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\AttachmentCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\DatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\ScalarCollection\IntegerCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\DependencyTrait
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\JsonSerializeObjectVarsTrait
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\SetStateTrait
 */
final class EntitySetStateTest extends TestCase
{
    /**
     * @dataProvider provideStructs
     */
    public function testSerializationTypes(SerializationDatasetEntity $struct): void
    {
        /** @var SerializationDatasetEntity $deserializedData */
        $deserializedData = $this->codeIt($struct);

        static::assertEquals($struct->getPublicString(), $deserializedData->getPublicString());
        static::assertEquals($struct->getPublicDateTime(), $deserializedData->getPublicDateTime());
        static::assertEquals($struct->getPublicInt(), $deserializedData->getPublicInt());
        static::assertEquals($struct->getPublicFloat(), $deserializedData->getPublicFloat());
        static::assertEquals($struct->getPrimaryKey(), $deserializedData->getPrimaryKey());
    }

    public function testSetStateAppliesValuesThroughSetters(): void
    {
        $struct = SerializationDatasetEntity::__set_state([
            0 => 'numeric keys are skipped',
            'publicString' => 'changed',
            'publicInt' => 7,
        ]);

        static::assertSame('changed', $struct->getPublicString());
        static::assertSame(7, $struct->getPublicInt());
    }

    public function testSetStateSkipsNullForNonNullableSetters(): void
    {
        $struct = SerializationDatasetEntity::__set_state([
            'publicString' => null,
            'publicInt' => 7,
        ]);

        static::assertSame('public', $struct->getPublicString());
        static::assertSame(7, $struct->getPublicInt());
    }

    public function testSetStateAppliesNullForNullableSetters(): void
    {
        $class = \get_class(new class() extends SerializationDatasetEntity {
            private ?string $nullable = 'initial';

            public function getNullable(): ?string
            {
                return $this->nullable;
            }

            public function setNullable(?string $nullable): void
            {
                $this->nullable = $nullable;
            }
        });

        $struct = $class::__set_state([
            'nullable' => null,
        ]);

        static::assertNull($struct->getNullable());
    }

    public function testSetStatePushesCollectionsIntoGetterOnlyCollections(): void
    {
        $attachment = new SerializationDatasetEntity();
        $struct = SerializationDatasetEntity::__set_state([
            'attachments' => new AttachmentCollection([$attachment]),
        ]);

        static::assertSame([$attachment], $struct->getAttachments()->asArray());
    }

    public function testSetStateSkipsValuesItCannotApply(): void
    {
        $class = \get_class(new class() extends SerializationDatasetEntity {
            public function getComputed(): string
            {
                return 'computed';
            }

            protected function getSecret(): string
            {
                return 'secret';
            }

            protected function setHidden(string $hidden): void
            {
                $this->publicString = $hidden;
            }
        });
        $errorReporting = \error_reporting(\E_ALL);

        try {
            $struct = $class::__set_state([
                'attachments' => 'no collection',
                'computed' => new IntegerCollection([1]),
                'dependencies' => null,
                'secret' => 'value',
                'hidden' => 'value',
                'publicInt' => 7,
            ]);
        } finally {
            \error_reporting($errorReporting);
        }

        static::assertCount(0, $struct->getAttachments());
        static::assertCount(0, $struct->getDependencies());
        static::assertSame('computed', $struct->getComputed());
        static::assertSame('public', $struct->getPublicString());
        static::assertSame(7, $struct->getPublicInt());
    }

    /**
     * @return iterable<string, array<int, DatasetEntityContract>>
     */
    public function provideStructs(): iterable
    {
        $struct = new SerializationDatasetEntity();
        $struct->setPrimaryKey('the primary key of choice');

        yield SerializationDatasetEntity::class => [$struct];
    }

    protected function codeIt(DatasetEntityContract $struct): DatasetEntityContract
    {
        $result = null;
        eval(\sprintf('$result = %s;', \var_export($struct, true)));

        return $result;
    }
}
