<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit;

use Generated\Shared\Transfer\CompanyTransfer;

interface CompanyBusinessUnitParentValidatorInterface
{
    /**
     * @param array<string, string> $row
     * @param array<int, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer> $companyBusinessUnitsIndexedById
     * @param array<string, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer> $companyBusinessUnitsIndexedByCode
     * @param array<string, string> $companyCodesIndexedByValidBusinessUnitCode
     * @param array<string, string|null> $parentTreeKeysIndexedByTreeKey
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    public function validateParent(
        array $row,
        ?CompanyTransfer $companyTransfer,
        array $companyBusinessUnitsIndexedById,
        array $companyBusinessUnitsIndexedByCode,
        array $companyCodesIndexedByValidBusinessUnitCode,
        array $parentTreeKeysIndexedByTreeKey,
        array $propertyNamesInFile
    ): array;

    /**
     * @param array<int, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer> $companyBusinessUnitsIndexedById
     *
     * @return array<string, string|null>
     */
    public function getParentTreeKeysIndexedByTreeKey(array $companyBusinessUnitsIndexedById): array;

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer> $companyBusinessUnitsIndexedByCode
     * @param array<string, string|null> $parentTreeKeysIndexedByTreeKey
     *
     * @return array<string, string|null>
     */
    public function registerParentTreeKey(
        array $row,
        string $businessUnitCode,
        bool $isNewBusinessUnit,
        array $companyBusinessUnitsIndexedByCode,
        array $parentTreeKeysIndexedByTreeKey
    ): array;
}
