<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Portal\ServiceContainerCompilerPass;

use Heptacom\HeptaConnect\Core\Portal\ServiceContainerCompilerPass\AddHttpMiddlewareCollectorCompilerPass;
use Heptacom\HeptaConnect\Core\Support\HttpMiddlewareCollector;
use Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass\HttpHandlerMiddleware;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

/**
 * @covers \Heptacom\HeptaConnect\Core\Portal\ServiceContainerCompilerPass\AddHttpMiddlewareCollectorCompilerPass
 */
final class AddHttpMiddlewareCollectorCompilerPassTest extends TestCase
{
    public function testHttpHandlerMiddlewaresAreTaggedAndCollected(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('123', new Definition());
        $container->setDefinition('middleware.by-class', new Definition(HttpHandlerMiddleware::class));
        $container->setDefinition(HttpHandlerMiddleware::class, new Definition());
        $container->setDefinition('other', new Definition(\ArrayObject::class));
        $container->setDefinition('missing', new Definition(__NAMESPACE__ . '\\MissingClass'));

        (new AddHttpMiddlewareCollectorCompilerPass())->process($container);

        $tag = AddHttpMiddlewareCollectorCompilerPass::SERVICE_TAG;

        static::assertSame('heptaconnect.http.handler.middleware', $tag);
        static::assertTrue($container->getDefinition('middleware.by-class')->hasTag($tag));
        static::assertTrue($container->getDefinition(HttpHandlerMiddleware::class)->hasTag($tag));
        static::assertFalse($container->getDefinition('123')->hasTag($tag));
        static::assertFalse($container->getDefinition('other')->hasTag($tag));
        static::assertFalse($container->getDefinition('missing')->hasTag($tag));

        static::assertTrue($container->hasDefinition(HttpMiddlewareCollector::class));

        $definition = $container->getDefinition(HttpMiddlewareCollector::class);

        static::assertSame(HttpMiddlewareCollector::class, $definition->getClass());

        $arguments = $definition->getArguments();

        static::assertCount(1, $arguments);
        static::assertInstanceOf(TaggedIteratorArgument::class, $arguments[0]);
        static::assertSame($tag, $arguments[0]->getTag());
    }
}
