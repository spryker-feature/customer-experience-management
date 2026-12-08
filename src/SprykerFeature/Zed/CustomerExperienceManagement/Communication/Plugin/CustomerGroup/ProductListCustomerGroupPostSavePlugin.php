<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Communication\Plugin\CustomerGroup;

use Generated\Shared\Transfer\CustomerGroupTransfer;
use Spryker\Zed\CustomerGroupExtension\Dependency\Plugin\CustomerGroupPostSavePluginInterface;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;

/**
 * @method \SprykerFeature\Zed\CustomerExperienceManagement\Business\CustomerExperienceManagementBusinessFactory getBusinessFactory()
 * @method \SprykerFeature\Zed\CustomerExperienceManagement\Communication\CustomerExperienceManagementCommunicationFactory getFactory()
 */
class ProductListCustomerGroupPostSavePlugin extends AbstractPlugin implements CustomerGroupPostSavePluginInterface
{
    /**
     * {@inheritDoc}
     * - Applies `CustomerGroupTransfer.productListAssignment` when it is set.
     * - Removes the product lists listed in `CustomerGroupTransfer.productListAssignment.idsProductListToDeAssign` from the customer group.
     * - Assigns the product lists listed in `CustomerGroupTransfer.productListAssignment.idsProductListToAssign` that are not assigned yet.
     *
     * @api
     */
    public function postSave(CustomerGroupTransfer $customerGroupTransfer): CustomerGroupTransfer
    {
        return $this->getBusinessFactory()
            ->createCustomerGroupProductListRelationWriter()
            ->saveCustomerGroupProductListRelations($customerGroupTransfer);
    }
}
