<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\Expander;

use Generated\Shared\Transfer\CustomerGroupTransfer;
use Generated\Shared\Transfer\CustomerProductListCollectionTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Orm\Zed\ProductList\Persistence\Map\SpyProductListTableMap;
use Spryker\Zed\CustomerGroup\Business\CustomerGroupFacadeInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Persistence\CustomerExperienceManagementRepositoryInterface;

class CustomerProductListCollectionExpander implements CustomerProductListCollectionExpanderInterface
{
    public function __construct(
        protected CustomerGroupFacadeInterface $customerGroupFacade,
        protected CustomerExperienceManagementRepositoryInterface $customerExperienceManagementRepository
    ) {
    }

    public function expandCustomerProductListCollection(
        CustomerTransfer $customerTransfer,
        CustomerProductListCollectionTransfer $customerProductListCollectionTransfer
    ): CustomerProductListCollectionTransfer {
        if (!$customerTransfer->getIdCustomer()) {
            return $customerProductListCollectionTransfer;
        }

        $customerGroupIds = $this->getCustomerGroupIds($customerTransfer);

        foreach ($this->customerExperienceManagementRepository->getProductListTransfersByCustomerGroupIds($customerGroupIds) as $productListTransfer) {
            if ($productListTransfer->getType() === SpyProductListTableMap::COL_TYPE_WHITELIST) {
                $customerProductListCollectionTransfer->addWhitelistId($productListTransfer->getIdProductListOrFail());

                continue;
            }

            $customerProductListCollectionTransfer->addBlacklistId($productListTransfer->getIdProductListOrFail());
        }

        return $customerProductListCollectionTransfer;
    }

    /**
     * @return list<int>
     */
    protected function getCustomerGroupIds(CustomerTransfer $customerTransfer): array
    {
        return array_values(array_map(
            static fn (CustomerGroupTransfer $customerGroupTransfer): int => $customerGroupTransfer->getIdCustomerGroupOrFail(),
            $this->customerGroupFacade->getCustomerGroupCollectionByCustomer($customerTransfer)->getGroups()->getArrayCopy(),
        ));
    }
}
