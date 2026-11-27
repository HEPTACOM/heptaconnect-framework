<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Reception\PostProcessing;

use Heptacom\HeptaConnect\Core\Component\LogMessage;
use Heptacom\HeptaConnect\Core\Event\PostReceptionEvent;
use Heptacom\HeptaConnect\Core\Reception\PostProcessing\MarkAsFailedData;
use Heptacom\HeptaConnect\Core\Reception\PostProcessing\MarkAsFailedPostProcessor;
use Heptacom\HeptaConnect\Core\Test\Fixture\FooBarEntity;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiveContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Reception\Support\PostProcessorDataBag;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\MappingNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Action\IdentityError\Create\IdentityErrorCreatePayloads;
use Heptacom\HeptaConnect\Storage\Base\Action\IdentityError\Create\IdentityErrorCreateResults;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\IdentityError\IdentityErrorCreateActionInterface;
use Heptacom\HeptaConnect\Storage\Base\PrimaryKeySharingMappingStruct;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Component\LogMessage
 * @covers \Heptacom\HeptaConnect\Core\Event\PostReceptionEvent
 * @covers \Heptacom\HeptaConnect\Core\Reception\Contract\PostProcessorContract
 * @covers \Heptacom\HeptaConnect\Core\Reception\PostProcessing\MarkAsFailedData
 * @covers \Heptacom\HeptaConnect\Core\Reception\PostProcessing\MarkAsFailedPostProcessor
 * @covers \Heptacom\HeptaConnect\Dataset\Base\AttachmentCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\Contract\MappingComponentStructContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct
 * @covers \Heptacom\HeptaConnect\Portal\Base\Reception\Support\PostProcessorDataBag
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\IdentityError\Create\IdentityErrorCreatePayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\IdentityError\Create\IdentityErrorCreatePayloads
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\IdentityError\Create\IdentityErrorCreateResults
 * @covers \Heptacom\HeptaConnect\Storage\Base\PrimaryKeySharingMappingStruct
 */
final class MarkAsFailedPostProcessorTest extends TestCase
{
    public function testTheFailureOfAMappedEntityIsStoredAsIdentityError(): void
    {
        $identityErrorCreateAction = $this->createMock(IdentityErrorCreateActionInterface::class);
        $identityErrorCreateAction->expects(static::once())->method('create')
            ->with(static::callback(static fn (IdentityErrorCreatePayloads $payloads): bool => $payloads->count() === 1
                && $payloads->first()->getMappingComponent()->getExternalId() === 'external'))
            ->willReturn(new IdentityErrorCreateResults());
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::never())->method('error');

        $this->handle($this->createFailedEntity('external'), $identityErrorCreateAction, $logger);
    }

    public function testTheFailureOfAnEntityWhoseMappingHasNoExternalIdIsLoggedAsUnmapped(): void
    {
        $identityErrorCreateAction = $this->createMock(IdentityErrorCreateActionInterface::class);
        $identityErrorCreateAction->expects(static::never())->method('create');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::once())->method('error')
            ->with(LogMessage::MARK_AS_FAILED_ENTITY_IS_UNMAPPED(), static::callback(
                static fn (array $context): bool => $context['code'] === 1637456198
            ));

        $this->handle($this->createFailedEntity(null), $identityErrorCreateAction, $logger);
    }

    public function testTheFailureOfAnEntityWithoutMappingIsLoggedToThePortalNodeLogger(): void
    {
        $identityErrorCreateAction = $this->createMock(IdentityErrorCreateActionInterface::class);
        $identityErrorCreateAction->expects(static::never())->method('create');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(static::never())->method('error');
        $portalNodeLogger = $this->createMock(LoggerInterface::class);
        $data = new MarkAsFailedData(new FooBarEntity(), new \RuntimeException('The reception failed.'));
        $portalNodeLogger->expects(static::once())->method('error')->with(LogMessage::MARK_AS_FAILED_ENTITY_IS_UNMAPPED(), [
            'throwable' => $data->getThrowable(),
            'data' => $data,
            'code' => 1637456198,
        ]);

        $postProcessingBag = new PostProcessorDataBag();
        $postProcessingBag->add($data);
        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->with(LoggerInterface::class)->willReturn($portalNodeLogger);
        $context = $this->createMock(ReceiveContextInterface::class);
        $context->method('getPostProcessingBag')->willReturn($postProcessingBag);
        $context->method('getContainer')->willReturn($container);

        (new MarkAsFailedPostProcessor($identityErrorCreateAction, $logger))->handle(new PostReceptionEvent($context));
    }

    private function createFailedEntity(?string $externalId): FooBarEntity
    {
        $entity = new FooBarEntity();
        $entity->attach(new PrimaryKeySharingMappingStruct(
            FooBarEntity::class,
            $externalId,
            $this->createMock(PortalNodeKeyInterface::class),
            $this->createMock(MappingNodeKeyInterface::class)
        ));

        return $entity;
    }

    private function handle(
        FooBarEntity $entity,
        IdentityErrorCreateActionInterface $identityErrorCreateAction,
        LoggerInterface $logger
    ): void {
        $postProcessingBag = new PostProcessorDataBag();
        $postProcessingBag->add(new MarkAsFailedData($entity, new \RuntimeException('The reception failed.')));
        $context = $this->createMock(ReceiveContextInterface::class);
        $context->method('getPostProcessingBag')->willReturn($postProcessingBag);
        $context->method('getContainer')->willReturn($this->createMock(ContainerInterface::class));

        (new MarkAsFailedPostProcessor($identityErrorCreateAction, $logger))->handle(new PostReceptionEvent($context));
    }
}
