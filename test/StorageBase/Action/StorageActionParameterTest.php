<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Storage\Base\Test\Action;

use Heptacom\HeptaConnect\Dataset\Base\Contract\AttachmentAwareInterface;
use Heptacom\HeptaConnect\Dataset\Base\DatasetEntityCollection;
use Heptacom\HeptaConnect\Dataset\Base\ScalarCollection\StringCollection;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappedDatasetEntityCollection;
use Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalExtensionContract;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\IdentityErrorKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\MappingNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\MappingNodeKeyCollection;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\PortalNodeKeyCollection;
use Heptacom\HeptaConnect\Storage\Base\Action\FileReference\RequestGet\FileReferenceGetRequestCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\FileReference\RequestGet\FileReferenceGetRequestResult;
use Heptacom\HeptaConnect\Storage\Base\Action\FileReference\RequestPersist\FileReferencePersistRequestPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\FileReference\RequestPersist\FileReferencePersistRequestResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Map\IdentityMapPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Map\IdentityMapResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Overview\IdentityOverviewCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Overview\IdentityOverviewResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistCreatePayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistDeletePayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistPayloadCollection;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistUpdatePayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Reflect\IdentityReflectPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\IdentityError\Create\IdentityErrorCreatePayload;
use Heptacom\HeptaConnect\Storage\Base\Action\IdentityError\Create\IdentityErrorCreatePayloads;
use Heptacom\HeptaConnect\Storage\Base\Action\IdentityError\Create\IdentityErrorCreateResult;
use Heptacom\HeptaConnect\Storage\Base\Action\IdentityError\Create\IdentityErrorCreateResults;
use Heptacom\HeptaConnect\Storage\Base\Action\IdentityRedirect\Create\IdentityRedirectCreatePayload;
use Heptacom\HeptaConnect\Storage\Base\Action\IdentityRedirect\Create\IdentityRedirectCreatePayloadCollection;
use Heptacom\HeptaConnect\Storage\Base\Action\IdentityRedirect\Create\IdentityRedirectCreateResult;
use Heptacom\HeptaConnect\Storage\Base\Action\IdentityRedirect\Create\IdentityRedirectCreateResultCollection;
use Heptacom\HeptaConnect\Storage\Base\Action\IdentityRedirect\Delete\IdentityRedirectDeleteCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\IdentityRedirect\Overview\IdentityRedirectOverviewCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\IdentityRedirect\Overview\IdentityRedirectOverviewResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Create\JobCreatePayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Create\JobCreateResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Delete\JobDeleteCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Fail\JobFailPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Fail\JobFailResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Finish\JobFinishPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Finish\JobFinishResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Get\JobGetCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Get\JobGetResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Listing\JobListFinishedResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Schedule\JobSchedulePayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Schedule\JobScheduleResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartResult;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalExtension\Activate\PortalExtensionActivatePayload;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalExtension\Activate\PortalExtensionActivateResult;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalExtension\Deactivate\PortalExtensionDeactivatePayload;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalExtension\Deactivate\PortalExtensionDeactivateResult;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalExtension\Find\PortalExtensionFindResult;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Create\PortalNodeCreatePayload;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Create\PortalNodeCreatePayloads;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Create\PortalNodeCreateResult;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Create\PortalNodeCreateResults;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Delete\PortalNodeDeleteCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Get\PortalNodeGetCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Get\PortalNodeGetResult;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Listing\PortalNodeListResult;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Overview\PortalNodeOverviewCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Overview\PortalNodeOverviewResult;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeAlias\Find\PortalNodeAliasFindCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeAlias\Find\PortalNodeAliasFindResult;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeAlias\Get\PortalNodeAliasGetCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeAlias\Get\PortalNodeAliasGetResult;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeAlias\Overview\PortalNodeAliasOverviewCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeAlias\Overview\PortalNodeAliasOverviewResult;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeAlias\Set\PortalNodeAliasSetPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeAlias\Set\PortalNodeAliasSetPayloads;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeConfiguration\Get\PortalNodeConfigurationGetCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeConfiguration\Get\PortalNodeConfigurationGetResult;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeConfiguration\Set\PortalNodeConfigurationSetPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeConfiguration\Set\PortalNodeConfigurationSetPayloads;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Clear\PortalNodeStorageClearCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Delete\PortalNodeStorageDeleteCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Get\PortalNodeStorageGetCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Get\PortalNodeStorageGetResult;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Listing\PortalNodeStorageListCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Listing\PortalNodeStorageListResult;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Set\PortalNodeStorageSetItem;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Set\PortalNodeStorageSetItems;
use Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Set\PortalNodeStorageSetPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Create\RouteCreatePayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Create\RouteCreatePayloads;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Create\RouteCreateResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Create\RouteCreateResults;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Delete\RouteDeleteCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Find\RouteFindCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Find\RouteFindResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Get\RouteGetCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Get\RouteGetResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Listing\ReceptionRouteListCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Listing\ReceptionRouteListResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Overview\RouteOverviewCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Overview\RouteOverviewResult;
use Heptacom\HeptaConnect\Storage\Base\Action\RouteCapability\Overview\RouteCapabilityOverviewCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\RouteCapability\Overview\RouteCapabilityOverviewResult;
use Heptacom\HeptaConnect\Storage\Base\Action\WebHttpHandlerConfiguration\Find\WebHttpHandlerConfigurationFindCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\WebHttpHandlerConfiguration\Find\WebHttpHandlerConfigurationFindResult;
use Heptacom\HeptaConnect\Storage\Base\Action\WebHttpHandlerConfiguration\Set\WebHttpHandlerConfigurationSetPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\WebHttpHandlerConfiguration\Set\WebHttpHandlerConfigurationSetPayloads;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Overview\OverviewCriteriaContract;
use Heptacom\HeptaConnect\Storage\Base\Contract\FileReferenceRequestKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\IdentityRedirectKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\JobKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\RouteKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\FileReferenceRequestKeyCollection;
use Heptacom\HeptaConnect\Storage\Base\IdentityRedirectKeyCollection;
use Heptacom\HeptaConnect\Storage\Base\JobKeyCollection;
use Heptacom\HeptaConnect\Storage\Base\RouteKeyCollection;
use Heptacom\HeptaConnect\Storage\Base\Test\Fixture\FirstEntity;
use Heptacom\HeptaConnect\Storage\Base\Test\Fixture\Portal;
use Heptacom\HeptaConnect\Storage\Base\Test\Fixture\SecondEntity;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Dataset\Base\AttachmentCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractCollection
 * @covers \Heptacom\HeptaConnect\Dataset\Base\Support\AbstractObjectCollection
 * @covers \Heptacom\HeptaConnect\Portal\Base\Mapping\MappingComponentStruct
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PackageContract
 * @covers \Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalExtensionContract
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\FileReference\RequestGet\FileReferenceGetRequestCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\FileReference\RequestGet\FileReferenceGetRequestResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\FileReference\RequestPersist\FileReferencePersistRequestPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\FileReference\RequestPersist\FileReferencePersistRequestResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\IdentityRedirect\Create\IdentityRedirectCreatePayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\IdentityRedirect\Create\IdentityRedirectCreatePayloadCollection
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\IdentityRedirect\Create\IdentityRedirectCreateResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\IdentityRedirect\Create\IdentityRedirectCreateResultCollection
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\IdentityRedirect\Delete\IdentityRedirectDeleteCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\IdentityRedirect\Overview\IdentityRedirectOverviewCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\IdentityRedirect\Overview\IdentityRedirectOverviewResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Map\IdentityMapPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Map\IdentityMapResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Overview\IdentityOverviewCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Overview\IdentityOverviewResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistCreatePayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistDeletePayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistPayloadCollection
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistPayloadContract
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Persist\IdentityPersistUpdatePayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Identity\Reflect\IdentityReflectPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\IdentityError\Create\IdentityErrorCreatePayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\IdentityError\Create\IdentityErrorCreatePayloads
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\IdentityError\Create\IdentityErrorCreateResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\IdentityError\Create\IdentityErrorCreateResults
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Create\JobCreatePayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Create\JobCreateResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Delete\JobDeleteCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Fail\JobFailPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Fail\JobFailResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Finish\JobFinishPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Finish\JobFinishResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Get\JobGetCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Get\JobGetResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Listing\JobListFinishedResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Schedule\JobSchedulePayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Schedule\JobScheduleResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalExtension\Activate\PortalExtensionActivatePayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalExtension\Activate\PortalExtensionActivateResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalExtension\Deactivate\PortalExtensionDeactivatePayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalExtension\Deactivate\PortalExtensionDeactivateResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalExtension\Find\PortalExtensionFindResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Create\PortalNodeCreatePayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Create\PortalNodeCreatePayloads
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Create\PortalNodeCreateResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Create\PortalNodeCreateResults
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Delete\PortalNodeDeleteCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Get\PortalNodeGetCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Get\PortalNodeGetResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Listing\PortalNodeListResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Overview\PortalNodeOverviewCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNode\Overview\PortalNodeOverviewResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeAlias\Find\PortalNodeAliasFindCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeAlias\Find\PortalNodeAliasFindResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeAlias\Get\PortalNodeAliasGetCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeAlias\Get\PortalNodeAliasGetResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeAlias\Overview\PortalNodeAliasOverviewCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeAlias\Overview\PortalNodeAliasOverviewResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeAlias\Set\PortalNodeAliasSetPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeAlias\Set\PortalNodeAliasSetPayloads
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Clear\PortalNodeStorageClearCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Delete\PortalNodeStorageDeleteCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Get\PortalNodeStorageGetCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Get\PortalNodeStorageGetResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Listing\PortalNodeStorageListCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Listing\PortalNodeStorageListResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\PortalNodeStorageItemContract
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Set\PortalNodeStorageSetItem
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Set\PortalNodeStorageSetItems
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeStorage\Set\PortalNodeStorageSetPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Route\Create\RouteCreatePayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Route\Create\RouteCreatePayloads
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Route\Create\RouteCreateResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Route\Create\RouteCreateResults
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Route\Delete\RouteDeleteCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Route\Find\RouteFindCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Route\Find\RouteFindResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Route\Get\RouteGetCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Route\Get\RouteGetResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Route\Listing\ReceptionRouteListCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Route\Listing\ReceptionRouteListResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Route\Overview\RouteOverviewCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\Route\Overview\RouteOverviewResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeConfiguration\Get\PortalNodeConfigurationGetCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeConfiguration\Get\PortalNodeConfigurationGetResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeConfiguration\Set\PortalNodeConfigurationSetPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\PortalNodeConfiguration\Set\PortalNodeConfigurationSetPayloads
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\RouteCapability\Overview\RouteCapabilityOverviewCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\RouteCapability\Overview\RouteCapabilityOverviewResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\WebHttpHandlerConfiguration\Find\WebHttpHandlerConfigurationFindCriteria
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\WebHttpHandlerConfiguration\Find\WebHttpHandlerConfigurationFindResult
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\WebHttpHandlerConfiguration\Set\WebHttpHandlerConfigurationSetPayload
 * @covers \Heptacom\HeptaConnect\Storage\Base\Action\WebHttpHandlerConfiguration\Set\WebHttpHandlerConfigurationSetPayloads
 * @covers \Heptacom\HeptaConnect\Storage\Base\Contract\Action\Overview\OverviewCriteriaContract
 * @covers \Heptacom\HeptaConnect\Storage\Base\FileReferenceRequestKeyCollection
 * @covers \Heptacom\HeptaConnect\Storage\Base\IdentityRedirectKeyCollection
 * @covers \Heptacom\HeptaConnect\Storage\Base\JobKeyCollection
 * @covers \Heptacom\HeptaConnect\Storage\Base\RouteKeyCollection
 */
class StorageActionParameterTest extends TestCase
{
    public function testAttachabilityOfStorageActionStructs(): void
    {
        foreach ($this->iterateAttachmentAwareActionStructs() as $attachmentAware) {
            $attachment = new FirstEntity();
            $attachmentAware->attach($attachment);
            static::assertTrue($attachmentAware->isAttached($attachment));
            $attachmentAware->detach($attachment);
        }
    }

    public function testOverviewCriteriasHaveCustomizedDefaultSorting(): void
    {
        foreach ($this->iterateAttachmentAwareActionStructs() as $struct) {
            if (!$struct instanceof OverviewCriteriaContract) {
                continue;
            }

            static::assertNotSame([], $struct->getSort());
        }
    }

    /**
     * @dataProvider provideStructGetters
     *
     * @param callable(): object   $factory
     * @param array<string, mixed> $getters
     */
    public function testGettersReturnWhatTheStructWasCreatedWith(callable $factory, array $getters): void
    {
        $struct = $factory();

        foreach ($getters as $getter => $value) {
            static::assertSame($value, $struct->{$getter}(), $getter);
        }
    }

    /**
     * @dataProvider provideStructSetters
     *
     * @param callable(): object   $factory
     * @param array<string, mixed> $setters
     */
    public function testSettersReplaceTheValueOfTheirGetter(callable $factory, array $setters): void
    {
        $struct = $factory();

        foreach ($setters as $setter => $value) {
            $getter = 'get' . \substr($setter, 3);

            static::assertNotSame($value, $struct->{$getter}(), $getter);
            $struct->{$setter}($value);
            static::assertSame($value, $struct->{$getter}(), $getter);
        }
    }

    /**
     * @dataProvider provideCollections
     *
     * @param callable(iterable): AbstractCollection $factory
     */
    public function testCollectionsOnlyTakeItemsOfTheirType(callable $factory, object $item): void
    {
        $collection = $factory([new \stdClass(), $item, 'item']);

        static::assertSame([$item], $collection->asArray());
    }

    public function testSerializedRequestsCanBeAddedAndRemoved(): void
    {
        $payload = new FileReferencePersistRequestPayload($this->createMock(PortalNodeKeyInterface::class));

        $payload->addSerializedRequest('a', 'request-a');
        $payload->addSerializedRequest('b', 'request-b');
        $payload->addSerializedRequest('a', 'request-c');
        $payload->removeSerializedRequest('b');

        static::assertSame(['a' => 'request-c'], $payload->getSerializedRequests());
    }

    public function testFileReferenceRequestKeysAreFoundByTheirName(): void
    {
        $requestKey = $this->createMock(FileReferenceRequestKeyInterface::class);
        $result = new FileReferencePersistRequestResult($this->createMock(PortalNodeKeyInterface::class));

        $result->addFileReferenceRequestKey('a', $requestKey);

        static::assertSame($requestKey, $result->getFileReferenceRequestKey('a'));
        static::assertSame(['a' => $requestKey], $result->getFileReferenceRequestKeys());

        // PHP 7.4 does not report notices by default, but looking up an unknown name must not raise one
        $errorReporting = \error_reporting(\E_ALL);

        try {
            static::assertNull($result->getFileReferenceRequestKey('b'));
        } finally {
            \error_reporting($errorReporting);
        }
    }

    public function testPortalExtensionsCanBeAddedToAndRemovedFromActivation(): void
    {
        $payload = new PortalExtensionActivatePayload($this->createMock(PortalNodeKeyInterface::class));
        [$first, $second] = $this->createPortalExtensions();

        $payload->addExtension(\get_class($first));
        $payload->addExtension(\get_class($second));
        $payload->addExtension(\get_class($first));
        $payload->removeExtension(\get_class($second));

        static::assertSame([\get_class($first)], $payload->getExtensions());
    }

    public function testPortalExtensionsCanBeAddedToAndRemovedFromDeactivation(): void
    {
        $payload = new PortalExtensionDeactivatePayload($this->createMock(PortalNodeKeyInterface::class));
        [$first, $second] = $this->createPortalExtensions();

        $payload->addExtension(\get_class($first));
        $payload->addExtension(\get_class($second));
        $payload->addExtension(\get_class($first));
        $payload->removeExtension(\get_class($second));

        static::assertSame([\get_class($first)], $payload->getExtensions());
    }

    public function testPortalExtensionFindResultKeepsFirstStateAndFallsBackToDefault(): void
    {
        [$activeByDefault, $inactiveByDefault] = $this->createPortalExtensions();
        $result = new PortalExtensionFindResult();

        static::assertTrue($result->isActive($activeByDefault));
        static::assertFalse($result->isActive($inactiveByDefault));

        $result->add(\get_class($activeByDefault), false);
        $result->add(\get_class($activeByDefault), true);
        $result->add(\get_class($inactiveByDefault), true);
        $result->add(\get_class($inactiveByDefault), false);

        static::assertFalse($result->isActive($activeByDefault));
        static::assertTrue($result->isActive($inactiveByDefault));
    }

    public function provideStructGetters(): iterable
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $otherPortalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $mappingNodeKey = $this->createMock(MappingNodeKeyInterface::class);
        $fileReferenceRequestKey = $this->createMock(FileReferenceRequestKeyInterface::class);
        $identityErrorKey = $this->createMock(IdentityErrorKeyInterface::class);
        $identityRedirectKey = $this->createMock(IdentityRedirectKeyInterface::class);
        $jobKey = $this->createMock(JobKeyInterface::class);
        $routeKey = $this->createMock(RouteKeyInterface::class);
        $portalNodeKeys = new PortalNodeKeyCollection();
        $fileReferenceRequestKeys = new FileReferenceRequestKeyCollection();
        $identityRedirectKeys = new IdentityRedirectKeyCollection();
        $jobKeys = new JobKeyCollection();
        $otherJobKeys = new JobKeyCollection();
        $routeKeys = new RouteKeyCollection();
        $storageKeys = new StringCollection();
        $entities = new DatasetEntityCollection();
        $mappedEntities = new MappedDatasetEntityCollection();
        $identityPersistPayloads = new IdentityPersistPayloadCollection();
        $storageSetItems = new PortalNodeStorageSetItems();
        $mappingComponent = new MappingComponentStruct($portalNodeKey, FirstEntity::class, 'external-1');
        $throwable = new \RuntimeException();
        $createdAt = new \DateTimeImmutable('2020-02-02T02:02:02+00:00');
        $expiresIn = new \DateInterval('PT1H');
        $defaultSort = [
            'getSort' => ['created' => OverviewCriteriaContract::SORT_ASC],
            'getPage' => 0,
            'getPageSize' => null,
        ];

        yield FileReferenceGetRequestCriteria::class => [
            static fn () => new FileReferenceGetRequestCriteria($portalNodeKey, $fileReferenceRequestKeys),
            ['getPortalNodeKey' => $portalNodeKey, 'getFileReferenceRequestKeys' => $fileReferenceRequestKeys],
        ];

        yield FileReferenceGetRequestResult::class => [
            static fn () => new FileReferenceGetRequestResult($portalNodeKey, $fileReferenceRequestKey, 'request'),
            [
                'getPortalNodeKey' => $portalNodeKey,
                'getRequestKey' => $fileReferenceRequestKey,
                'getSerializedRequest' => 'request',
            ],
        ];

        yield FileReferencePersistRequestPayload::class => [
            static fn () => new FileReferencePersistRequestPayload($portalNodeKey),
            ['getPortalNodeKey' => $portalNodeKey, 'getSerializedRequests' => []],
        ];

        yield FileReferencePersistRequestResult::class => [
            static fn () => new FileReferencePersistRequestResult($portalNodeKey),
            ['getPortalNodeKey' => $portalNodeKey, 'getFileReferenceRequestKeys' => []],
        ];

        yield IdentityMapPayload::class => [
            static fn () => new IdentityMapPayload($portalNodeKey, $entities),
            ['getPortalNodeKey' => $portalNodeKey, 'getEntityCollection' => $entities],
        ];

        yield IdentityMapResult::class => [
            static fn () => new IdentityMapResult($mappedEntities),
            ['getMappedDatasetEntityCollection' => $mappedEntities],
        ];

        yield IdentityOverviewCriteria::class => [
            static fn () => new IdentityOverviewCriteria(),
            ['getEntityTypeFilter' => [], 'getExternalIdFilter' => []] + $defaultSort,
        ];

        yield IdentityOverviewResult::class => [
            static fn () => new IdentityOverviewResult($portalNodeKey, $mappingNodeKey, 'external-1', FirstEntity::class, $createdAt),
            [
                'getPortalNodeKey' => $portalNodeKey,
                'getMappingNodeKey' => $mappingNodeKey,
                'getExternalId' => 'external-1',
                'getEntityType' => FirstEntity::class,
                'getCreatedAt' => $createdAt,
            ],
        ];

        yield IdentityPersistCreatePayload::class => [
            static fn () => new IdentityPersistCreatePayload($mappingNodeKey, 'external-1'),
            ['getMappingNodeKey' => $mappingNodeKey, 'getExternalId' => 'external-1'],
        ];

        yield IdentityPersistUpdatePayload::class => [
            static fn () => new IdentityPersistUpdatePayload($mappingNodeKey, 'external-1'),
            ['getMappingNodeKey' => $mappingNodeKey, 'getExternalId' => 'external-1'],
        ];

        yield IdentityPersistDeletePayload::class => [
            static fn () => new IdentityPersistDeletePayload($mappingNodeKey),
            ['getMappingNodeKey' => $mappingNodeKey],
        ];

        yield IdentityPersistPayload::class => [
            static fn () => new IdentityPersistPayload($portalNodeKey, $identityPersistPayloads),
            ['getPortalNodeKey' => $portalNodeKey, 'getIdentityPersistPayloads' => $identityPersistPayloads],
        ];

        yield IdentityReflectPayload::class => [
            static fn () => new IdentityReflectPayload($portalNodeKey, $mappedEntities),
            ['getPortalNodeKey' => $portalNodeKey, 'getMappedDatasetEntities' => $mappedEntities],
        ];

        yield IdentityErrorCreatePayload::class => [
            static fn () => new IdentityErrorCreatePayload($mappingComponent, $throwable),
            ['getMappingComponent' => $mappingComponent, 'getThrowable' => $throwable],
        ];

        yield IdentityErrorCreateResult::class => [
            static fn () => new IdentityErrorCreateResult($identityErrorKey),
            ['getIdentityErrorKey' => $identityErrorKey],
        ];

        yield IdentityRedirectCreatePayload::class => [
            static fn () => new IdentityRedirectCreatePayload($portalNodeKey, 'source-1', $otherPortalNodeKey, 'target-1', FirstEntity::class),
            [
                'getSourcePortalNodeKey' => $portalNodeKey,
                'getSourceExternalId' => 'source-1',
                'getTargetPortalNodeKey' => $otherPortalNodeKey,
                'getTargetExternalId' => 'target-1',
                'getEntityType' => FirstEntity::class,
            ],
        ];

        yield IdentityRedirectCreateResult::class => [
            static fn () => new IdentityRedirectCreateResult($identityRedirectKey),
            ['getIdentityRedirectKey' => $identityRedirectKey],
        ];

        yield IdentityRedirectDeleteCriteria::class => [
            static fn () => new IdentityRedirectDeleteCriteria($identityRedirectKeys),
            ['getIdentityRedirectKeys' => $identityRedirectKeys],
        ];

        yield IdentityRedirectOverviewCriteria::class => [
            static fn () => new IdentityRedirectOverviewCriteria(),
            [
                'getEntityTypeFilter' => null,
                'getSourcePortalNodeKeyFilter' => null,
                'getTargetPortalNodeKeyFilter' => null,
                'getSourceExternalIdFilter' => null,
                'getTargetExternalIdFilter' => null,
                'getIdentityRedirectKeyFilter' => null,
            ] + $defaultSort,
        ];

        yield IdentityRedirectOverviewResult::class => [
            static fn () => new IdentityRedirectOverviewResult(
                $identityRedirectKey,
                $portalNodeKey,
                'source-1',
                $otherPortalNodeKey,
                'target-1',
                FirstEntity::class,
                $createdAt
            ),
            [
                'getIdentityRedirectKey' => $identityRedirectKey,
                'getSourcePortalNodeKey' => $portalNodeKey,
                'getSourceExternalId' => 'source-1',
                'getTargetPortalNodeKey' => $otherPortalNodeKey,
                'getTargetExternalId' => 'target-1',
                'getEntityType' => FirstEntity::class,
                'getCreatedAt' => $createdAt,
            ],
        ];

        yield JobCreatePayload::class => [
            static fn () => new JobCreatePayload('job-type', $mappingComponent, ['job' => 'payload']),
            ['getJobType' => 'job-type', 'getMapping' => $mappingComponent, 'getJobPayload' => ['job' => 'payload']],
        ];

        yield JobCreateResult::class => [
            static fn () => new JobCreateResult($jobKey),
            ['getJobKey' => $jobKey],
        ];

        yield JobDeleteCriteria::class => [
            static fn () => new JobDeleteCriteria($jobKeys),
            ['getJobKeys' => $jobKeys],
        ];

        $jobStatePayloadGetters = ['getJobKeys' => $jobKeys, 'getCreatedAt' => $createdAt, 'getMessage' => 'message'];

        yield JobFailPayload::class => [
            static fn () => new JobFailPayload($jobKeys, $createdAt, 'message'),
            $jobStatePayloadGetters,
        ];

        yield JobFinishPayload::class => [
            static fn () => new JobFinishPayload($jobKeys, $createdAt, 'message'),
            $jobStatePayloadGetters,
        ];

        yield JobSchedulePayload::class => [
            static fn () => new JobSchedulePayload($jobKeys, $createdAt, 'message'),
            $jobStatePayloadGetters,
        ];

        yield JobStartPayload::class => [
            static fn () => new JobStartPayload($jobKeys, $createdAt, 'message'),
            $jobStatePayloadGetters,
        ];

        yield JobFailResult::class => [
            static fn () => new JobFailResult($jobKeys, $otherJobKeys),
            ['getFailedJobs' => $jobKeys, 'getSkippedJobs' => $otherJobKeys],
        ];

        yield JobFinishResult::class => [
            static fn () => new JobFinishResult($jobKeys, $otherJobKeys),
            ['getFinishedJobs' => $jobKeys, 'getSkippedJobs' => $otherJobKeys],
        ];

        yield JobScheduleResult::class => [
            static fn () => new JobScheduleResult($jobKeys, $otherJobKeys),
            ['getScheduledJobs' => $jobKeys, 'getSkippedJobs' => $otherJobKeys],
        ];

        yield JobStartResult::class => [
            static fn () => new JobStartResult($jobKeys, $otherJobKeys),
            ['getStartedJobs' => $jobKeys, 'getSkippedJobs' => $otherJobKeys],
        ];

        yield JobGetCriteria::class => [
            static fn () => new JobGetCriteria($jobKeys),
            ['getJobKeys' => $jobKeys],
        ];

        yield JobGetResult::class => [
            static fn () => new JobGetResult('job-type', $jobKey, $mappingComponent, ['job' => 'payload']),
            [
                'getJobType' => 'job-type',
                'getJobKey' => $jobKey,
                'getMappingComponent' => $mappingComponent,
                'getPayload' => ['job' => 'payload'],
            ],
        ];

        yield JobListFinishedResult::class => [
            static fn () => new JobListFinishedResult($jobKey),
            ['getJobKey' => $jobKey],
        ];

        yield PortalExtensionActivatePayload::class => [
            static fn () => new PortalExtensionActivatePayload($portalNodeKey),
            ['getPortalNodeKey' => $portalNodeKey, 'getExtensions' => []],
        ];

        yield PortalExtensionActivateResult::class . ' with failures' => [
            static fn () => new PortalExtensionActivateResult(['passed'], ['failed']),
            ['getPassedActivations' => ['passed'], 'getFailedActivations' => ['failed'], 'isSuccess' => false],
        ];

        yield PortalExtensionActivateResult::class . ' without failures' => [
            static fn () => new PortalExtensionActivateResult(['passed'], []),
            ['getPassedActivations' => ['passed'], 'getFailedActivations' => [], 'isSuccess' => true],
        ];

        yield PortalExtensionDeactivatePayload::class => [
            static fn () => new PortalExtensionDeactivatePayload($portalNodeKey),
            ['getPortalNodeKey' => $portalNodeKey, 'getExtensions' => []],
        ];

        yield PortalExtensionDeactivateResult::class . ' with failures' => [
            static fn () => new PortalExtensionDeactivateResult(['passed'], ['failed']),
            ['getPassedDeactivations' => ['passed'], 'getFailedDeactivations' => ['failed'], 'isSuccess' => false],
        ];

        yield PortalExtensionDeactivateResult::class . ' without failures' => [
            static fn () => new PortalExtensionDeactivateResult(['passed'], []),
            ['getPassedDeactivations' => ['passed'], 'getFailedDeactivations' => [], 'isSuccess' => true],
        ];

        yield PortalNodeCreatePayload::class . ' with alias' => [
            static fn () => new PortalNodeCreatePayload(Portal::class, 'alias'),
            ['getPortalClass' => Portal::class, 'getAlias' => 'alias'],
        ];

        yield PortalNodeCreatePayload::class . ' without alias' => [
            static fn () => new PortalNodeCreatePayload(Portal::class),
            ['getPortalClass' => Portal::class, 'getAlias' => null],
        ];

        yield PortalNodeCreateResult::class => [
            static fn () => new PortalNodeCreateResult($portalNodeKey),
            ['getPortalNodeKey' => $portalNodeKey],
        ];

        yield PortalNodeDeleteCriteria::class => [
            static fn () => new PortalNodeDeleteCriteria($portalNodeKeys),
            ['getPortalNodeKeys' => $portalNodeKeys],
        ];

        yield PortalNodeGetCriteria::class => [
            static fn () => new PortalNodeGetCriteria($portalNodeKeys),
            ['getPortalNodeKeys' => $portalNodeKeys],
        ];

        yield PortalNodeGetResult::class => [
            static fn () => new PortalNodeGetResult($portalNodeKey, Portal::class),
            ['getPortalNodeKey' => $portalNodeKey, 'getPortalClass' => Portal::class],
        ];

        yield PortalNodeListResult::class => [
            static fn () => new PortalNodeListResult($portalNodeKey),
            ['getPortalNodeKey' => $portalNodeKey],
        ];

        yield PortalNodeOverviewCriteria::class => [
            static fn () => new PortalNodeOverviewCriteria(),
            ['getClassNameFilter' => []] + $defaultSort,
        ];

        yield PortalNodeOverviewResult::class => [
            static fn () => new PortalNodeOverviewResult($portalNodeKey, Portal::class, $createdAt),
            ['getPortalNodeKey' => $portalNodeKey, 'getPortalClass' => Portal::class, 'getCreatedAt' => $createdAt],
        ];

        yield PortalNodeAliasFindCriteria::class => [
            static fn () => new PortalNodeAliasFindCriteria(['alias']),
            ['getAlias' => ['alias']],
        ];

        yield PortalNodeAliasFindResult::class => [
            static fn () => new PortalNodeAliasFindResult($portalNodeKey, 'alias'),
            ['getPortalNodeKey' => $portalNodeKey, 'getAlias' => 'alias'],
        ];

        yield PortalNodeAliasGetCriteria::class => [
            static fn () => new PortalNodeAliasGetCriteria($portalNodeKeys),
            ['getPortalNodeKeys' => $portalNodeKeys],
        ];

        yield PortalNodeAliasGetResult::class => [
            static fn () => new PortalNodeAliasGetResult($portalNodeKey, 'alias'),
            ['getPortalNodeKey' => $portalNodeKey, 'getAlias' => 'alias'],
        ];

        yield PortalNodeAliasOverviewCriteria::class => [
            static fn () => new PortalNodeAliasOverviewCriteria(),
            ['getSort' => ['alias' => OverviewCriteriaContract::SORT_ASC]] + $defaultSort,
        ];

        yield PortalNodeAliasOverviewResult::class => [
            static fn () => new PortalNodeAliasOverviewResult($portalNodeKey, 'alias'),
            ['getKey' => $portalNodeKey, 'getAlias' => 'alias'],
        ];

        yield PortalNodeAliasSetPayload::class => [
            static fn () => new PortalNodeAliasSetPayload($portalNodeKey, 'alias'),
            ['getPortalNodeKey' => $portalNodeKey, 'getAlias' => 'alias'],
        ];

        yield PortalNodeConfigurationGetCriteria::class => [
            static fn () => new PortalNodeConfigurationGetCriteria($portalNodeKeys),
            ['getPortalNodeKeys' => $portalNodeKeys],
        ];

        yield PortalNodeConfigurationGetResult::class => [
            static fn () => new PortalNodeConfigurationGetResult($portalNodeKey, ['config' => 'value']),
            ['getPortalNodeKey' => $portalNodeKey, 'getValue' => ['config' => 'value']],
        ];

        yield PortalNodeConfigurationSetPayload::class => [
            static fn () => new PortalNodeConfigurationSetPayload($portalNodeKey, ['config' => 'value']),
            ['getPortalNodeKey' => $portalNodeKey, 'getValue' => ['config' => 'value']],
        ];

        yield PortalNodeStorageClearCriteria::class => [
            static fn () => new PortalNodeStorageClearCriteria($portalNodeKey),
            ['getPortalNodeKey' => $portalNodeKey],
        ];

        yield PortalNodeStorageDeleteCriteria::class => [
            static fn () => new PortalNodeStorageDeleteCriteria($portalNodeKey, $storageKeys),
            ['getPortalNodeKey' => $portalNodeKey, 'getStorageKeys' => $storageKeys],
        ];

        yield PortalNodeStorageGetCriteria::class => [
            static fn () => new PortalNodeStorageGetCriteria($portalNodeKey, $storageKeys),
            ['getPortalNodeKey' => $portalNodeKey, 'getStorageKeys' => $storageKeys],
        ];

        $storageItemGetters = [
            'getPortalNodeKey' => $portalNodeKey,
            'getStorageKey' => 'storage-key',
            'getType' => 'type',
            'getValue' => 'value',
        ];

        yield PortalNodeStorageGetResult::class => [
            static fn () => new PortalNodeStorageGetResult($portalNodeKey, 'storage-key', 'type', 'value'),
            $storageItemGetters,
        ];

        yield PortalNodeStorageListResult::class => [
            static fn () => new PortalNodeStorageListResult($portalNodeKey, 'storage-key', 'type', 'value'),
            $storageItemGetters,
        ];

        yield PortalNodeStorageListCriteria::class => [
            static fn () => new PortalNodeStorageListCriteria($portalNodeKey),
            ['getPortalNodeKey' => $portalNodeKey],
        ];

        yield PortalNodeStorageSetItem::class => [
            static fn () => new PortalNodeStorageSetItem('storage-key', 'value', 'type', $expiresIn),
            [
                'getStorageKey' => 'storage-key',
                'getValue' => 'value',
                'getType' => 'type',
                'getExpiresIn' => $expiresIn,
            ],
        ];

        yield PortalNodeStorageSetPayload::class => [
            static fn () => new PortalNodeStorageSetPayload($portalNodeKey, $storageSetItems),
            ['getPortalNodeKey' => $portalNodeKey, 'getSets' => $storageSetItems],
        ];

        yield RouteCreatePayload::class . ' with capabilities' => [
            static fn () => new RouteCreatePayload($portalNodeKey, $otherPortalNodeKey, FirstEntity::class, ['reception']),
            [
                'getSourcePortalNodeKey' => $portalNodeKey,
                'getTargetPortalNodeKey' => $otherPortalNodeKey,
                'getEntityType' => FirstEntity::class,
                'getCapabilities' => ['reception'],
            ],
        ];

        yield RouteCreatePayload::class . ' without capabilities' => [
            static fn () => new RouteCreatePayload($portalNodeKey, $otherPortalNodeKey, FirstEntity::class),
            ['getCapabilities' => []],
        ];

        yield RouteCreateResult::class => [
            static fn () => new RouteCreateResult($routeKey),
            ['getRouteKey' => $routeKey],
        ];

        yield RouteDeleteCriteria::class => [
            static fn () => new RouteDeleteCriteria($routeKeys),
            ['getRouteKeys' => $routeKeys],
        ];

        yield RouteFindCriteria::class => [
            static fn () => new RouteFindCriteria($portalNodeKey, $otherPortalNodeKey, FirstEntity::class),
            ['getSource' => $portalNodeKey, 'getTarget' => $otherPortalNodeKey, 'getEntityType' => FirstEntity::class],
        ];

        yield RouteFindResult::class => [
            static fn () => new RouteFindResult($routeKey),
            ['getRouteKey' => $routeKey],
        ];

        yield RouteGetCriteria::class => [
            static fn () => new RouteGetCriteria($routeKeys),
            ['getRouteKeys' => $routeKeys],
        ];

        yield RouteGetResult::class => [
            static fn () => new RouteGetResult($routeKey, $portalNodeKey, $otherPortalNodeKey, FirstEntity::class, ['reception']),
            [
                'getRouteKey' => $routeKey,
                'getSourcePortalNodeKey' => $portalNodeKey,
                'getTargetPortalNodeKey' => $otherPortalNodeKey,
                'getEntityType' => FirstEntity::class,
                'getCapabilities' => ['reception'],
            ],
        ];

        yield ReceptionRouteListCriteria::class => [
            static fn () => new ReceptionRouteListCriteria($portalNodeKey, FirstEntity::class),
            ['getSourcePortalNodeKey' => $portalNodeKey, 'getEntityType' => FirstEntity::class],
        ];

        yield ReceptionRouteListResult::class => [
            static fn () => new ReceptionRouteListResult($routeKey),
            ['getRouteKey' => $routeKey],
        ];

        yield RouteOverviewCriteria::class => [
            static fn () => new RouteOverviewCriteria(),
            $defaultSort,
        ];

        yield RouteOverviewResult::class => [
            static fn () => new RouteOverviewResult(
                $routeKey,
                FirstEntity::class,
                $portalNodeKey,
                Portal::class,
                $otherPortalNodeKey,
                PortalContract::class,
                $createdAt,
                ['reception']
            ),
            [
                'getRouteKey' => $routeKey,
                'getEntityType' => FirstEntity::class,
                'getSourcePortalNodeKey' => $portalNodeKey,
                'getSourcePortalClass' => Portal::class,
                'getTargetPortalNodeKey' => $otherPortalNodeKey,
                'getTargetPortalClass' => PortalContract::class,
                'getCreatedAt' => $createdAt,
                'getCapabilities' => ['reception'],
            ],
        ];

        yield RouteCapabilityOverviewCriteria::class => [
            static fn () => new RouteCapabilityOverviewCriteria(),
            $defaultSort,
        ];

        yield RouteCapabilityOverviewResult::class => [
            static fn () => new RouteCapabilityOverviewResult('reception', $createdAt),
            ['getName' => 'reception', 'getCreatedAt' => $createdAt],
        ];

        yield WebHttpHandlerConfigurationFindCriteria::class => [
            static fn () => new WebHttpHandlerConfigurationFindCriteria($portalNodeKey, 'path', 'config-key'),
            ['getPortalNodeKey' => $portalNodeKey, 'getPath' => 'path', 'getConfigurationKey' => 'config-key'],
        ];

        yield WebHttpHandlerConfigurationFindResult::class => [
            static fn () => new WebHttpHandlerConfigurationFindResult(['config' => 'value']),
            ['getValue' => ['config' => 'value']],
        ];

        yield WebHttpHandlerConfigurationSetPayload::class . ' with value' => [
            static fn () => new WebHttpHandlerConfigurationSetPayload($portalNodeKey, 'path', 'config-key', ['config' => 'value']),
            [
                'getPortalNodeKey' => $portalNodeKey,
                'getPath' => 'path',
                'getConfigurationKey' => 'config-key',
                'getConfigurationValue' => ['config' => 'value'],
            ],
        ];

        yield WebHttpHandlerConfigurationSetPayload::class . ' without value' => [
            static fn () => new WebHttpHandlerConfigurationSetPayload($portalNodeKey, 'path', 'config-key'),
            ['getConfigurationValue' => null],
        ];
    }

    public function provideStructSetters(): iterable
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $otherPortalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $mappingNodeKey = $this->createMock(MappingNodeKeyInterface::class);
        $otherMappingNodeKey = $this->createMock(MappingNodeKeyInterface::class);
        $mappingComponent = new MappingComponentStruct($portalNodeKey, FirstEntity::class, 'external-1');
        $otherMappingComponent = new MappingComponentStruct($portalNodeKey, FirstEntity::class, 'external-2');
        $createdAt = new \DateTimeImmutable('2020-02-02T02:02:02+00:00');
        $sorting = [
            'setSort' => ['created' => OverviewCriteriaContract::SORT_DESC],
            'setPage' => 2,
            'setPageSize' => 25,
        ];

        yield FileReferenceGetRequestCriteria::class => [
            static fn () => new FileReferenceGetRequestCriteria($portalNodeKey, new FileReferenceRequestKeyCollection()),
            ['setPortalNodeKey' => $otherPortalNodeKey, 'setFileReferenceRequestKeys' => new FileReferenceRequestKeyCollection()],
        ];

        yield FileReferencePersistRequestPayload::class => [
            static fn () => new FileReferencePersistRequestPayload($portalNodeKey),
            ['setPortalNodeKey' => $otherPortalNodeKey],
        ];

        yield IdentityMapPayload::class => [
            static fn () => new IdentityMapPayload($portalNodeKey, new DatasetEntityCollection()),
            ['setPortalNodeKey' => $otherPortalNodeKey, 'setEntityCollection' => new DatasetEntityCollection()],
        ];

        yield IdentityOverviewCriteria::class => [
            static fn () => new IdentityOverviewCriteria(),
            [
                'setEntityTypeFilter' => [FirstEntity::class],
                'setExternalIdFilter' => ['external-1'],
                'setPortalNodeKeyFilter' => new PortalNodeKeyCollection(),
                'setMappingNodeKeyFilter' => new MappingNodeKeyCollection(),
            ] + $sorting,
        ];

        yield IdentityPersistCreatePayload::class => [
            static fn () => new IdentityPersistCreatePayload($mappingNodeKey, 'external-1'),
            ['setMappingNodeKey' => $otherMappingNodeKey, 'setExternalId' => 'external-2'],
        ];

        yield IdentityPersistUpdatePayload::class => [
            static fn () => new IdentityPersistUpdatePayload($mappingNodeKey, 'external-1'),
            ['setMappingNodeKey' => $otherMappingNodeKey, 'setExternalId' => 'external-2'],
        ];

        yield IdentityPersistDeletePayload::class => [
            static fn () => new IdentityPersistDeletePayload($mappingNodeKey),
            ['setMappingNodeKey' => $otherMappingNodeKey],
        ];

        yield IdentityPersistPayload::class => [
            static fn () => new IdentityPersistPayload($portalNodeKey, new IdentityPersistPayloadCollection()),
            ['setPortalNodeKey' => $otherPortalNodeKey, 'setIdentityPersistPayloads' => new IdentityPersistPayloadCollection()],
        ];

        yield IdentityReflectPayload::class => [
            static fn () => new IdentityReflectPayload($portalNodeKey, new MappedDatasetEntityCollection()),
            ['setPortalNodeKey' => $otherPortalNodeKey, 'setMappedDatasetEntities' => new MappedDatasetEntityCollection()],
        ];

        yield IdentityErrorCreatePayload::class => [
            static fn () => new IdentityErrorCreatePayload($mappingComponent, new \RuntimeException()),
            ['setMappingComponent' => $otherMappingComponent, 'setThrowable' => new \LogicException()],
        ];

        yield IdentityRedirectCreatePayload::class => [
            static fn () => new IdentityRedirectCreatePayload($portalNodeKey, 'source-1', $portalNodeKey, 'target-1', FirstEntity::class),
            [
                'setSourcePortalNodeKey' => $otherPortalNodeKey,
                'setSourceExternalId' => 'source-2',
                'setTargetPortalNodeKey' => $otherPortalNodeKey,
                'setTargetExternalId' => 'target-2',
                'setEntityType' => SecondEntity::class,
            ],
        ];

        yield IdentityRedirectDeleteCriteria::class => [
            static fn () => new IdentityRedirectDeleteCriteria(new IdentityRedirectKeyCollection()),
            ['setIdentityRedirectKeys' => new IdentityRedirectKeyCollection()],
        ];

        yield IdentityRedirectOverviewCriteria::class => [
            static fn () => new IdentityRedirectOverviewCriteria(),
            [
                'setEntityTypeFilter' => new StringCollection(),
                'setSourcePortalNodeKeyFilter' => new PortalNodeKeyCollection(),
                'setTargetPortalNodeKeyFilter' => new PortalNodeKeyCollection(),
                'setSourceExternalIdFilter' => new StringCollection(),
                'setTargetExternalIdFilter' => new StringCollection(),
                'setIdentityRedirectKeyFilter' => new IdentityRedirectKeyCollection(),
            ] + $sorting,
        ];

        yield JobCreatePayload::class => [
            static fn () => new JobCreatePayload('job-type', $mappingComponent, null),
            ['setJobType' => 'other-job-type', 'setMapping' => $otherMappingComponent, 'setJobPayload' => ['job' => 'payload']],
        ];

        yield JobDeleteCriteria::class => [
            static fn () => new JobDeleteCriteria(new JobKeyCollection()),
            ['setJobKeys' => new JobKeyCollection()],
        ];

        $jobStatePayloadSetters = [
            'setJobKeys' => new JobKeyCollection(),
            'setCreatedAt' => new \DateTimeImmutable('2021-01-01T01:01:01+00:00'),
            'setMessage' => 'other message',
        ];

        yield JobFailPayload::class => [
            static fn () => new JobFailPayload(new JobKeyCollection(), $createdAt, 'message'),
            $jobStatePayloadSetters,
        ];

        yield JobFinishPayload::class => [
            static fn () => new JobFinishPayload(new JobKeyCollection(), $createdAt, 'message'),
            $jobStatePayloadSetters,
        ];

        yield JobSchedulePayload::class => [
            static fn () => new JobSchedulePayload(new JobKeyCollection(), $createdAt, 'message'),
            $jobStatePayloadSetters,
        ];

        yield JobStartPayload::class => [
            static fn () => new JobStartPayload(new JobKeyCollection(), $createdAt, 'message'),
            $jobStatePayloadSetters,
        ];

        yield JobGetCriteria::class => [
            static fn () => new JobGetCriteria(new JobKeyCollection()),
            ['setJobKeys' => new JobKeyCollection()],
        ];

        yield PortalNodeCreatePayload::class => [
            static fn () => new PortalNodeCreatePayload(Portal::class),
            ['setPortalClass' => PortalContract::class, 'setAlias' => 'alias'],
        ];

        yield PortalNodeDeleteCriteria::class => [
            static fn () => new PortalNodeDeleteCriteria(new PortalNodeKeyCollection()),
            ['setPortalNodeKeys' => new PortalNodeKeyCollection()],
        ];

        yield PortalNodeGetCriteria::class => [
            static fn () => new PortalNodeGetCriteria(new PortalNodeKeyCollection()),
            ['setPortalNodeKeys' => new PortalNodeKeyCollection()],
        ];

        yield PortalNodeOverviewCriteria::class => [
            static fn () => new PortalNodeOverviewCriteria(),
            ['setClassNameFilter' => [Portal::class]] + $sorting,
        ];

        yield PortalNodeAliasFindCriteria::class => [
            static fn () => new PortalNodeAliasFindCriteria(['alias']),
            ['setAlias' => ['other-alias']],
        ];

        yield PortalNodeAliasGetCriteria::class => [
            static fn () => new PortalNodeAliasGetCriteria(new PortalNodeKeyCollection()),
            ['setPortalNodeKeys' => new PortalNodeKeyCollection()],
        ];

        yield PortalNodeAliasOverviewCriteria::class => [
            static fn () => new PortalNodeAliasOverviewCriteria(),
            $sorting,
        ];

        yield PortalNodeAliasSetPayload::class => [
            static fn () => new PortalNodeAliasSetPayload($portalNodeKey, null),
            ['setPortalNodeKey' => $otherPortalNodeKey, 'setAlias' => 'alias'],
        ];

        yield PortalNodeConfigurationGetCriteria::class => [
            static fn () => new PortalNodeConfigurationGetCriteria(new PortalNodeKeyCollection()),
            ['setPortalNodeKeys' => new PortalNodeKeyCollection()],
        ];

        yield PortalNodeConfigurationSetPayload::class => [
            static fn () => new PortalNodeConfigurationSetPayload($portalNodeKey, null),
            ['setPortalNodeKey' => $otherPortalNodeKey, 'setValue' => ['config' => 'value']],
        ];

        yield PortalNodeStorageClearCriteria::class => [
            static fn () => new PortalNodeStorageClearCriteria($portalNodeKey),
            ['setPortalNodeKey' => $otherPortalNodeKey],
        ];

        yield PortalNodeStorageDeleteCriteria::class => [
            static fn () => new PortalNodeStorageDeleteCriteria($portalNodeKey, new StringCollection()),
            ['setPortalNodeKey' => $otherPortalNodeKey, 'setStorageKeys' => new StringCollection()],
        ];

        yield PortalNodeStorageGetCriteria::class => [
            static fn () => new PortalNodeStorageGetCriteria($portalNodeKey, new StringCollection()),
            ['setPortalNodeKey' => $otherPortalNodeKey, 'setStorageKeys' => new StringCollection()],
        ];

        yield PortalNodeStorageListCriteria::class => [
            static fn () => new PortalNodeStorageListCriteria($portalNodeKey),
            ['setPortalNodeKey' => $otherPortalNodeKey],
        ];

        yield PortalNodeStorageSetItem::class => [
            static fn () => new PortalNodeStorageSetItem('storage-key', 'value', 'type', null),
            [
                'setStorageKey' => 'other-storage-key',
                'setValue' => 'other-value',
                'setType' => 'other-type',
                'setExpiresIn' => new \DateInterval('PT1H'),
            ],
        ];

        yield PortalNodeStorageSetPayload::class => [
            static fn () => new PortalNodeStorageSetPayload($portalNodeKey, new PortalNodeStorageSetItems()),
            ['setPortalNodeKey' => $otherPortalNodeKey, 'setSets' => new PortalNodeStorageSetItems()],
        ];

        yield RouteCreatePayload::class => [
            static fn () => new RouteCreatePayload($portalNodeKey, $portalNodeKey, FirstEntity::class),
            [
                'setSourcePortalNodeKey' => $otherPortalNodeKey,
                'setTargetPortalNodeKey' => $otherPortalNodeKey,
                'setEntityType' => SecondEntity::class,
                'setCapabilities' => ['reception'],
            ],
        ];

        yield RouteDeleteCriteria::class => [
            static fn () => new RouteDeleteCriteria(new RouteKeyCollection()),
            ['setRouteKeys' => new RouteKeyCollection()],
        ];

        yield RouteFindCriteria::class => [
            static fn () => new RouteFindCriteria($portalNodeKey, $portalNodeKey, FirstEntity::class),
            ['setSource' => $otherPortalNodeKey, 'setTarget' => $otherPortalNodeKey, 'setEntityType' => SecondEntity::class],
        ];

        yield RouteGetCriteria::class => [
            static fn () => new RouteGetCriteria(new RouteKeyCollection()),
            ['setRouteKeys' => new RouteKeyCollection()],
        ];

        yield ReceptionRouteListCriteria::class => [
            static fn () => new ReceptionRouteListCriteria($portalNodeKey, FirstEntity::class),
            ['setSourcePortalNodeKey' => $otherPortalNodeKey, 'setEntityType' => SecondEntity::class],
        ];

        yield RouteOverviewCriteria::class => [
            static fn () => new RouteOverviewCriteria(),
            $sorting,
        ];

        yield RouteCapabilityOverviewCriteria::class => [
            static fn () => new RouteCapabilityOverviewCriteria(),
            $sorting,
        ];

        yield WebHttpHandlerConfigurationFindCriteria::class => [
            static fn () => new WebHttpHandlerConfigurationFindCriteria($portalNodeKey, 'path', 'config-key'),
            ['setPortalNodeKey' => $otherPortalNodeKey, 'setPath' => 'other-path', 'setConfigurationKey' => 'other-config-key'],
        ];

        yield WebHttpHandlerConfigurationSetPayload::class => [
            static fn () => new WebHttpHandlerConfigurationSetPayload($portalNodeKey, 'path', 'config-key'),
            [
                'setPortalNodeKey' => $otherPortalNodeKey,
                'setPath' => 'other-path',
                'setConfigurationKey' => 'other-config-key',
                'setConfigurationValue' => ['config' => 'value'],
            ],
        ];
    }

    public function provideCollections(): iterable
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $mappingComponent = new MappingComponentStruct($portalNodeKey, FirstEntity::class, 'external-1');

        yield FileReferenceRequestKeyCollection::class => [
            static fn (iterable $items) => new FileReferenceRequestKeyCollection($items),
            $this->createMock(FileReferenceRequestKeyInterface::class),
        ];

        yield IdentityRedirectKeyCollection::class => [
            static fn (iterable $items) => new IdentityRedirectKeyCollection($items),
            $this->createMock(IdentityRedirectKeyInterface::class),
        ];

        yield JobKeyCollection::class => [
            static fn (iterable $items) => new JobKeyCollection($items),
            $this->createMock(JobKeyInterface::class),
        ];

        yield RouteKeyCollection::class => [
            static fn (iterable $items) => new RouteKeyCollection($items),
            $this->createMock(RouteKeyInterface::class),
        ];

        yield IdentityErrorCreatePayloads::class => [
            static fn (iterable $items) => new IdentityErrorCreatePayloads($items),
            new IdentityErrorCreatePayload($mappingComponent, new \RuntimeException()),
        ];

        yield IdentityErrorCreateResults::class => [
            static fn (iterable $items) => new IdentityErrorCreateResults($items),
            new IdentityErrorCreateResult($this->createMock(IdentityErrorKeyInterface::class)),
        ];

        yield IdentityPersistPayloadCollection::class => [
            static fn (iterable $items) => new IdentityPersistPayloadCollection($items),
            new IdentityPersistDeletePayload($this->createMock(MappingNodeKeyInterface::class)),
        ];

        yield IdentityRedirectCreatePayloadCollection::class => [
            static fn (iterable $items) => new IdentityRedirectCreatePayloadCollection($items),
            new IdentityRedirectCreatePayload($portalNodeKey, 'source-1', $portalNodeKey, 'target-1', FirstEntity::class),
        ];

        yield IdentityRedirectCreateResultCollection::class => [
            static fn (iterable $items) => new IdentityRedirectCreateResultCollection($items),
            new IdentityRedirectCreateResult($this->createMock(IdentityRedirectKeyInterface::class)),
        ];

        yield PortalNodeCreatePayloads::class => [
            static fn (iterable $items) => new PortalNodeCreatePayloads($items),
            new PortalNodeCreatePayload(Portal::class),
        ];

        yield PortalNodeCreateResults::class => [
            static fn (iterable $items) => new PortalNodeCreateResults($items),
            new PortalNodeCreateResult($portalNodeKey),
        ];

        yield PortalNodeAliasSetPayloads::class => [
            static fn (iterable $items) => new PortalNodeAliasSetPayloads($items),
            new PortalNodeAliasSetPayload($portalNodeKey, 'alias'),
        ];

        yield PortalNodeConfigurationSetPayloads::class => [
            static fn (iterable $items) => new PortalNodeConfigurationSetPayloads($items),
            new PortalNodeConfigurationSetPayload($portalNodeKey, null),
        ];

        yield PortalNodeStorageSetItems::class => [
            static fn (iterable $items) => new PortalNodeStorageSetItems($items),
            new PortalNodeStorageSetItem('storage-key', 'value', 'type', null),
        ];

        yield RouteCreatePayloads::class => [
            static fn (iterable $items) => new RouteCreatePayloads($items),
            new RouteCreatePayload($portalNodeKey, $portalNodeKey, FirstEntity::class),
        ];

        yield RouteCreateResults::class => [
            static fn (iterable $items) => new RouteCreateResults($items),
            new RouteCreateResult($this->createMock(RouteKeyInterface::class)),
        ];

        yield WebHttpHandlerConfigurationSetPayloads::class => [
            static fn (iterable $items) => new WebHttpHandlerConfigurationSetPayloads($items),
            new WebHttpHandlerConfigurationSetPayload($portalNodeKey, 'path', 'config-key'),
        ];
    }

    /**
     * @return iterable<AttachmentAwareInterface>
     */
    private function iterateAttachmentAwareActionStructs(): iterable
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $mappingNodeKey = $this->createMock(MappingNodeKeyInterface::class);
        $fileReferenceRequestKey = $this->createMock(FileReferenceRequestKeyInterface::class);
        $identityRedirectKey = $this->createMock(IdentityRedirectKeyInterface::class);
        $jobKey = $this->createMock(JobKeyInterface::class);
        $routeKey = $this->createMock(RouteKeyInterface::class);
        $identityErrorKey = $this->createMock(IdentityErrorKeyInterface::class);
        $entityCollection = new DatasetEntityCollection();
        $mappedDatasetEntityCollection = new MappedDatasetEntityCollection();
        $portalNodeKeys = new PortalNodeKeyCollection();
        $portalClass = Portal::class;
        $externalId = '1c1500cf-241b-4ecc-bdb1-f691daf59481';
        $entityType = FirstEntity::class;
        $mappingComponentStruct = new MappingComponentStruct($portalNodeKey, $entityType, $externalId);
        $jobKeys = new JobKeyCollection();
        $routeKeys = new RouteKeyCollection();
        $createdAt = \date_create();

        yield new FileReferencePersistRequestPayload($portalNodeKey);
        yield new FileReferencePersistRequestResult($portalNodeKey);
        yield new FileReferenceGetRequestCriteria($portalNodeKey, new FileReferenceRequestKeyCollection());
        yield new FileReferenceGetRequestResult($portalNodeKey, $fileReferenceRequestKey, '');
        yield new IdentityRedirectCreatePayload($portalNodeKey, '', $portalNodeKey, '', $entityType);
        yield new IdentityRedirectCreatePayloadCollection();
        yield new IdentityRedirectCreateResult($identityRedirectKey);
        yield new IdentityRedirectCreateResultCollection();
        yield new IdentityRedirectDeleteCriteria(new IdentityRedirectKeyCollection([
            $identityRedirectKey,
        ]));
        yield new IdentityRedirectOverviewCriteria();
        yield new IdentityRedirectOverviewResult($identityRedirectKey, $portalNodeKey, '', $portalNodeKey, '', $entityType, $createdAt);
        yield new IdentityMapPayload($portalNodeKey, $entityCollection);
        yield new IdentityMapResult($mappedDatasetEntityCollection);
        yield new IdentityOverviewCriteria();
        yield new IdentityOverviewResult($portalNodeKey, $mappingNodeKey, $externalId, $entityType, $createdAt);
        yield new IdentityPersistPayload($portalNodeKey, new IdentityPersistPayloadCollection());
        yield new IdentityReflectPayload($portalNodeKey, $mappedDatasetEntityCollection);
        yield new IdentityErrorCreatePayloads();
        yield new IdentityErrorCreatePayload($mappingComponentStruct, new \Exception());
        yield new IdentityErrorCreateResults();
        yield new IdentityErrorCreateResult($identityErrorKey);
        yield new JobCreatePayload('', $mappingComponentStruct, null);
        yield new JobCreateResult($jobKey);
        yield new JobDeleteCriteria($jobKeys);
        yield new JobFailPayload($jobKeys, $createdAt, '');
        yield new JobFailResult($jobKeys, $jobKeys);
        yield new JobFinishPayload($jobKeys, $createdAt, '');
        yield new JobFinishResult($jobKeys, $jobKeys);
        yield new JobGetCriteria($jobKeys);
        yield new JobGetResult('', $jobKey, $mappingComponentStruct, null);
        yield new JobListFinishedResult($jobKey);
        yield new JobSchedulePayload($jobKeys, $createdAt, '');
        yield new JobScheduleResult($jobKeys, $jobKeys);
        yield new JobStartPayload($jobKeys, $createdAt, '');
        yield new JobStartResult($jobKeys, $jobKeys);
        yield new PortalExtensionActivatePayload($portalNodeKey);
        yield new PortalExtensionActivateResult([], []);
        yield new PortalExtensionDeactivatePayload($portalNodeKey);
        yield new PortalExtensionDeactivateResult([], []);
        yield new PortalExtensionFindResult();
        yield new PortalNodeCreatePayloads();
        yield new PortalNodeCreatePayload($portalClass);
        yield new PortalNodeCreateResults();
        yield new PortalNodeCreateResult($portalNodeKey);
        yield new PortalNodeDeleteCriteria($portalNodeKeys);
        yield new PortalNodeGetCriteria($portalNodeKeys);
        yield new PortalNodeGetResult($portalNodeKey, $portalClass);
        yield new PortalNodeListResult($portalNodeKey);
        yield new PortalNodeOverviewCriteria();
        yield new PortalNodeOverviewResult($portalNodeKey, $portalClass, $createdAt);
        yield new PortalNodeConfigurationGetCriteria($portalNodeKeys);
        yield new PortalNodeConfigurationGetResult($portalNodeKey, []);
        yield new PortalNodeConfigurationSetPayload($portalNodeKey, []);
        yield new PortalNodeConfigurationSetPayloads();
        yield new PortalNodeStorageClearCriteria($portalNodeKey);
        yield new PortalNodeStorageDeleteCriteria($portalNodeKey, new StringCollection());
        yield new PortalNodeStorageGetResult($portalNodeKey, '', '', '');
        yield new PortalNodeStorageGetCriteria($portalNodeKey, new StringCollection());
        yield new PortalNodeStorageListCriteria($portalNodeKey);
        yield new PortalNodeStorageListResult($portalNodeKey, '', '', '');
        yield new PortalNodeStorageSetPayload($portalNodeKey, new PortalNodeStorageSetItems());
        yield new PortalNodeStorageSetItem('', '', '', null);
        yield new PortalNodeStorageSetItems();
        yield new PortalNodeAliasFindCriteria([]);
        yield new PortalNodeAliasFindResult($portalNodeKey, null);
        yield new PortalNodeAliasGetCriteria($portalNodeKeys);
        yield new PortalNodeAliasGetResult($portalNodeKey, '');
        yield new PortalNodeAliasOverviewCriteria();
        yield new PortalNodeAliasOverviewResult($portalNodeKey, '');
        yield new PortalNodeAliasSetPayload($portalNodeKey, null);
        yield new PortalNodeAliasSetPayloads();
        yield new RouteCreatePayload($portalNodeKey, $portalNodeKey, $entityType);
        yield new RouteCreatePayloads();
        yield new RouteCreateResult($routeKey);
        yield new RouteCreateResults();
        yield new RouteDeleteCriteria($routeKeys);
        yield new RouteFindCriteria($portalNodeKey, $portalNodeKey, $entityType);
        yield new RouteFindResult($routeKey);
        yield new RouteGetCriteria($routeKeys);
        yield new RouteGetResult($routeKey, $portalNodeKey, $portalNodeKey, $entityType, []);
        yield new ReceptionRouteListCriteria($portalNodeKey, $entityType);
        yield new ReceptionRouteListResult($routeKey);
        yield new RouteOverviewCriteria();
        yield new RouteOverviewResult($routeKey, $entityType, $portalNodeKey, $portalClass, $portalNodeKey, $portalClass, $createdAt, []);
        yield new RouteCapabilityOverviewCriteria();
        yield new RouteCapabilityOverviewResult('', $createdAt);
        yield new WebHttpHandlerConfigurationFindCriteria($portalNodeKey, '', '');
        yield new WebHttpHandlerConfigurationFindResult(null);
        yield new WebHttpHandlerConfigurationSetPayload($portalNodeKey, '', '');
        yield new WebHttpHandlerConfigurationSetPayloads();
    }

    /**
     * @return array{PortalExtensionContract, PortalExtensionContract}
     */
    private function createPortalExtensions(): array
    {
        return [
            new class() extends PortalExtensionContract {
                public function supports(): string
                {
                    return Portal::class;
                }
            },
            new class() extends PortalExtensionContract {
                public function supports(): string
                {
                    return Portal::class;
                }

                public function isActiveByDefault(): bool
                {
                    return false;
                }
            },
        ];
    }
}
