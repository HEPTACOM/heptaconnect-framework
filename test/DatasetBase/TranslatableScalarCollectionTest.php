<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Dataset\Base\Test;

use Heptacom\HeptaConnect\Dataset\Base\ScalarCollection\IntegerCollection;
use Heptacom\HeptaConnect\Dataset\Base\ScalarCollection\StringCollection;
use Heptacom\HeptaConnect\Dataset\Base\Translatable\AbstractTranslatable;
use Heptacom\HeptaConnect\Dataset\Base\Translatable\ScalarCollection\TranslatableBooleanCollection;
use Heptacom\HeptaConnect\Dataset\Base\Translatable\ScalarCollection\TranslatableDateCollection;
use Heptacom\HeptaConnect\Dataset\Base\Translatable\ScalarCollection\TranslatableDateTimeCollection;
use Heptacom\HeptaConnect\Dataset\Base\Translatable\ScalarCollection\TranslatableFloatCollection;
use Heptacom\HeptaConnect\Dataset\Base\Translatable\ScalarCollection\TranslatableIntegerCollection;
use Heptacom\HeptaConnect\Dataset\Base\Translatable\ScalarCollection\TranslatableStringCollection;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\ScalarCollection\IntegerCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\ScalarCollection\StringCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Translatable\AbstractTranslatable
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Translatable\ScalarCollection\AbstractTranslatableScalarCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Translatable\ScalarCollection\TranslatableBooleanCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Translatable\ScalarCollection\TranslatableDateCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Translatable\ScalarCollection\TranslatableDateTimeCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Translatable\ScalarCollection\TranslatableFloatCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Translatable\ScalarCollection\TranslatableIntegerCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Translatable\ScalarCollection\TranslatableStringCollection
 */
final class TranslatableScalarCollectionTest extends TestCase
{
    /**
     * @dataProvider provideTranslatableCollections
     */
    public function testNonNullableFallback(AbstractTranslatable $translatable): void
    {
        static::assertNotNull($translatable->getFallback());
        static::assertNotNull($translatable->getTranslation('any-key', true));
        static::assertNotNull($translatable->getTranslation('any-key', false));
    }

    public function provideTranslatableCollections(): iterable
    {
        yield [new TranslatableBooleanCollection()];
        yield [new TranslatableDateCollection()];
        yield [new TranslatableDateTimeCollection()];
        yield [new TranslatableFloatCollection()];
        yield [new TranslatableIntegerCollection()];
        yield [new TranslatableStringCollection()];
    }

    public function testMissingTranslationIsCreatedAndKept(): void
    {
        $translatable = new TranslatableStringCollection();
        $fallback = $translatable->getFallback();

        $created = $translatable->getTranslation('de-DE');

        static::assertInstanceOf(StringCollection::class, $created);
        static::assertNotSame($fallback, $created);
        static::assertSame(['de-DE'], $translatable->getLocaleKeys());
        static::assertSame($created, $translatable->getTranslation('de-DE'));
        static::assertSame($created, $translatable->getTranslation('de-DE', true));
        static::assertSame($fallback, $translatable->getTranslation('en-GB', true));
        static::assertSame($fallback, $translatable->getFallback());
        static::assertSame(['de-DE'], $translatable->getLocaleKeys());
    }

    public function testOnlyValuesOfTheCollectionTypeAreAccepted(): void
    {
        $translatable = new TranslatableStringCollection();
        $fallback = new StringCollection(['fallback']);
        $translation = new StringCollection(['translation']);

        $translatable->setFallback($fallback);
        $translatable->setFallback(new IntegerCollection([1]));
        $translatable->setTranslation('de-DE', $translation);
        $translatable->setTranslation('en-GB', new IntegerCollection([1]));

        static::assertSame($fallback, $translatable->getFallback());
        static::assertSame(['de-DE'], $translatable->getLocaleKeys());
        static::assertSame($translation, $translatable->getTranslation('de-DE'));
    }

    /**
     * @dataProvider provideFallbackRemovals
     */
    public function testTranslationsAreValidatedWithoutFallback(callable $removeFallback): void
    {
        $translatable = new TranslatableStringCollection();
        $created = $translatable->getTranslation('de-DE');
        $translation = new StringCollection(['translation']);

        $removeFallback($translatable);

        static::assertSame($created, $translatable->getTranslation('de-DE'));
        static::assertInstanceOf(StringCollection::class, $translatable->getTranslation('fr-FR'));

        $translatable->setTranslation('en-GB', $translation);
        $translatable->setTranslation('nl-NL', new IntegerCollection([1]));

        static::assertSame(['de-DE', 'fr-FR', 'en-GB'], $translatable->getLocaleKeys());
        static::assertSame($translation, $translatable->getTranslation('en-GB'));
        static::assertInstanceOf(StringCollection::class, $translatable->getFallback());
        static::assertCount(0, $translatable->getFallback());

        $fallback = new StringCollection(['fallback']);
        $removeFallback($translatable);
        $translatable->setFallback($fallback);

        static::assertSame($fallback, $translatable->getFallback());
    }

    public function provideFallbackRemovals(): iterable
    {
        yield 'removed' => [static fn (TranslatableStringCollection $translatable) => $translatable->removeFallback()];
        yield 'set to null' => [static fn (TranslatableStringCollection $translatable) => $translatable->setFallback(null)];
        yield 'deprecated default key' => [static fn (TranslatableStringCollection $translatable) => $translatable->removeTranslation('default')];
    }
}
