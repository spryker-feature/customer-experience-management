<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Persistence;

use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerGroupCompanyBusinessUnitCollectionTransfer;
use Generated\Shared\Transfer\CustomerGroupCompanyBusinessUnitCriteriaTransfer;
use Generated\Shared\Transfer\CustomerGroupCompanyCollectionTransfer;
use Generated\Shared\Transfer\CustomerGroupCompanyCriteriaTransfer;

interface CustomerExperienceManagementRepositoryInterface
{
    public function getCustomerGroupCompanyCollection(
        CustomerGroupCompanyCriteriaTransfer $customerGroupCompanyCriteriaTransfer
    ): CustomerGroupCompanyCollectionTransfer;

    public function getCustomerGroupCompanyBusinessUnitCollection(
        CustomerGroupCompanyBusinessUnitCriteriaTransfer $customerGroupCompanyBusinessUnitCriteriaTransfer
    ): CustomerGroupCompanyBusinessUnitCollectionTransfer;

    /**
     * @param list<int> $companyIds
     *
     * @return list<int>
     */
    public function getExistingCompanyIds(array $companyIds): array;

    /**
     * @param list<int> $companyBusinessUnitIds
     *
     * @return list<int>
     */
    public function getExistingCompanyBusinessUnitIds(array $companyBusinessUnitIds): array;

    /**
     * @param list<int> $companyIds
     *
     * @return list<int>
     */
    public function getAssignedCompanyIds(int $idCustomerGroup, array $companyIds): array;

    /**
     * @param list<int> $companyBusinessUnitIds
     *
     * @return list<int>
     */
    public function getAssignedCompanyBusinessUnitIds(int $idCustomerGroup, array $companyBusinessUnitIds): array;

    public function findActiveCompanyUserByIdCompanyUserAndIdCustomer(int $idCompanyUser, int $idCustomer): ?CompanyUserTransfer;

    /**
     * @return array<int, int|null>
     */
    public function getParentCompanyBusinessUnitIdsByIdCompany(int $idCompany): array;

    /**
     * @param list<int> $companyBusinessUnitIds
     *
     * @return array<int, list<\Generated\Shared\Transfer\CustomerGroupTransfer>>
     */
    public function getCustomerGroupTransfersGroupedByIdCompanyBusinessUnit(array $companyBusinessUnitIds): array;

    /**
     * @return list<\Generated\Shared\Transfer\CustomerGroupTransfer>
     */
    public function getCustomerGroupTransfersByIdCompany(int $idCompany): array;

    /**
     * @param list<int> $customerGroupIds
     *
     * @return list<\Generated\Shared\Transfer\ProductListTransfer>
     */
    public function getProductListTransfersByCustomerGroupIds(array $customerGroupIds): array;

    /**
     * @param list<int> $productListIds
     *
     * @return list<int>
     */
    public function getExistingProductListIds(array $productListIds): array;

    /**
     * @param list<int> $productListIds
     *
     * @return list<int>
     */
    public function getAssignedProductListIds(int $idCustomerGroup, array $productListIds): array;

    /**
     * @return list<\Generated\Shared\Transfer\CustomerGroupTransfer>
     */
    public function getCustomerGroupTransfersByIdProductList(int $idProductList, ?int $limit = null): array;
}
