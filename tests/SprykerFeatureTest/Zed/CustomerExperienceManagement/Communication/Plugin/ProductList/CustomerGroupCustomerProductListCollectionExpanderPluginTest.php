<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\CustomerExperienceManagement\Communication\Plugin\ProductList;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CustomerGroupTransfer;
use Generated\Shared\Transfer\CustomerProductListCollectionTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\ProductListTransfer;
use Orm\Zed\Company\Persistence\Map\SpyCompanyTableMap;
use Orm\Zed\ProductList\Persistence\Map\SpyProductListTableMap;
use SprykerFeature\Zed\CustomerExperienceManagement\Communication\Plugin\ProductList\CustomerGroupCustomerProductListCollectionExpanderPlugin;
use SprykerFeatureTest\Zed\CustomerExperienceManagement\CustomerExperienceManagementCommunicationTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group CustomerExperienceManagement
 * @group Communication
 * @group Plugin
 * @group ProductList
 * @group CustomerGroupCustomerProductListCollectionExpanderPluginTest
 * Add your own group annotations below this line
 */
class CustomerGroupCustomerProductListCollectionExpanderPluginTest extends Unit
{
    protected const int ID_EXISTING_PRODUCT_LIST = 2147483600;

    protected CustomerExperienceManagementCommunicationTester $tester;

    public function testExpandAddsTheProductListsOfTheCompanyGroupsByTypeAndKeepsExistingIds(): void
    {
        // Arrange
        $this->tester->setCompanyUserCustomerGroupProviderPlugin();
        $companyTransfer = $this->haveActiveCompany();
        $customerGroupTransfer = $this->tester->haveCustomerGroup();
        $this->tester->haveCompanyMembership($customerGroupTransfer, $companyTransfer);
        $whitelistTransfer = $this->haveProductListOfType(SpyProductListTableMap::COL_TYPE_WHITELIST);
        $blacklistTransfer = $this->haveProductListOfType(SpyProductListTableMap::COL_TYPE_BLACKLIST);
        $this->tester->haveProductListRelation($customerGroupTransfer, $whitelistTransfer);
        $this->tester->haveProductListRelation($customerGroupTransfer, $blacklistTransfer);
        $customerTransfer = $this->haveCustomerShoppingIn($companyTransfer, $this->haveBusinessUnit($companyTransfer));

        // Act
        $customerProductListCollectionTransfer = $this->expand($customerTransfer, (new CustomerProductListCollectionTransfer())->addWhitelistId(static::ID_EXISTING_PRODUCT_LIST));

        // Assert
        $this->assertSame([static::ID_EXISTING_PRODUCT_LIST, $whitelistTransfer->getIdProductListOrFail()], $customerProductListCollectionTransfer->getWhitelistIds());
        $this->assertSame([$blacklistTransfer->getIdProductListOrFail()], $customerProductListCollectionTransfer->getBlacklistIds());
    }

    public function testExpandAddsTheProductListsOfAnAncestorBusinessUnitGroupButNotOfASiblingBusinessUnitGroup(): void
    {
        // Arrange
        $this->tester->setCompanyUserCustomerGroupProviderPlugin();
        $companyTransfer = $this->haveActiveCompany();
        $parentCompanyBusinessUnitTransfer = $this->haveBusinessUnit($companyTransfer);
        $siblingCompanyBusinessUnitTransfer = $this->haveBusinessUnit($companyTransfer, $parentCompanyBusinessUnitTransfer);
        $parentCustomerGroupTransfer = $this->haveCustomerGroupOfBusinessUnit($parentCompanyBusinessUnitTransfer);
        $parentWhitelistTransfer = $this->haveProductListOfTypeAssignedTo($parentCustomerGroupTransfer, SpyProductListTableMap::COL_TYPE_WHITELIST);
        $parentBlacklistTransfer = $this->haveProductListOfTypeAssignedTo($parentCustomerGroupTransfer, SpyProductListTableMap::COL_TYPE_BLACKLIST);
        $this->haveProductListOfGroupOfBusinessUnit($siblingCompanyBusinessUnitTransfer);
        $customerTransfer = $this->haveCustomerShoppingIn($companyTransfer, $this->haveBusinessUnit($companyTransfer, $parentCompanyBusinessUnitTransfer));

        // Act
        $customerProductListCollectionTransfer = $this->expand($customerTransfer, new CustomerProductListCollectionTransfer());

        // Assert
        $this->assertSame([$parentWhitelistTransfer->getIdProductListOrFail()], $customerProductListCollectionTransfer->getWhitelistIds());
        $this->assertSame([$parentBlacklistTransfer->getIdProductListOrFail()], $customerProductListCollectionTransfer->getBlacklistIds());
    }

    public function testExpandAddsAProductListOnceWhenTwoGroupsOfTheCustomerHaveIt(): void
    {
        // Arrange
        $this->tester->setCompanyUserCustomerGroupProviderPlugin();
        $companyTransfer = $this->haveActiveCompany();
        $parentCompanyBusinessUnitTransfer = $this->haveBusinessUnit($companyTransfer);
        $companyCustomerGroupTransfer = $this->tester->haveCustomerGroup();
        $this->tester->haveCompanyMembership($companyCustomerGroupTransfer, $companyTransfer);
        $productListTransfer = $this->haveProductListOfTypeAssignedTo($companyCustomerGroupTransfer, SpyProductListTableMap::COL_TYPE_WHITELIST);
        $this->tester->haveProductListRelation($this->haveCustomerGroupOfBusinessUnit($parentCompanyBusinessUnitTransfer), $productListTransfer);
        $customerTransfer = $this->haveCustomerShoppingIn($companyTransfer, $this->haveBusinessUnit($companyTransfer, $parentCompanyBusinessUnitTransfer));

        // Act
        $customerProductListCollectionTransfer = $this->expand($customerTransfer, new CustomerProductListCollectionTransfer());

        // Assert
        $this->assertSame([$productListTransfer->getIdProductListOrFail()], $customerProductListCollectionTransfer->getWhitelistIds());
        $this->assertSame([], $customerProductListCollectionTransfer->getBlacklistIds());
    }

    public function testExpandReturnsTheCollectionUnchangedForAGuest(): void
    {
        // Arrange
        $this->tester->setCompanyUserCustomerGroupProviderPlugin();

        // Act
        $customerProductListCollectionTransfer = $this->expand(new CustomerTransfer(), (new CustomerProductListCollectionTransfer())->addBlacklistId(static::ID_EXISTING_PRODUCT_LIST));

        // Assert
        $this->assertSame([static::ID_EXISTING_PRODUCT_LIST], $customerProductListCollectionTransfer->getBlacklistIds());
        $this->assertSame([], $customerProductListCollectionTransfer->getWhitelistIds());
    }

    public function testExpandAddsNothingForACustomerWithoutGroups(): void
    {
        // Arrange
        $this->tester->setCompanyUserCustomerGroupProviderPlugin();
        $companyTransfer = $this->haveActiveCompany();
        $customerTransfer = $this->haveCustomerShoppingIn($companyTransfer, $this->haveBusinessUnit($companyTransfer));

        // Act
        $customerProductListCollectionTransfer = $this->expand($customerTransfer, new CustomerProductListCollectionTransfer());

        // Assert
        $this->assertSame([], $customerProductListCollectionTransfer->getWhitelistIds());
        $this->assertSame([], $customerProductListCollectionTransfer->getBlacklistIds());
    }

    protected function expand(
        CustomerTransfer $customerTransfer,
        CustomerProductListCollectionTransfer $customerProductListCollectionTransfer
    ): CustomerProductListCollectionTransfer {
        return (new CustomerGroupCustomerProductListCollectionExpanderPlugin())->expand($customerTransfer, $customerProductListCollectionTransfer);
    }

    protected function haveProductListOfGroupOfBusinessUnit(CompanyBusinessUnitTransfer $companyBusinessUnitTransfer): ProductListTransfer
    {
        return $this->haveProductListOfTypeAssignedTo(
            $this->haveCustomerGroupOfBusinessUnit($companyBusinessUnitTransfer),
            SpyProductListTableMap::COL_TYPE_WHITELIST,
        );
    }

    protected function haveCustomerGroupOfBusinessUnit(CompanyBusinessUnitTransfer $companyBusinessUnitTransfer): CustomerGroupTransfer
    {
        $customerGroupTransfer = $this->tester->haveCustomerGroup();
        $this->tester->haveCompanyBusinessUnitMembership($customerGroupTransfer, $companyBusinessUnitTransfer);

        return $customerGroupTransfer;
    }

    protected function haveProductListOfTypeAssignedTo(CustomerGroupTransfer $customerGroupTransfer, string $type): ProductListTransfer
    {
        $productListTransfer = $this->haveProductListOfType($type);
        $this->tester->haveProductListRelation($customerGroupTransfer, $productListTransfer);

        return $productListTransfer;
    }

    protected function haveProductListOfType(string $type): ProductListTransfer
    {
        return $this->tester->haveProductList([ProductListTransfer::TYPE => $type]);
    }

    protected function haveActiveCompany(): CompanyTransfer
    {
        return $this->tester->haveCompany([
            CompanyTransfer::IS_ACTIVE => true,
            CompanyTransfer::STATUS => SpyCompanyTableMap::COL_STATUS_APPROVED,
        ]);
    }

    protected function haveBusinessUnit(
        CompanyTransfer $companyTransfer,
        ?CompanyBusinessUnitTransfer $parentCompanyBusinessUnitTransfer = null
    ): CompanyBusinessUnitTransfer {
        return $this->tester->haveCompanyBusinessUnit([
            CompanyBusinessUnitTransfer::FK_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CompanyBusinessUnitTransfer::FK_PARENT_COMPANY_BUSINESS_UNIT => $parentCompanyBusinessUnitTransfer?->getIdCompanyBusinessUnitOrFail(),
        ]);
    }

    protected function haveCustomerShoppingIn(CompanyTransfer $companyTransfer, CompanyBusinessUnitTransfer $companyBusinessUnitTransfer): CustomerTransfer
    {
        return $this->tester->createCustomerShoppingAs(
            $this->tester->haveCompanyUserInCompanyBusinessUnit($companyBusinessUnitTransfer->setFkCompany($companyTransfer->getIdCompanyOrFail())),
        );
    }
}
