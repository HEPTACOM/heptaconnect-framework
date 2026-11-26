<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Portal;

use Heptacom\HeptaConnect\Core\Portal\PortalConfiguration;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Core\Portal\PortalConfiguration
 */
final class PortalConfigurationTest extends TestCase
{
    private const CONFIGURATION = [
        'name' => 'value',
        'nested' => [
            'deeper' => [
                'leaf' => 42,
            ],
            'list' => ['a', 'b'],
        ],
        'empty' => null,
    ];

    public function testNestedValuesAreAccessibleByTheirDottedPath(): void
    {
        $configuration = new PortalConfiguration(self::CONFIGURATION);

        static::assertSame(self::CONFIGURATION, $configuration->get(''));
        static::assertSame('value', $configuration->get('name'));
        static::assertSame(self::CONFIGURATION['nested'], $configuration->get('nested'));
        static::assertSame(['leaf' => 42], $configuration->get('nested.deeper'));
        static::assertSame(42, $configuration->get('nested.deeper.leaf'));
        static::assertSame('b', $configuration->get('nested.list.1'));
        static::assertSame([
            '',
            'name',
            'nested',
            'empty',
            'nested.deeper',
            'nested.list',
            'nested.deeper.leaf',
            'nested.list.0',
            'nested.list.1',
        ], $configuration->keys());
    }

    public function testUnknownPathsAreReportedAsMissing(): void
    {
        $this->iniSet('error_reporting', (string) \E_ALL);

        $configuration = new PortalConfiguration(self::CONFIGURATION);

        static::assertNull($configuration->get('unknown'));
        static::assertNull($configuration->get('nested.deeper.leaf.unknown'));
        static::assertFalse($configuration->has('unknown'));
        static::assertFalse($configuration->has('empty'));
        static::assertTrue($configuration->has('name'));
        static::assertTrue($configuration->has('nested.deeper'));
    }

    public function testAnEmptyConfigurationOnlyHasTheRootPath(): void
    {
        $configuration = new PortalConfiguration([]);

        static::assertSame([''], $configuration->keys());
        static::assertSame([], $configuration->get(''));
    }
}
