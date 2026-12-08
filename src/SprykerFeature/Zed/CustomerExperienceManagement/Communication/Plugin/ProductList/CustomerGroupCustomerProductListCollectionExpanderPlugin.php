<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Communication\Plugin\ProductList;

use Generated\Shared\Transfer\CustomerProductListCollectionTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use Spryker\Zed\ProductListExtension\Dependency\Plugin\CustomerProductListCollectionExpanderPluginInterface;

/**
 * @method \SprykerFeature\Zed\CustomerExperienceManagement\Business\CustomerExperienceManagementBusinessFactory getBusinessFactory()
 * @method \SprykerFeature\Zed\CustomerExperienceManagement\Communication\CustomerExperienceManagementCommunicationFactory getFactory()
 */
class CustomerGroupCustomerProductListCollectionExpanderPlugin extends AbstractPlugin implements CustomerProductListCollectionExpanderPluginInterface
{
    /**
     * {@inheritDoc}
     * - Returns the collection unchanged when `CustomerTransfer.idCustomer` is not set.
     * - Resolves the customer groups of the customer with `CustomerGroupFacade::getCustomerGroupCollectionByCustomer()`, including the groups of the company and the business units of the current company user.
     * - Adds the IDs of the product lists assigned to these customer groups, whitelists to `whitelistIds` and blacklists to `blacklistIds`.
     *
     * @api
     */
    public function expand(
        CustomerTransfer $customerTransfer,
        CustomerProductListCollectionTransfer $customerProductListCollectionTransfer
    ): CustomerProductListCollectionTransfer {
        return $this->getBusinessFactory()
            ->createCustomerProductListCollectionExpander()
            ->expandCustomerProductListCollection($customerTransfer, $customerProductListCollectionTransfer);
    }
}
