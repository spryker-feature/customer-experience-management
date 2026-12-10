<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit;

use Generated\Shared\Transfer\CompanyTransfer;

interface CompanyUnitAddressValidatorInterface
{
    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CompanyUnitAddressTransfer> $addressesIndexedByCode
     * @param array<string, string> $companyCodesIndexedByValidAddressCode
     * @param array<string, int> $countryIdsIndexedByIso2Code
     * @param array<string, int> $labelIdsIndexedByName
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    public function validateAddresses(
        array $row,
        ?CompanyTransfer $companyTransfer,
        array $addressesIndexedByCode,
        array $companyCodesIndexedByValidAddressCode,
        array $countryIdsIndexedByIso2Code,
        array $labelIdsIndexedByName,
        array $propertyNamesInFile
    ): array;
}
