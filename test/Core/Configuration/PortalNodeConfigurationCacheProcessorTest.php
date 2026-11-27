<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Configuration;

use Heptacom\HeptaConnect\Core\Configuration\PortalNodeConfigurationCacheProcessor;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

/**
 * @covers \Heptacom\HeptaConnect\Core\Configuration\PortalNodeConfigurationCacheProcessor
 */
final class PortalNodeConfigurationCacheProcessorTest extends TestCase
{
    private ArrayAdapter $cache;

    private PortalNodeKeyInterface $portalNodeKey;

    private PortalNodeConfigurationCacheProcessor $processor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cache = new ArrayAdapter();
        $this->portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $withoutAlias = $this->createMock(PortalNodeKeyInterface::class);
        $this->portalNodeKey->method('withoutAlias')->willReturn($withoutAlias);

        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $storageKeyGenerator->method('serialize')
            ->with($withoutAlias)
            ->willReturn('Portal{Node}(1)/2\\3@4:5');

        $this->processor = new PortalNodeConfigurationCacheProcessor($this->cache, $storageKeyGenerator);
    }

    public function testReadConfigurationIsCachedUnderTheSerializedPortalNodeKey(): void
    {
        $reads = 0;
        $read = static function () use (&$reads): array {
            ++$reads;

            return ['limit' => 10, 'offset' => 20];
        };

        static::assertSame(['limit' => 10, 'offset' => 20], $this->processor->read($this->portalNodeKey, $read));
        static::assertSame(['limit' => 10, 'offset' => 20], $this->processor->read($this->portalNodeKey, $read));
        static::assertSame(1, $reads);
        static::assertSame(['limit' => 10, 'offset' => 20], $this->cache->getItem('config.cache.PortalNode12345')->get());
    }

    public function testWritingInvalidatesTheCachedConfiguration(): void
    {
        $this->processor->read($this->portalNodeKey, static fn (): array => ['limit' => 10]);

        $written = null;
        $this->processor->write($this->portalNodeKey, ['limit' => 20], static function (array $payload) use (&$written): void {
            $written = $payload;
        });

        static::assertSame(['limit' => 20], $written);
        static::assertFalse($this->cache->hasItem('config.cache.PortalNode12345'));
        static::assertSame(['limit' => 20], $this->processor->read($this->portalNodeKey, static fn (): array => ['limit' => 20]));
    }

    public function testWritingWithoutCachedConfigurationPassesThePayloadOn(): void
    {
        $written = null;
        $this->processor->write($this->portalNodeKey, ['limit' => 20], static function (array $payload) use (&$written): void {
            $written = $payload;
        });

        static::assertSame(['limit' => 20], $written);
        static::assertFalse($this->cache->hasItem('config.cache.PortalNode12345'));
    }
}
