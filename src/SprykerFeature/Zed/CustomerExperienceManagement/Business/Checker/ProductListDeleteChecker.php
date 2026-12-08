<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\Checker;

use Generated\Shared\Transfer\MessageTransfer;
use Generated\Shared\Transfer\ProductListResponseTransfer;
use Generated\Shared\Transfer\ProductListTransfer;
use SprykerFeature\Zed\CustomerExperienceManagement\Persistence\CustomerExperienceManagementRepositoryInterface;

class ProductListDeleteChecker implements ProductListDeleteCheckerInterface
{
    protected const string MESSAGE_PRODUCT_LIST_USED_BY_CUSTOMER_GROUP = 'Unable to delete Product List since it\'s used by Customer Group "%customer_group%".';

    protected const string MESSAGE_PARAMETER_CUSTOMER_GROUP = '%customer_group%';

    protected const int CUSTOMER_GROUP_MESSAGE_LIMIT = 10;

    public function __construct(
        protected CustomerExperienceManagementRepositoryInterface $customerExperienceManagementRepository
    ) {
    }

    public function checkProductListIsDeletable(ProductListTransfer $productListTransfer): ProductListResponseTransfer
    {
        $productListResponseTransfer = (new ProductListResponseTransfer())
            ->setProductList($productListTransfer)
            ->setIsSuccessful(true);

        $customerGroupTransfers = $this->customerExperienceManagementRepository->getCustomerGroupTransfersByIdProductList(
            $productListTransfer->getIdProductListOrFail(),
            static::CUSTOMER_GROUP_MESSAGE_LIMIT,
        );

        foreach ($customerGroupTransfers as $customerGroupTransfer) {
            $productListResponseTransfer
                ->setIsSuccessful(false)
                ->addMessage(
                    (new MessageTransfer())
                        ->setValue(static::MESSAGE_PRODUCT_LIST_USED_BY_CUSTOMER_GROUP)
                        ->setParameters([static::MESSAGE_PARAMETER_CUSTOMER_GROUP => $customerGroupTransfer->getNameOrFail()]),
                );
        }

        return $productListResponseTransfer;
    }
}
