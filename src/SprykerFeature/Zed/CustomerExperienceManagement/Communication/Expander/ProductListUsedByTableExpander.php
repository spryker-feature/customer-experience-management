<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Communication\Expander;

use Generated\Shared\Transfer\ButtonCollectionTransfer;
use Generated\Shared\Transfer\ButtonTransfer;
use Generated\Shared\Transfer\CustomerGroupTransfer;
use Generated\Shared\Transfer\ProductListUsedByTableRowTransfer;
use Generated\Shared\Transfer\ProductListUsedByTableTransfer;
use SprykerFeature\Zed\CustomerExperienceManagement\Communication\Plugin\CustomerGroup\ManageRelationsCustomerGroupFormTabExpanderPlugin;
use SprykerFeature\Zed\CustomerExperienceManagement\Persistence\CustomerExperienceManagementRepositoryInterface;

class ProductListUsedByTableExpander implements ProductListUsedByTableExpanderInterface
{
    protected const string ROW_TITLE_CUSTOMER_GROUP = 'Customer Group';

    protected const string BUTTON_TITLE_EDIT = 'Edit';

    /**
     * The `#tab-content-<name>` fragment opens that tab of the edit page.
     */
    protected const string BUTTON_URL_TEMPLATE_CUSTOMER_GROUP_EDIT = '/customer-group/edit?id-customer-group=%d#tab-content-%s';

    protected const string BUTTON_OPTION_CLASS = 'class';

    protected const string BUTTON_CLASS_EDIT = 'btn-edit';

    public function __construct(
        protected CustomerExperienceManagementRepositoryInterface $customerExperienceManagementRepository
    ) {
    }

    public function expandWithCustomerGroups(ProductListUsedByTableTransfer $productListUsedByTableTransfer): ProductListUsedByTableTransfer
    {
        $customerGroupTransfers = $this->customerExperienceManagementRepository->getCustomerGroupTransfersByIdProductList(
            $productListUsedByTableTransfer->getProductListOrFail()->getIdProductListOrFail(),
        );

        foreach ($customerGroupTransfers as $customerGroupTransfer) {
            $productListUsedByTableTransfer->addRow($this->createRow($customerGroupTransfer));
        }

        return $productListUsedByTableTransfer;
    }

    protected function createRow(CustomerGroupTransfer $customerGroupTransfer): ProductListUsedByTableRowTransfer
    {
        return (new ProductListUsedByTableRowTransfer())
            ->setTitle(static::ROW_TITLE_CUSTOMER_GROUP)
            ->setName($customerGroupTransfer->getNameOrFail())
            ->setActionButtons(
                (new ButtonCollectionTransfer())->addButton(
                    (new ButtonTransfer())
                        ->setTitle(static::BUTTON_TITLE_EDIT)
                        ->setUrl(sprintf(
                            static::BUTTON_URL_TEMPLATE_CUSTOMER_GROUP_EDIT,
                            $customerGroupTransfer->getIdCustomerGroupOrFail(),
                            ManageRelationsCustomerGroupFormTabExpanderPlugin::TAB_NAME,
                        ))
                        ->setDefaultOptions([static::BUTTON_OPTION_CLASS => static::BUTTON_CLASS_EDIT]),
                ),
            );
    }
}
