<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Communication\Plugin\ProductListGui;

use Generated\Shared\Transfer\ProductListUsedByTableTransfer;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use Spryker\Zed\ProductListGuiExtension\Dependency\Plugin\ProductListUsedByTableExpanderPluginInterface;

/**
 * @method \SprykerFeature\Zed\CustomerExperienceManagement\Communication\CustomerExperienceManagementCommunicationFactory getFactory()
 */
class CustomerGroupProductListUsedByTableExpanderPlugin extends AbstractPlugin implements ProductListUsedByTableExpanderPluginInterface
{
    /**
     * {@inheritDoc}
     * - Requires `ProductListUsedByTableTransfer.productList.idProductList`.
     * - Adds one row per customer group the product list is assigned to.
     * - Each row has an `Edit` button that opens the customer group's Back Office edit page.
     *
     * @api
     */
    public function expand(ProductListUsedByTableTransfer $productListUsedByTableTransfer): ProductListUsedByTableTransfer
    {
        return $this->getFactory()
            ->createProductListUsedByTableExpander()
            ->expandWithCustomerGroups($productListUsedByTableTransfer);
    }
}
