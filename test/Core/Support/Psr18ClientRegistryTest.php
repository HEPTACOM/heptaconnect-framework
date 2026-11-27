<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Support;

use Heptacom\HeptaConnect\Core\Support\Psr18ClientRegistry;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Support\Psr18ClientRegistry
 */
final class Psr18ClientRegistryTest extends TestCase
{
    public function testGivenClientIsUsed(): void
    {
        $client = $this->createMock(ClientInterface::class);

        static::assertSame($client, (new Psr18ClientRegistry($client))->getClient());
    }

    public function testMissingClientIsDiscovered(): void
    {
        static::assertInstanceOf(ClientInterface::class, (new Psr18ClientRegistry())->getClient());
    }
}
