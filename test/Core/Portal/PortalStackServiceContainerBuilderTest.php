<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Portal;

use Composer\Autoload\ClassLoader;
use Heptacom\HeptaConnect\Core\Component\LogMessage;
use Heptacom\HeptaConnect\Core\Configuration\Contract\ConfigurationServiceInterface;
use Heptacom\HeptaConnect\Core\Portal\Exception\DelegatingLoaderLoadException as LegacyDelegatingLoaderLoadException;
use Heptacom\HeptaConnect\Core\Portal\File\Filesystem\Contract\FilesystemFactoryInterface;
use Heptacom\HeptaConnect\Core\Portal\FlowComponentRegistry;
use Heptacom\HeptaConnect\Core\Portal\PortalStackServiceContainerBuilder;
use Heptacom\HeptaConnect\Core\Portal\PortalStorageFactory;
use Heptacom\HeptaConnect\Core\Storage\Contract\RequestStorageContract;
use Heptacom\HeptaConnect\Core\Storage\Filesystem\FilesystemFactory;
use Heptacom\HeptaConnect\Core\Support\HttpMiddlewareCollector;
use Heptacom\HeptaConnect\Core\Support\Psr17FactoryRegistry;
use Heptacom\HeptaConnect\Core\Support\Psr18ClientRegistry;
use Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\BrokenExtension\BrokenExtension;
use Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\FirstExtension\FirstExtension;
use Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\MultiNamespace\Library\LibraryService;
use Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\MultiNamespace\Portal\MultiNamespacePortal;
use Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\Portal\ConfiguredService;
use Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\Portal\ContainerBuilderEmitter;
use Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\Portal\ContainerBuilderExplorer;
use Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\Portal\ContainerBuilderHttpHandler;
use Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\Portal\ContainerBuilderPortal;
use Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\Portal\ContainerBuilderReceiver;
use Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\Portal\ContainerBuilderStatusReporter;
use Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\Portal\Resources\config\ConfigDirectoryService;
use Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\SecondExtension\SecondExtension;
use Heptacom\HeptaConnect\Core\Test\Fixture\ContainerBuilder\SecondExtension\SecondExtensionStatusReporter;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarStatusReporter;
use Heptacom\HeptaConnect\Core\Test\Fixture\HttpClientInterfaceDecorator;
use Heptacom\HeptaConnect\Core\Web\Http\Contract\HttpHandlerUrlProviderFactoryInterface;
use Heptacom\HeptaConnect\Core\Web\Http\Contract\HttpHandleServiceInterface;
use Heptacom\HeptaConnect\Core\Web\Http\HttpClient;
use Heptacom\HeptaConnect\Portal\Base\File\FileReferenceResolverContract;
use Heptacom\HeptaConnect\Portal\Base\File\Filesystem\Contract\FilesystemInterface;
use Heptacom\HeptaConnect\Portal\Base\Flow\DirectEmission\DirectEmissionFlowContract;
use Heptacom\HeptaConnect\Portal\Base\Parallelization\Contract\ResourceLockingContract;
use Heptacom\HeptaConnect\Portal\Base\Parallelization\Support\ResourceLockFacade;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\ConfigurationContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalStorageInterface;
use Heptacom\HeptaConnect\Portal\Base\Portal\Exception\DelegatingLoaderLoadException;
use Heptacom\HeptaConnect\Portal\Base\Portal\PortalExtensionCollection;
use Heptacom\HeptaConnect\Portal\Base\Profiling\ProfilerContract;
use Heptacom\HeptaConnect\Portal\Base\Profiling\ProfilerFactoryContract;
use Heptacom\HeptaConnect\Portal\Base\Publication\Contract\PublisherInterface;
use Heptacom\HeptaConnect\Portal\Base\Serialization\Contract\NormalizationRegistryContract;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterContract;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReportingContextInterface;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\StatusReporterStack;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\Support\Contract\DeepCloneContract;
use Heptacom\HeptaConnect\Portal\Base\Support\Contract\DeepObjectIteratorContract;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpClientContract;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpClientMiddlewareInterface;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\Psr7MessageCurlShellFormatterContract;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\Psr7MessageFormatterContract;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\Psr7MessageMultiPartFormDataBuilderInterface;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\Psr7MessageRawHttpFormatterContract;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerUrlProviderInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract;
use HeptacomFixture\Portal\A\AutomaticService\ExceptionNotInContainer;
use HeptacomFixture\Portal\A\AutomaticService\InboundHttpMiddleware;
use HeptacomFixture\Portal\A\AutomaticService\OutboundHttpMiddleware;
use HeptacomFixture\Portal\A\Dto\ShouldNotBeAService;
use HeptacomFixture\Portal\A\ManualService\ExceptionInContainer;
use HeptacomFixture\Portal\A\Portal;
use HeptacomFixture\Portal\Extension\PortalExtension;
use League\Flysystem\FilesystemInterface as FlysystemFilesystemInterface;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * @covers \Heptacom\HeptaConnect\Core\Component\LogMessage
 * @covers \Heptacom\HeptaConnect\Core\File\FileReferenceFactory
 * @covers \Heptacom\HeptaConnect\Core\Portal\Exception\DelegatingLoaderLoadException
 * @covers \Heptacom\HeptaConnect\Core\Portal\Exception\ServiceNotInstantiable
 * @covers \Heptacom\HeptaConnect\Core\Portal\Exception\ServiceNotInstantiableEndlessLoopDetected
 * @covers \Heptacom\HeptaConnect\Core\Portal\FlowComponentRegistry
 * @covers \Heptacom\HeptaConnect\Core\Portal\PortalConfiguration
 * @covers \Heptacom\HeptaConnect\Core\Portal\PortalLogger
 * @covers \Heptacom\HeptaConnect\Core\Portal\PortalStackServiceContainerBuilder
 * @covers \Heptacom\HeptaConnect\Core\Portal\ServiceContainerCompilerPass\AddHttpMiddlewareClientCompilerPass
 * @covers \Heptacom\HeptaConnect\Core\Portal\ServiceContainerCompilerPass\AddHttpMiddlewareCollectorCompilerPass
 * @covers \Heptacom\HeptaConnect\Core\Portal\ServiceContainerCompilerPass\AddPortalConfigurationBindingsCompilerPass
 * @covers \Heptacom\HeptaConnect\Core\Portal\ServiceContainerCompilerPass\AllDefinitionDefaultsCompilerPass
 * @covers \Heptacom\HeptaConnect\Core\Portal\ServiceContainerCompilerPass\BuildDefinitionForFlowComponentRegistryCompilerPass
 * @covers \Heptacom\HeptaConnect\Core\Portal\ServiceContainerCompilerPass\RemoveAutoPrototypedDefinitionsCompilerPass
 * @covers \Heptacom\HeptaConnect\Core\Support\HttpMiddlewareCollector
 * @covers \Heptacom\HeptaConnect\Core\Support\Psr17FactoryRegistry
 * @covers \Heptacom\HeptaConnect\Core\Support\Psr18ClientRegistry
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\HttpKernel
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\HttpMiddlewareClient
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Builder\StatusReporterBuilder
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Component\StatusReporter
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\FlowComponent
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Support\TokenPriorityTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Builder\Token\StatusReporterToken
 * @covers \Heptacom\HeptaConnect\Portal\Base\Emission\EmitterCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Exploration\ExplorerCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Parallelization\Support\ResourceLockFacade
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PackageContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PathMethodsTrait
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Exception\DelegatingLoaderLoadException
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\PackageCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\PortalExtensionCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Reception\ReceiverCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\StatusReporting\StatusReporterCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\StatusReporting\StatusReporterStack
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerCollection
 */
final class PortalStackServiceContainerBuilderTest extends TestCase
{
    private ClassLoader $classLoader;

    protected function setUp(): void
    {
        parent::setUp();

        $this->classLoader = new ClassLoader();
        $this->classLoader->addPsr4('HeptacomFixture\\Portal\\A\\', __DIR__ . '/../../../test-composer-integration/portal-package/src/');
        $this->classLoader->addPsr4('HeptacomFixture\\Portal\\AdditionalPackage\\', __DIR__ . '/../../../test-composer-integration/package-package/src/');
        $this->classLoader->addPsr4('HeptacomFixture\\Portal\\Extension\\', __DIR__ . '/../../../test-composer-integration/portal-package-extension/src/');
        $this->classLoader->register();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->classLoader->unregister();
    }

    public function testServiceRetrieval(): void
    {
        $requestFactory = $this->createMock(RequestFactoryInterface::class);
        $responseFactory = $this->createMock(ResponseFactoryInterface::class);
        $serverRequestFactory = $this->createMock(ServerRequestFactoryInterface::class);
        $streamFactory = $this->createMock(StreamFactoryInterface::class);
        $uploadedFileFactory = $this->createMock(UploadedFileFactoryInterface::class);
        $uriFactory = $this->createMock(UriFactoryInterface::class);

        $psr17FactoryRegistry = $this->createMock(Psr17FactoryRegistry::class);
        $psr17FactoryRegistry->method('getRequestFactory')->willReturn($requestFactory);
        $psr17FactoryRegistry->method('getResponseFactory')->willReturn($responseFactory);
        $psr17FactoryRegistry->method('getServerRequestFactory')->willReturn($serverRequestFactory);
        $psr17FactoryRegistry->method('getStreamFactory')->willReturn($streamFactory);
        $psr17FactoryRegistry->method('getUploadedFileFactory')->willReturn($uploadedFileFactory);
        $psr17FactoryRegistry->method('getUriFactory')->willReturn($uriFactory);

        $psr18Client = $this->createMock(ClientInterface::class);
        $psr18Client->expects(static::once())->method('sendRequest');
        $psr18ClientRegistry = $this->createMock(Psr18ClientRegistry::class);
        $psr18ClientRegistry->method('getClient')->willReturn($psr18Client);

        $container = $this->getContainerBuilder($psr17FactoryRegistry, $psr18ClientRegistry);
        $container->compile();

        static::assertTrue($container->has(ClientInterface::class));
        static::assertTrue($container->has(ConfigurationContract::class));
        static::assertTrue($container->has(DeepCloneContract::class));
        static::assertTrue($container->has(DeepObjectIteratorContract::class));
        static::assertTrue($container->has(DirectEmissionFlowContract::class));
        static::assertTrue($container->has(FilesystemInterface::class));
        static::assertTrue($container->has(FlysystemFilesystemInterface::class));
        static::assertTrue($container->has(LoggerInterface::class));
        static::assertTrue($container->has(NormalizationRegistryContract::class));
        static::assertTrue($container->has(PortalContract::class));
        static::assertTrue($container->has(PortalExtensionCollection::class));
        static::assertTrue($container->has(PortalNodeKeyInterface::class));
        static::assertTrue($container->has(PortalStorageInterface::class));
        static::assertTrue($container->has(ProfilerContract::class));
        static::assertTrue($container->has(PublisherInterface::class));
        static::assertTrue($container->has(RequestFactoryInterface::class));
        static::assertTrue($container->has(ResourceLockFacade::class));
        static::assertTrue($container->has(UriFactoryInterface::class));
        static::assertTrue($container->has(HttpClientContract::class));
        static::assertTrue($container->has(Psr17FactoryRegistry::class));
        static::assertTrue($container->has(Psr18ClientRegistry::class));

        static::assertSame($requestFactory, $container->get(RequestFactoryInterface::class));
        static::assertSame($responseFactory, $container->get(ResponseFactoryInterface::class));
        static::assertSame($serverRequestFactory, $container->get(ServerRequestFactoryInterface::class));
        static::assertSame($streamFactory, $container->get(StreamFactoryInterface::class));
        static::assertSame($uploadedFileFactory, $container->get(UploadedFileFactoryInterface::class));
        static::assertSame($uriFactory, $container->get(UriFactoryInterface::class));

        $actualPsr18Client = $container->get(ClientInterface::class);
        $actualPsr18Client->sendRequest($this->createMock(RequestInterface::class));

        static::assertTrue($container->has(HttpHandlerUrlProviderInterface::class));

        static::assertTrue($container->has(FlowComponentRegistry::class));

        static::assertTrue($container->has(ExceptionInContainer::class));
        static::assertFalse($container->has(ExceptionNotInContainer::class));

        static::assertTrue($container->has('manual-service-by-portal'));
        static::assertTrue($container->has('manual-service-by-additional-package'));

        static::assertTrue($container->has(InboundHttpMiddleware::class));
        static::assertTrue($container->has(OutboundHttpMiddleware::class));
        static::assertTrue($container->has(HttpMiddlewareCollector::class));

        static::assertTrue($container->has(Psr7MessageFormatterContract::class));
        static::assertTrue($container->has(Psr7MessageCurlShellFormatterContract::class));
        static::assertTrue($container->has(Psr7MessageRawHttpFormatterContract::class));
        static::assertTrue($container->has(Psr7MessageMultiPartFormDataBuilderInterface::class));

        static::assertInstanceOf(Psr7MessageRawHttpFormatterContract::class, $container->get(Psr7MessageFormatterContract::class));
        /** @var HttpMiddlewareCollector $middlewareCollector */
        $middlewareCollector = $container->get(HttpMiddlewareCollector::class);
        static::assertCount(1, $middlewareCollector);
    }

    public function testServiceDecoration(): void
    {
        $container = $this->getContainerBuilder();
        $container->setDefinition(
            HttpClientInterfaceDecorator::class,
            (new Definition())
                ->setDecoratedService(ClientInterface::class)
                ->setArguments([new Reference(HttpClientInterfaceDecorator::class . '.inner')])
        );
        $container->compile();

        static::assertTrue($container->has(ClientInterface::class));
        static::assertTrue($container->has(HttpClientInterfaceDecorator::class));
        static::assertFalse($container->has(ShouldNotBeAService::class));
    }

    public function testHttpMiddlewareTaggedServices(): void
    {
        $container = $this->getContainerBuilder();

        $mockRequest = $this->createMock(RequestInterface::class);
        $mockResponse = $this->createMock(ResponseInterface::class);

        $httpMiddlewareA = $this->createMock(HttpClientMiddlewareInterface::class);
        $httpMiddlewareA->expects(static::once())->method('process')->willReturnCallback(
            function (RequestInterface $request, ClientInterface $handler) {
                return $handler->sendRequest($request);
            }
        );

        $httpMiddlewareB = $this->createMock(HttpClientMiddlewareInterface::class);
        $httpMiddlewareB->expects(static::once())->method('process')->willReturn($mockResponse);

        $this->setSyntheticServices($container, [
            'mock.http_middleware.a' => $httpMiddlewareA,
            'mock.http_middleware.b' => $httpMiddlewareB,
        ]);

        $container->compile();

        /** @var ClientInterface $httpClient */
        $httpClient = $container->get(ClientInterface::class);

        $actualResponse = $httpClient->sendRequest($mockRequest);

        static::assertSame($mockResponse, $actualResponse);
    }

    public function testHttpMiddlewareTaggedServicesOrder(): void
    {
        $container = $this->getContainerBuilder();

        $mockRequest = $this->createMock(RequestInterface::class);
        $mockResponse = $this->createMock(ResponseInterface::class);

        $httpMiddlewareA = $this->createMock(HttpClientMiddlewareInterface::class);
        $httpMiddlewareA->expects(static::never())->method('process');

        $httpMiddlewareB = $this->createMock(HttpClientMiddlewareInterface::class);
        $httpMiddlewareB->expects(static::once())->method('process')->willReturn($mockResponse);

        $this->setSyntheticServices($container, [
            'mock.http_middleware.b' => $httpMiddlewareB,
            'mock.http_middleware.a' => $httpMiddlewareA,
        ]);

        $container->compile();

        /** @var ClientInterface $httpClient */
        $httpClient = $container->get(ClientInterface::class);

        $actualResponse = $httpClient->sendRequest($mockRequest);

        static::assertSame($mockResponse, $actualResponse);
    }

    public function testFlowComponentPrioritySorting(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $context = $this->createMock(StatusReportingContextInterface::class);

        $container = $this->getContainerBuilder();

        $this->setSyntheticFlowComponent(
            $container,
            new FooBarStatusReporter('a7d966bd-30f8-4ca1-9ac8-38af70947852'),
            'test.flow-component.status-reporter.' . \uniqid(),
            PortalStackServiceContainerBuilder::STATUS_REPORTER_SOURCE_TAG,
            10
        );

        $this->setSyntheticFlowComponent(
            $container,
            new FooBarStatusReporter('2567988f-428b-434c-932c-1c2bb874464d'),
            'test.flow-component.status-reporter.' . \uniqid(),
            PortalStackServiceContainerBuilder::STATUS_REPORTER_SOURCE_TAG,
            -10
        );

        $this->setSyntheticFlowComponent(
            $container,
            new FooBarStatusReporter('aacd0aaa-099f-49d4-9920-6315b8adf6f9'),
            'test.flow-component.status-reporter.' . \uniqid(),
            PortalStackServiceContainerBuilder::STATUS_REPORTER_SOURCE_TAG,
            0
        );

        $this->setSyntheticFlowComponent(
            $container,
            new FooBarStatusReporter('3c28e21e-f9e3-48bd-ac88-d81695acbda8'),
            'test.flow-component.status-reporter.' . \uniqid(),
            PortalStackServiceContainerBuilder::STATUS_REPORTER_SOURCE_TAG,
            1000
        );

        $this->setSyntheticFlowComponent(
            $container,
            new FooBarStatusReporter('78c65ffd-e4eb-4c07-a264-61a9517dbb9a'),
            'test.flow-component.status-reporter.' . \uniqid(),
            PortalStackServiceContainerBuilder::STATUS_REPORTER_SOURCE_TAG,
            1
        );

        $container->compile();

        /** @var FlowComponentRegistry $flowComponentRegistry */
        $flowComponentRegistry = $container->get(FlowComponentRegistry::class);
        $statusReporters = $flowComponentRegistry->getStatusReporters();

        $stack = new StatusReporterStack($statusReporters, $logger);
        $report = $stack->next($context);

        static::assertSame([
            'foo-bar.2567988f-428b-434c-932c-1c2bb874464d' => true,
            'foo-bar.aacd0aaa-099f-49d4-9920-6315b8adf6f9' => true,
            'foo-bar.78c65ffd-e4eb-4c07-a264-61a9517dbb9a' => true,
            'foo-bar.a7d966bd-30f8-4ca1-9ac8-38af70947852' => true,
            'foo-bar.3c28e21e-f9e3-48bd-ac88-d81695acbda8' => true,
        ], $report);
    }

    public function testDefinitionsOfEveryPackageAreTaggedWithTheirSource(): void
    {
        $container = $this->buildFixturePortalContainer();
        $portal = ContainerBuilderPortal::class;

        static::assertSame([
            ContainerBuilderEmitter::class => [
                PortalStackServiceContainerBuilder::EMITTER_SOURCE_TAG => [['source' => $portal]],
            ],
            ContainerBuilderExplorer::class => [
                PortalStackServiceContainerBuilder::EXPLORER_SOURCE_TAG => [['source' => $portal]],
            ],
            ContainerBuilderHttpHandler::class => [
                PortalStackServiceContainerBuilder::WEB_HTTP_HANDLER_SOURCE_TAG => [['source' => $portal]],
            ],
            ContainerBuilderReceiver::class => [
                PortalStackServiceContainerBuilder::RECEIVER_SOURCE_TAG => [['source' => $portal]],
            ],
            ContainerBuilderStatusReporter::class => [
                PortalStackServiceContainerBuilder::STATUS_REPORTER_SOURCE_TAG => [['source' => $portal]],
            ],
            SecondExtensionStatusReporter::class => [
                PortalStackServiceContainerBuilder::STATUS_REPORTER_SOURCE_TAG => [['source' => SecondExtension::class]],
            ],
            'emitter.pre-tagged' => [
                PortalStackServiceContainerBuilder::EMITTER_SOURCE_TAG => [['priority' => 5, 'source' => $portal]],
            ],
            'explorer.by-id' => [
                PortalStackServiceContainerBuilder::EXPLORER_SOURCE_TAG => [['source' => $portal]],
            ],
        ], self::getFlowComponentTags($container));
    }

    public function testDefinitionsOfPackagesAreMarkedAsPortalServices(): void
    {
        $container = $this->buildFixturePortalContainer();

        foreach ([
            ConfiguredService::class,
            ContainerBuilderExplorer::class,
            FirstExtension::class,
            SecondExtension::class,
            SecondExtensionStatusReporter::class,
            '123',
            'emitter.pre-tagged',
        ] as $id) {
            static::assertTrue($container->getDefinition($id)->hasTag(PortalStackServiceContainerBuilder::SERVICE_FROM_A_PORTAL_TAG), $id);
        }

        static::assertFalse($container->getDefinition(LoggerInterface::class)->hasTag(PortalStackServiceContainerBuilder::SERVICE_FROM_A_PORTAL_TAG));
        static::assertFalse($container->hasDefinition(ConfigDirectoryService::class));
        static::assertSame([], $container->findTaggedServiceIds('51f3a91f-900e-4828-a94b-5b3fb0ee7510'));
    }

    public function testEveryNamespaceOfAPackageIsPrototypedWithItsOwnExclusions(): void
    {
        $container = $this->createBuilder()->build(
            new MultiNamespacePortal(),
            new PortalExtensionCollection(),
            $this->createMock(PortalNodeKeyInterface::class)
        );
        $container->compile();

        static::assertInstanceOf(LibraryService::class, $container->get(LibraryService::class));
        static::assertInstanceOf(LibraryService::class, $container->get('multi-namespace.library-service'));
    }

    public function testFlowComponentsOfServicesAndFilesAreRegistered(): void
    {
        $container = $this->buildFixturePortalContainer();
        $container->compile();

        /** @var FlowComponentRegistry $flowComponentRegistry */
        $flowComponentRegistry = $container->get(FlowComponentRegistry::class);

        static::assertSame([
            'container-builder-service',
            'container-builder-file',
            'second-extension',
        ], \array_map(
            static fn (StatusReporterContract $statusReporter): string => $statusReporter->supportsTopic(),
            $flowComponentRegistry->getStatusReporters()->asArray()
        ));
    }

    public function testPortalNodeConfigurationIsBoundToPortalServices(): void
    {
        $configurationService = $this->createMock(ConfigurationServiceInterface::class);
        $configurationService->method('getPortalNodeConfiguration')->willReturn(['greeting' => 'hello']);

        $container = $this->buildFixturePortalContainer(['configurationService' => $configurationService]);
        $container->compile();

        /** @var ConfiguredService $configuredService */
        $configuredService = $container->get(ConfiguredService::class);
        /** @var ConfigurationContract $configuration */
        $configuration = $container->get(ConfigurationContract::class);

        static::assertSame('hello', $configuredService->getGreeting());
        static::assertSame('hello', $configuration->get('greeting'));
        static::assertSame('hello', $container->getParameter('portal_config.greeting'));
    }

    public function testMissingPortalNodeConfigurationIsEmpty(): void
    {
        $configurationService = $this->createMock(ConfigurationServiceInterface::class);
        $configurationService->method('getPortalNodeConfiguration')->willReturn(null);

        $container = $this->buildFixturePortalContainer(['configurationService' => $configurationService]);
        $container->compile();

        /** @var ConfiguredService $configuredService */
        $configuredService = $container->get(ConfiguredService::class);
        /** @var ConfigurationContract $configuration */
        $configuration = $container->get(ConfigurationContract::class);

        static::assertSame('default', $configuredService->getGreeting());
        static::assertSame([''], $configuration->keys());
        static::assertSame([], $configuration->get(''));
    }

    public function testInvalidPortalNodeConfigurationIsLoggedAndTreatedAsEmpty(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $aliasedPortalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('withAlias')->willReturn($aliasedPortalNodeKey);
        $exception = new \RuntimeException('Invalid configuration');
        $configurationService = $this->createMock(ConfigurationServiceInterface::class);
        $configurationService->method('getPortalNodeConfiguration')
            ->with(static::identicalTo($aliasedPortalNodeKey))
            ->willThrowException($exception);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('error')
            ->with(LogMessage::PORTAL_NODE_CONFIGURATION_INVALID(), [
                'portal_node_key' => $aliasedPortalNodeKey,
                'exception' => $exception,
            ]);

        $container = $this->buildFixturePortalContainer([
            'configurationService' => $configurationService,
            'logger' => $logger,
        ], $portalNodeKey);
        $container->compile();

        /** @var ConfiguredService $configuredService */
        $configuredService = $container->get(ConfiguredService::class);

        static::assertSame('default', $configuredService->getGreeting());
    }

    public function testPortalNodeServicesAreBuiltForTheAliasedPortalNodeKey(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $aliasedPortalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $portalNodeKey->method('withAlias')->willReturn($aliasedPortalNodeKey);
        $storageKeyGenerator = $this->createMock(StorageKeyGeneratorContract::class);
        $storageKeyGenerator->method('serialize')
            ->with(static::identicalTo($aliasedPortalNodeKey))
            ->willReturn('portal-node-alias');
        $profiler = $this->createMock(ProfilerContract::class);
        $profilerFactory = $this->createMock(ProfilerFactoryContract::class);
        $profilerFactory->expects(static::once())
            ->method('factory')
            ->with('HeptaConnect\\Portal::portal-node-alias')
            ->willReturn($profiler);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())
            ->method('log')
            ->with('warning', '[portal-node-alias] Message', [
                'foo' => 'bar',
                'portalNodeKey' => $aliasedPortalNodeKey,
            ]);
        $portal = new ContainerBuilderPortal();

        $container = $this->buildFixturePortalContainer([
            'logger' => $logger,
            'profilerFactory' => $profilerFactory,
            'storageKeyGenerator' => $storageKeyGenerator,
        ], $portalNodeKey, $portal);
        $container->compile();

        /** @var LoggerInterface $portalLogger */
        $portalLogger = $container->get(LoggerInterface::class);
        $portalLogger->warning('Message', ['foo' => 'bar']);

        static::assertSame($aliasedPortalNodeKey, $container->get(PortalNodeKeyInterface::class));
        static::assertSame($profiler, $container->get(ProfilerContract::class));
        static::assertSame($portal, $container->get(PortalContract::class));
        static::assertSame($portal, $container->get(ContainerBuilderPortal::class));
    }

    public function testDirectEmissionFlowIsOnlyAvailableWhenSet(): void
    {
        $builder = $this->createBuilder();
        $container = $builder->build(new ContainerBuilderPortal(), new PortalExtensionCollection(), $this->createMock(PortalNodeKeyInterface::class));

        static::assertFalse($container->has(DirectEmissionFlowContract::class));

        $directEmissionFlow = $this->createMock(DirectEmissionFlowContract::class);
        $builder->setDirectEmissionFlow($directEmissionFlow);
        $container = $builder->build(new ContainerBuilderPortal(), new PortalExtensionCollection(), $this->createMock(PortalNodeKeyInterface::class));
        $container->compile();

        static::assertSame($directEmissionFlow, $container->get(DirectEmissionFlowContract::class));
    }

    public function testHttpClientIsConfiguredWithDefaults(): void
    {
        $definition = $this->buildFixturePortalContainer()->getDefinition(HttpClientContract::class);

        static::assertSame(HttpClient::class, $definition->getClass());
        static::assertSame([ClientInterface::class, UriFactoryInterface::class], \array_map(
            static fn (Reference $reference): string => (string) $reference,
            $definition->getArguments()
        ));
        static::assertSame([
            ['withExceptionTriggers', \range(400, 599), true],
            ['withMaxRedirect', [20], true],
            ['withMaxRetry', [2], true],
            ['withMaxWaitTimeout', [], true],
        ], $definition->getMethodCalls());
    }

    public function testServiceDefinitionLoadingErrorsAreThrownAsDeprecatedException(): void
    {
        try {
            $this->createBuilder()->build(
                new ContainerBuilderPortal(),
                new PortalExtensionCollection([new BrokenExtension()]),
                $this->createMock(PortalNodeKeyInterface::class)
            );
        } catch (LegacyDelegatingLoaderLoadException $exception) {
            static::assertSame('Exception when loading container service file from path broken/services.yml', $exception->getMessage());
            static::assertSame(0, $exception->getCode());
            static::assertInstanceOf(DelegatingLoaderLoadException::class, $exception->getPrevious());
            static::assertSame(1700000000, $exception->getPrevious()->getCode());

            return;
        }

        static::fail('The loading error was not thrown');
    }

    public function testFileReferenceResolverHasToBeSet(): void
    {
        $builder = $this->createBuilderWithoutSetterServices();
        $builder->setHttpHandleService($this->createMock(HttpHandleServiceInterface::class));

        $this->expectException(\LogicException::class);
        $this->expectExceptionCode(1795670232);

        $builder->build(new ContainerBuilderPortal(), new PortalExtensionCollection(), $this->createMock(PortalNodeKeyInterface::class));
    }

    public function testHttpHandleServiceHasToBeSet(): void
    {
        $builder = $this->createBuilderWithoutSetterServices();
        $builder->setFileReferenceResolver($this->createMock(FileReferenceResolverContract::class));

        $this->expectException(\LogicException::class);
        $this->expectExceptionCode(1795670233);

        $builder->build(new ContainerBuilderPortal(), new PortalExtensionCollection(), $this->createMock(PortalNodeKeyInterface::class));
    }

    /**
     * @param array<string, object> $dependencies
     */
    private function createBuilder(array $dependencies = []): PortalStackServiceContainerBuilder
    {
        $builder = $this->createBuilderWithoutSetterServices($dependencies);
        $builder->setFileReferenceResolver($this->createMock(FileReferenceResolverContract::class));
        $builder->setHttpHandleService($this->createMock(HttpHandleServiceInterface::class));

        return $builder;
    }

    /**
     * @param array<string, object> $dependencies
     */
    private function createBuilderWithoutSetterServices(array $dependencies = []): PortalStackServiceContainerBuilder
    {
        $httpHandlerUrlProviderFactory = $this->createMock(HttpHandlerUrlProviderFactoryInterface::class);
        $httpHandlerUrlProviderFactory->method('factory')
            ->willReturn($this->createMock(HttpHandlerUrlProviderInterface::class));

        return new PortalStackServiceContainerBuilder(
            $dependencies['logger'] ?? $this->createMock(LoggerInterface::class),
            $this->createMock(NormalizationRegistryContract::class),
            $this->createMock(PortalStorageFactory::class),
            $this->createMock(ResourceLockingContract::class),
            $dependencies['profilerFactory'] ?? $this->createMock(ProfilerFactoryContract::class),
            $dependencies['storageKeyGenerator'] ?? $this->createMock(StorageKeyGeneratorContract::class),
            $this->createMock(FilesystemFactory::class),
            $dependencies['configurationService'] ?? $this->createMock(ConfigurationServiceInterface::class),
            $this->createMock(PublisherInterface::class),
            $httpHandlerUrlProviderFactory,
            $this->createMock(RequestStorageContract::class),
            $this->createMock(FilesystemFactoryInterface::class),
            $this->createMock(Psr7MessageCurlShellFormatterContract::class),
            $this->createMock(Psr7MessageRawHttpFormatterContract::class),
            $this->createMock(Psr7MessageMultiPartFormDataBuilderInterface::class)
        );
    }

    /**
     * @param array<string, object> $dependencies
     */
    private function buildFixturePortalContainer(
        array $dependencies = [],
        ?PortalNodeKeyInterface $portalNodeKey = null,
        ?ContainerBuilderPortal $portal = null
    ): ContainerBuilder {
        return $this->createBuilder($dependencies)->build(
            $portal ?? new ContainerBuilderPortal(),
            new PortalExtensionCollection([
                new FirstExtension(),
                new SecondExtension(),
            ]),
            $portalNodeKey ?? $this->createMock(PortalNodeKeyInterface::class)
        );
    }

    /**
     * @return array<string, array<string, array>>
     */
    private static function getFlowComponentTags(ContainerBuilder $container): array
    {
        $result = [];

        foreach ($container->getDefinitions() as $id => $definition) {
            foreach ([
                PortalStackServiceContainerBuilder::EMITTER_SOURCE_TAG,
                PortalStackServiceContainerBuilder::EXPLORER_SOURCE_TAG,
                PortalStackServiceContainerBuilder::RECEIVER_SOURCE_TAG,
                PortalStackServiceContainerBuilder::STATUS_REPORTER_SOURCE_TAG,
                PortalStackServiceContainerBuilder::WEB_HTTP_HANDLER_SOURCE_TAG,
            ] as $tag) {
                if ($definition->hasTag($tag)) {
                    $result[(string) $id][$tag] = $definition->getTag($tag);
                }
            }
        }

        \ksort($result);

        return $result;
    }

    private function getContainerBuilder(
        ?Psr17FactoryRegistry $psr17FactoryRegistry = null,
        ?Psr18ClientRegistry $psr18ClientRegistry = null
    ): ContainerBuilder {
        $configurationService = $this->createMock(ConfigurationServiceInterface::class);
        $configurationService->expects(static::atLeastOnce())
            ->method('getPortalNodeConfiguration')
            ->willReturn([]);

        $httpHandlerUrlProvider = $this->createMock(HttpHandlerUrlProviderInterface::class);
        $httpHandlerUrlProviderFactory = $this->createMock(HttpHandlerUrlProviderFactoryInterface::class);
        $httpHandlerUrlProviderFactory->method('factory')->willReturn($httpHandlerUrlProvider);

        $builder = new PortalStackServiceContainerBuilder(
            $this->createMock(LoggerInterface::class),
            $this->createMock(NormalizationRegistryContract::class),
            $this->createMock(PortalStorageFactory::class),
            $this->createMock(ResourceLockingContract::class),
            $this->createMock(ProfilerFactoryContract::class),
            $this->createMock(StorageKeyGeneratorContract::class),
            $this->createMock(FilesystemFactory::class),
            $configurationService,
            $this->createMock(PublisherInterface::class),
            $httpHandlerUrlProviderFactory,
            $this->createMock(RequestStorageContract::class),
            $this->createMock(FilesystemFactoryInterface::class),
            $this->createMock(Psr7MessageCurlShellFormatterContract::class),
            $this->createMock(Psr7MessageRawHttpFormatterContract::class),
            $this->createMock(Psr7MessageMultiPartFormDataBuilderInterface::class),
            $psr17FactoryRegistry,
            $psr18ClientRegistry
        );
        $builder->setDirectEmissionFlow($this->createMock(DirectEmissionFlowContract::class));
        $builder->setFileReferenceResolver($this->createMock(FileReferenceResolverContract::class));
        $builder->setHttpHandleService($this->createMock(HttpHandleServiceInterface::class));
        $container = $builder->build(
            new Portal(),
            new PortalExtensionCollection([
                new PortalExtension(),
            ]),
            $this->createMock(PortalNodeKeyInterface::class),
        );

        return $container;
    }

    /**
     * @param object[] $services
     */
    private function setSyntheticServices(ContainerBuilder $containerBuilder, array $services): void
    {
        foreach ($services as $id => $service) {
            $definitionId = (string) $id;
            $containerBuilder->set($definitionId, $service);
            $definition = (new Definition())
                ->setSynthetic(true)
                ->setClass(\get_class($service));
            $containerBuilder->setDefinition($definitionId, $definition);
        }
    }

    private function setSyntheticFlowComponent(
        ContainerBuilder $containerBuilder,
        object $service,
        string $definitionId,
        string $tag,
        int $priority
    ): void {
        $containerBuilder->set($definitionId, $service);

        $definition = (new Definition())
            ->setSynthetic(true)
            ->setClass(\get_class($service))
            ->addTag($tag, [
                'source' => Portal::class,
                'priority' => $priority,
            ])
        ;

        $containerBuilder->setDefinition($definitionId, $definition);
    }
}
