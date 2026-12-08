<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\CustomerExperienceManagement\Helper;

use Codeception\Module;
use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CustomerGroupTransfer;
use Generated\Shared\Transfer\ProductListTransfer;
use Orm\Zed\CustomerExperienceManagement\Persistence\SpyCustomerGroupToCompany;
use Orm\Zed\CustomerExperienceManagement\Persistence\SpyCustomerGroupToCompanyBusinessUnit;
use Orm\Zed\CustomerExperienceManagement\Persistence\SpyCustomerGroupToProductList;

class CustomerGroupMembershipHelper extends Module
{
    public function haveCompanyMembership(CustomerGroupTransfer $customerGroupTransfer, CompanyTransfer $companyTransfer): void
    {
        (new SpyCustomerGroupToCompany())
            ->setFkCustomerGroup($customerGroupTransfer->getIdCustomerGroupOrFail())
            ->setFkCompany($companyTransfer->getIdCompanyOrFail())
            ->save();
    }

    public function haveCompanyBusinessUnitMembership(
        CustomerGroupTransfer $customerGroupTransfer,
        CompanyBusinessUnitTransfer $companyBusinessUnitTransfer
    ): void {
        (new SpyCustomerGroupToCompanyBusinessUnit())
            ->setFkCustomerGroup($customerGroupTransfer->getIdCustomerGroupOrFail())
            ->setFkCompanyBusinessUnit($companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail())
            ->save();
    }

    public function haveProductListRelation(CustomerGroupTransfer $customerGroupTransfer, ProductListTransfer $productListTransfer): void
    {
        (new SpyCustomerGroupToProductList())
            ->setFkCustomerGroup($customerGroupTransfer->getIdCustomerGroupOrFail())
            ->setFkProductList($productListTransfer->getIdProductListOrFail())
            ->save();
    }
}
