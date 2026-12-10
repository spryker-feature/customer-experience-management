<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit;

interface CompanyBusinessUnitReaderInterface
{
    /**
     * @param array<string> $companyCodes
     *
     * @return array<string, \Generated\Shared\Transfer\CompanyTransfer>
     */
    public function getCompaniesIndexedByCode(array $companyCodes): array;

    /**
     * @param array<string> $businessUnitCodes
     * @param array<int> $companyIds
     *
     * @return array<int, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer>
     */
    public function getCompanyBusinessUnitsIndexedById(array $businessUnitCodes, array $companyIds): array;

    /**
     * @param array<string> $addressCodes
     *
     * @return array<string, \Generated\Shared\Transfer\CompanyUnitAddressTransfer>
     */
    public function getCompanyUnitAddressesIndexedByCode(array $addressCodes): array;

    /**
     * @return array<string, int>
     */
    public function getCountryIdsIndexedByIso2Code(): array;

    /**
     * @return array<string, int>
     */
    public function getCompanyUnitAddressLabelIdsIndexedByName(): array;

    /**
     * @return array<string, int>
     */
    public function getPermissionIdsIndexedByKey(): array;

    /**
     * @return array<int, int|null>
     */
    public function getParentCompanyBusinessUnitIdsIndexedByIdCompanyBusinessUnit(): array;

    /**
     * @param array<int> $companyBusinessUnitIds
     *
     * @return array<int, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer>
     */
    public function getCompanyBusinessUnitsWithCompanyIndexedById(array $companyBusinessUnitIds): array;

    /**
     * @param array<int> $companyBusinessUnitIds
     *
     * @return array<int, array<\Generated\Shared\Transfer\CompanyUnitAddressTransfer>>
     */
    public function getCompanyUnitAddressesGroupedByIdCompanyBusinessUnit(array $companyBusinessUnitIds): array;

    /**
     * @param array<int> $companyUnitAddressIds
     *
     * @return array<int, array<string>>
     */
    public function getLabelNamesGroupedByIdCompanyUnitAddress(array $companyUnitAddressIds): array;

    public function getMaxNumberOfAddressesPerCompanyBusinessUnit(): int;
}
