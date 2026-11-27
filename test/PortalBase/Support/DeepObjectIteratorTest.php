<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Support;

use Heptacom\HeptaConnect\Portal\Base\Support\Contract\DeepObjectIteratorContract;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\ChildClass;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\FirstEntity;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\FirstEntityCollection;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\FirstEntityCollectionWithOtherProperties;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\ParentClass;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\ParentClassWithPrivateObject;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\SecondEntity;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\AttachmentCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AttachmentAwareTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Support\Contract\DeepObjectIteratorContract
 */
final class DeepObjectIteratorTest extends TestCase
{
    public function testDeepObjectIterator(): void
    {
        $deepObjectIterator = new DeepObjectIteratorContract();

        $firstEntity = new FirstEntity();
        $secondEntity = new SecondEntity();
        $firstEntity->attach($secondEntity);

        $list1 = \iterable_to_array(
            $deepObjectIterator->iterate($firstEntity)
        );

        static::assertContains($firstEntity, $list1);
        static::assertContains($secondEntity, $list1);

        $firstEntityA = new FirstEntity();
        $firstEntityB = new FirstEntity();
        $firstEntityC = new FirstEntity();

        $firstEntityCollection = new FirstEntityCollection([
            $firstEntityA,
            $firstEntityB,
            $firstEntityC,
        ]);

        $list2 = \iterable_to_array(
            $deepObjectIterator->iterate($firstEntityCollection)
        );

        static::assertContains($firstEntityA, $list2);
        static::assertContains($firstEntityB, $list2);
        static::assertContains($firstEntityC, $list2);
        static::assertContains($firstEntityCollection, $list2);

        $firstEntityCollectionWithOtherProperties = new FirstEntityCollectionWithOtherProperties([
            $firstEntityA,
            $firstEntityB,
            $firstEntityC,
        ]);

        $firstEntityCollectionWithOtherProperties->setSecondEntity($secondEntity);

        $list3 = \iterable_to_array(
            $deepObjectIterator->iterate($firstEntityCollectionWithOtherProperties)
        );

        static::assertContains($firstEntityA, $list3);
        static::assertContains($firstEntityB, $list3);
        static::assertContains($firstEntityC, $list3);
        static::assertContains($secondEntity, $list3);
        static::assertContains($firstEntityCollectionWithOtherProperties, $list3);
    }

    public function testParentIteration(): void
    {
        $deepObjectIterator = new DeepObjectIteratorContract();

        $childItems = \iterable_to_array($deepObjectIterator->iterate(new ChildClass()));
        $parentClass = new ParentClass();
        $parentItems = \iterable_to_array($deepObjectIterator->iterate($parentClass));

        static::assertNotSame([], $childItems);
        static::assertNotSame([], $parentItems);

        foreach ($parentItems as $parentItem) {
            if ($parentItem === $parentClass) {
                continue;
            }

            static::assertContains($parentItem, $childItems);
        }
    }

    public function testIterablesAreTraversed(): void
    {
        $first = new \stdClass();
        $second = new \stdClass();

        static::assertSame([$first, $second], \iterable_to_array(
            (new DeepObjectIteratorContract())->iterate([$first, [$second]]),
            false
        ));
    }

    public function testEveryObjectIsYieldedOnce(): void
    {
        $first = new \stdClass();
        $second = new \stdClass();
        $first->second = $second;

        static::assertSame([$first, $second], \iterable_to_array(
            (new DeepObjectIteratorContract())->iterate([$first, $first, $second]),
            false
        ));
    }

    public function testPropertiesAreReadOnEveryIteration(): void
    {
        $deepObjectIterator = new DeepObjectIteratorContract();
        $first = new \ArrayObject();
        $second = new \ArrayObject();
        $holder = new class($first, $second) {
            private object $first;

            private object $second;

            public function __construct(object $first, object $second)
            {
                $this->first = $first;
                $this->second = $second;
            }
        };
        $errorReporting = \error_reporting(\E_ALL);

        try {
            $firstIteration = \iterable_to_array($deepObjectIterator->iterate($holder), false);
            $secondIteration = \iterable_to_array($deepObjectIterator->iterate($holder), false);
        } finally {
            \error_reporting($errorReporting);
        }

        static::assertSame([$holder, $first, $second], $firstIteration);
        static::assertSame([$holder, $first, $second], $secondIteration);
    }

    public function testPrivatePropertiesOfParentClassesAreTraversed(): void
    {
        $privateObject = new \stdClass();
        $child = new class($privateObject) extends ParentClassWithPrivateObject {
        };

        static::assertSame([$child, $privateObject], \iterable_to_array(
            (new DeepObjectIteratorContract())->iterate($child),
            false
        ));
    }
}
