<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Dataset\Base\Test;

use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Dataset\Base\DatasetEntityCollection;
use Heptacom\HeptaConnect\Dataset\Base\ScalarCollection\IntegerCollection;
use Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection;
use Heptacom\HeptaConnect\Dataset\Base\Test\Fixture\SerializationDatasetEntity;
use Heptacom\HeptaConnect\Dataset\Base\Test\Fixture\UsageStructCollection;
use Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\DatasetEntityCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\ScalarCollection\IntegerCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\JsonSerializeObjectVarsTrait
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\SetStateTrait
 * @covers \Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection
 */
final class CollectionTest extends TestCase
{
    use ProvidesJsonSerializer;

    /**
     * @dataProvider provideValidItems
     *
     * @param array<int, DatasetEntityContract> $items
     */
    public function testPassingInValidItemsAndKeepAll(array $items): void
    {
        $collection = new UsageStructCollection($items);
        static::assertCount($collection->count(), $items);
    }

    /**
     * @dataProvider provideInvalidObjectItems
     *
     * @param array<int, DatasetEntityContract> $items
     */
    public function testPassingInInvalidItemsAndKeepAll(array $items): void
    {
        $collection = new UsageStructCollection($items);
        static::assertEquals(0, $collection->count());

        foreach ($items as $key => $item) {
            $collection->offsetSet($key, $item);
        }

        static::assertEquals(0, $collection->count());

        foreach ($items as $key => $item) {
            $collection[$key] = $item;
        }

        static::assertEquals(0, $collection->count());
    }

    public function testClear(): void
    {
        $collection = new UsageStructCollection();
        $collection->push([new SerializationDatasetEntity(), new SerializationDatasetEntity()]);
        static::assertCount(2, $collection);
        static::assertFalse($collection->isEmpty());
        $collection->clear();
        static::assertCount(0, $collection);
        static::assertTrue($collection->isEmpty());
    }

    public function testFirst(): void
    {
        $collection = new UsageStructCollection();
        static::assertNull($collection->first());

        $struct = new SerializationDatasetEntity();
        $struct->publicString = 'testvaluetofind';
        $collection->push([$struct, new SerializationDatasetEntity()]);
        static::assertNotNull($collection->first());

        $firstItem = $collection->first();
        static::assertInstanceOf(SerializationDatasetEntity::class, $firstItem);
        static::assertEquals($firstItem->publicString, 'testvaluetofind');
    }

    public function testLast(): void
    {
        $collection = new UsageStructCollection();
        static::assertNull($collection->last());

        $struct = new SerializationDatasetEntity();
        $struct->publicString = 'testvaluetofind';
        $collection->push([new SerializationDatasetEntity(), $struct]);
        static::assertNotNull($collection->last());

        $lastItem = $collection->last();
        static::assertInstanceOf(SerializationDatasetEntity::class, $lastItem);
        static::assertEquals($lastItem->publicString, 'testvaluetofind');
    }

    public function testIndexAccess(): void
    {
        $collection = new UsageStructCollection();
        $collection->offsetSet(799, new SerializationDatasetEntity());
        static::assertTrue($collection->offsetExists(799));
        static::assertNotNull($collection->offsetGet(799));
        $collection->offsetUnset(799);
        static::assertNull($collection->offsetGet(799));
    }

    public function testGenerator(): void
    {
        $collection = new UsageStructCollection();
        $collection->push([new SerializationDatasetEntity()]);
        static::assertCount(1, \iterable_to_array($collection->getIterator()));
        static::assertFalse($collection->isEmpty());

        $collection->clear();
        static::assertCount(0, \iterable_to_array($collection->getIterator()));
        static::assertTrue($collection->isEmpty());
    }

    public function testSerialization(): void
    {
        $collection = new UsageStructCollection();
        $collection->push([new SerializationDatasetEntity()]);
        $collection->offsetSet(17, new SerializationDatasetEntity());
        $collection[42] = new SerializationDatasetEntity();

        $coded = $this->jsonEncodeAndDecode($collection);
        static::assertNotEmpty($coded);
        static::assertEquals([
            [
                'publicString' => 'public',
                'publicDateTime' => '2010-11-20T14:30:50+00:00',
                'publicInt' => 42,
                'publicFloat' => 13.37,
                'protectedString' => 'protected',
                'attachments' => [],
                'dependencies' => [],
                'primaryKey' => null,
                'deferrals' => [],
            ],
            [
                'publicString' => 'public',
                'publicDateTime' => '2010-11-20T14:30:50+00:00',
                'publicInt' => 42,
                'publicFloat' => 13.37,
                'protectedString' => 'protected',
                'attachments' => [],
                'dependencies' => [],
                'primaryKey' => null,
                'deferrals' => [],
            ],
            [
                'publicString' => 'public',
                'publicDateTime' => '2010-11-20T14:30:50+00:00',
                'publicInt' => 42,
                'publicFloat' => 13.37,
                'protectedString' => 'protected',
                'attachments' => [],
                'dependencies' => [],
                'primaryKey' => null,
                'deferrals' => [],
            ],
        ], $coded);

        static::assertFalse($collection->isEmpty());
        $collection->clear();
        static::assertTrue($collection->isEmpty());
        $coded = $this->jsonEncodeAndDecode($collection);
        static::assertEmpty($coded);
    }

    public function testFilter(): void
    {
        $collection = new UsageStructCollection();
        $changedEntity = new SerializationDatasetEntity();
        ++$changedEntity->publicInt;
        $collection->push([
            new SerializationDatasetEntity(),
            $changedEntity,
        ]);

        static::assertCount(2, $collection);
        static::assertCount(0, \iterable_to_array($collection->filter(fn (SerializationDatasetEntity $entity) => $entity->publicInt === 0)));
    }

    public function testSetState(): void
    {
        $collection = UsageStructCollection::__set_state([
            'items' => [
                new SerializationDatasetEntity(),
                new SerializationDatasetEntity(),
                new class() extends SerializationDatasetEntity {
                },
            ],
        ]);
        static::assertCount(3, $collection);
    }

    public function testChunking(): void
    {
        $items = \range(1, 96);
        $collection = new IntegerCollection($items);
        $chunks = \iterable_to_array($collection->chunk(30));
        $chunks = \array_map('iterable_to_array', $chunks);
        static::assertCount(30, $chunks[0]);
        static::assertCount(30, $chunks[1]);
        static::assertCount(30, $chunks[2]);
        static::assertCount(6, $chunks[3]);
        static::assertSame(\array_chunk($items, 30), $chunks);

        static::assertSame([], \iterable_to_array((new IntegerCollection())->chunk(10)));

        $chunks = \iterable_to_array((new IntegerCollection([1, 2, 3]))->chunk(-5));
        $chunks = \array_map('iterable_to_array', $chunks);

        static::assertSame([[1], [2], [3]], $chunks);
    }

    public function testToArray(): void
    {
        $items = \range(1, 26);
        $collection = new IntegerCollection($items);
        static::assertSame($items, $collection->asArray());
    }

    public function testReverse(): void
    {
        $items = \range(1, 26);
        $collection = new IntegerCollection($items);
        $items = \range(26, 1, -1);
        $collection->reverse();
        static::assertSame($items, $collection->asArray());
    }

    public function testSetStateIgnoresItemsThatAreNoArray(): void
    {
        $collection = UsageStructCollection::__set_state([
            'items' => 'no array',
        ]);
        static::assertCount(0, $collection);
    }

    public function testPopAndShiftReturnTheRemovedItem(): void
    {
        $collection = new IntegerCollection([1, 2, 3]);

        static::assertSame(3, $collection->pop());
        static::assertSame(1, $collection->shift());
        static::assertSame([2], $collection->asArray());
    }

    public function testReadingAMissingOffsetReturnsNullWithoutNotice(): void
    {
        $collection = new IntegerCollection([1]);
        $errorReporting = \error_reporting(\E_ALL);

        try {
            static::assertNull($collection->offsetGet(5));
            static::assertNull($collection['missing']);
        } finally {
            \error_reporting($errorReporting);
        }
    }

    public function testMapPassesValueAndKey(): void
    {
        $collection = new IntegerCollection([5, 6]);

        static::assertSame(['5@0', '6@1'], \iterable_to_array($collection->map(
            static fn (int $value, int $key): string => $value . '@' . $key
        )));
    }

    public function testColumnReadsValuesAndKeysByAccessor(): void
    {
        $withMethods = new class() {
            public function id(): string
            {
                return 'method-id';
            }

            public function name(): string
            {
                return 'method';
            }
        };
        $withProperties = new class() {
            public string $id = 'property-id';

            public string $name = 'property';
        };
        $withoutAccessor = new class() {
        };
        $items = [
            ['id' => 'array-id', 'name' => 'array'],
            ['other' => 'value'],
            $withMethods,
            $withProperties,
            $withoutAccessor,
            'scalar',
        ];
        $collection = new class($items) extends AbstractCollection {
            protected function isValidItem($item): bool
            {
                return true;
            }
        };

        static::assertSame([
            ['array-id', 'array'],
            [1, ['other' => 'value']],
            ['method-id', 'method'],
            ['property-id', 'property'],
            [4, $withoutAccessor],
            [5, 'scalar'],
        ], $this->collectPairs($collection->column('name', 'id')));
        static::assertSame([
            [0, 'array'],
            [1, ['other' => 'value']],
            [2, 'method'],
            [3, 'property'],
            [4, $withoutAccessor],
            [5, 'scalar'],
        ], $this->collectPairs($collection->column('name')));
    }

    public function testColumnUsesOverriddenAccessor(): void
    {
        $collection = new class([1, 2]) extends AbstractCollection {
            protected function isValidItem($item): bool
            {
                return \is_int($item);
            }

            protected function executeAccessor($item, ?string $accessor, $fallback)
            {
                return $accessor . $item;
            }
        };

        static::assertSame([
            'key1' => 'value1',
            'key2' => 'value2',
        ], \iterable_to_array($collection->column('value', 'key')));
    }

    public function testFilterValidKeepsKeys(): void
    {
        $collection = new class() extends AbstractCollection {
            public function filterValidItems(iterable $items): array
            {
                return \iterable_to_array($this->filterValid($items));
            }

            protected function isValidItem($item): bool
            {
                return \is_int($item);
            }
        };

        static::assertSame(['a' => 1, 'c' => 3], $collection->filterValidItems([
            'a' => 1,
            'b' => 'two',
            'c' => 3,
        ]));
    }

    public function testWithoutItemsReturnsAnEmptyCollectionOfTheSameType(): void
    {
        $collection = new IntegerCollection([1, 2]);
        $emptyCollection = $collection->withoutItems();

        static::assertInstanceOf(IntegerCollection::class, $emptyCollection);
        static::assertCount(0, $emptyCollection);
        static::assertCount(2, $collection);
    }

    public function testGroupByType(): void
    {
        $first = new SerializationDatasetEntity();
        $second = new SerializationDatasetEntity();
        $other = new class() extends SerializationDatasetEntity {
        };
        $collection = new UsageStructCollection([$first, $other, $second]);

        $groups = \iterable_to_array($collection->groupByType());

        static::assertSame([SerializationDatasetEntity::class, \get_class($other)], \array_keys($groups));
        static::assertInstanceOf(DatasetEntityCollection::class, $groups[SerializationDatasetEntity::class]);
        static::assertSame([$first, $second], $groups[SerializationDatasetEntity::class]->asArray());
        static::assertSame([$other], $groups[\get_class($other)]->asArray());
    }

    public function testTypedCollectionOnlyAcceptsItsType(): void
    {
        $other = new class() extends SerializationDatasetEntity {
        };
        $collection = new TypedDatasetEntityCollection(\get_class($other), [
            new SerializationDatasetEntity(),
            $other,
        ]);

        static::assertSame(\get_class($other), $collection->getType());
        static::assertSame([$other], $collection->asArray());
    }

    /**
     * @return iterable<string, array<int, array<int, DatasetEntityContract>>>
     */
    public function provideValidItems(): iterable
    {
        yield SerializationDatasetEntity::class => [[new SerializationDatasetEntity()]];
    }

    /**
     * @return iterable<string, array<int, array<int, object>>>
     */
    public function provideInvalidObjectItems(): iterable
    {
        yield \DateTime::class => [[new \DateTime()]];
        yield \DateInterval::class => [[new \DateInterval('P1D')]];
        yield \Exception::class => [[new \Exception()]];
    }

    private function collectPairs(iterable $iterable): array
    {
        $result = [];

        foreach ($iterable as $key => $value) {
            $result[] = [$key, $value];
        }

        return $result;
    }
}
