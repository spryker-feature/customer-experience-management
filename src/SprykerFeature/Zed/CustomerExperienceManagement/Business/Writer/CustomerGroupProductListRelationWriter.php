<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\Writer;

use Generated\Shared\Transfer\CustomerGroupToProductListAssignmentTransfer;
use Generated\Shared\Transfer\CustomerGroupTransfer;
use Spryker\Zed\Kernel\Persistence\EntityManager\TransactionTrait;
use SprykerFeature\Zed\CustomerExperienceManagement\CustomerExperienceManagementConfig;
use SprykerFeature\Zed\CustomerExperienceManagement\Persistence\CustomerExperienceManagementEntityManagerInterface;

class CustomerGroupProductListRelationWriter implements CustomerGroupProductListRelationWriterInterface
{
    use TransactionTrait;

    public function __construct(
        protected CustomerExperienceManagementEntityManagerInterface $customerExperienceManagementEntityManager,
        protected CustomerExperienceManagementConfig $customerExperienceManagementConfig
    ) {
    }

    public function saveCustomerGroupProductListRelations(CustomerGroupTransfer $customerGroupTransfer): CustomerGroupTransfer
    {
        $customerGroupToProductListAssignmentTransfer = $customerGroupTransfer->getProductListAssignment();

        if ($customerGroupToProductListAssignmentTransfer === null) {
            return $customerGroupTransfer;
        }

        $idCustomerGroup = $customerGroupTransfer->getIdCustomerGroupOrFail();

        $this->getTransactionHandler()->handleTransaction(function () use ($idCustomerGroup, $customerGroupToProductListAssignmentTransfer): void {
            $this->executeSaveCustomerGroupProductListRelationsTransaction($idCustomerGroup, $customerGroupToProductListAssignmentTransfer);
        });

        return $customerGroupTransfer;
    }

    protected function executeSaveCustomerGroupProductListRelationsTransaction(
        int $idCustomerGroup,
        CustomerGroupToProductListAssignmentTransfer $customerGroupToProductListAssignmentTransfer
    ): void {
        $chunkSize = max(1, $this->customerExperienceManagementConfig->getCustomerGroupRelationChunkSize());
        $productListIdsToAssign = array_values(array_unique($customerGroupToProductListAssignmentTransfer->getIdsProductListToAssign()));

        foreach (array_chunk($customerGroupToProductListAssignmentTransfer->getIdsProductListToDeAssign(), $chunkSize) as $productListIdsChunk) {
            $this->customerExperienceManagementEntityManager->deleteCustomerGroupToProductListRelations($idCustomerGroup, $productListIdsChunk);
        }

        foreach (array_chunk($productListIdsToAssign, $chunkSize) as $productListIdsChunk) {
            $this->customerExperienceManagementEntityManager->createCustomerGroupToProductListRelations([$idCustomerGroup => $productListIdsChunk]);
        }
    }
}
