<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Portal\ServiceContainerCompilerPass;

use Heptacom\HeptaConnect\Core\Portal\ServiceContainerCompilerPass\AddHttpMiddlewareClientCompilerPass;
use Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass\HttpClientMiddleware;
use Heptacom\HeptaConnect\Core\Web\Http\HttpMiddlewareClient;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * @covers \Heptacom\HeptaConnect\Core\Portal\ServiceContainerCompilerPass\AddHttpMiddlewareClientCompilerPass
 */
final class AddHttpMiddlewareClientCompilerPassTest extends TestCase
{
    public function testHttpClientMiddlewaresAreTagged(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('123', new Definition());
        $container->setDefinition('middleware.by-class', new Definition(HttpClientMiddleware::class));
        $container->setDefinition(HttpClientMiddleware::class, new Definition());
        $container->setDefinition('other', new Definition(\ArrayObject::class));
        $container->setDefinition('missing', new Definition(__NAMESPACE__ . '\\MissingClass'));

        (new AddHttpMiddlewareClientCompilerPass())->process($container);

        $tag = AddHttpMiddlewareClientCompilerPass::SERVICE_TAG;

        static::assertSame('heptaconnect.http.client.middleware', $tag);
        static::assertTrue($container->getDefinition('middleware.by-class')->hasTag($tag));
        static::assertTrue($container->getDefinition(HttpClientMiddleware::class)->hasTag($tag));
        static::assertFalse($container->getDefinition('123')->hasTag($tag));
        static::assertFalse($container->getDefinition('other')->hasTag($tag));
        static::assertFalse($container->getDefinition('missing')->hasTag($tag));
    }

    public function testMiddlewareClientDecoratesTheHttpClientWithTheTaggedMiddlewares(): void
    {
        $container = new ContainerBuilder();

        (new AddHttpMiddlewareClientCompilerPass())->process($container);

        static::assertTrue($container->hasDefinition(HttpMiddlewareClient::class));

        $definition = $container->getDefinition(HttpMiddlewareClient::class);

        static::assertSame(HttpMiddlewareClient::class, $definition->getClass());
        static::assertSame(ClientInterface::class, ($definition->getDecoratedService() ?? [])[0] ?? null);

        $arguments = $definition->getArguments();

        static::assertCount(2, $arguments);
        static::assertInstanceOf(Reference::class, $arguments[0]);
        static::assertSame(HttpMiddlewareClient::class . '.inner', (string) $arguments[0]);
        static::assertInstanceOf(TaggedIteratorArgument::class, $arguments[1]);
        static::assertSame(AddHttpMiddlewareClientCompilerPass::SERVICE_TAG, $arguments[1]->getTag());
    }
}
