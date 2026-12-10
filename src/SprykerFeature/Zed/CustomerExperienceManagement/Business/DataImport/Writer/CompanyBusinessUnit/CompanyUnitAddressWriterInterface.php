<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CompanyBusinessUnit;

interface CompanyUnitAddressWriterInterface
{
    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CompanyUnitAddressTransfer> $addressesIndexedByCode
     * @param array<string, int> $countryIdsIndexedByIso2Code
     * @param array<string, int> $labelIdsIndexedByName
     *
     * @return array<string, \Generated\Shared\Transfer\CompanyUnitAddressTransfer>
     */
    public function saveCompanyUnitAddresses(
        array $row,
        int $idCompanyBusinessUnit,
        int $idCompany,
        array $addressesIndexedByCode,
        array $countryIdsIndexedByIso2Code,
        array $labelIdsIndexedByName
    ): array;
}
