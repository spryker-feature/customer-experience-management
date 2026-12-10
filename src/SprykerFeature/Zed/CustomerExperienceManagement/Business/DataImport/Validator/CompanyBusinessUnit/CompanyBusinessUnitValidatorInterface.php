<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit;

use Generated\Shared\Transfer\CompanyTransfer;

interface CompanyBusinessUnitValidatorInterface
{
    /**
     * @param array<string, string> $row
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    public function validateBusinessUnit(array $row, bool $isNewBusinessUnit, array $propertyNamesInFile): array;

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer> $companyBusinessUnitsIndexedByCode
     * @param array<string, string> $companyCodesIndexedByValidBusinessUnitCode
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    public function validateOwnership(
        array $row,
        ?CompanyTransfer $companyTransfer,
        array $companyBusinessUnitsIndexedByCode,
        array $companyCodesIndexedByValidBusinessUnitCode,
        array $propertyNamesInFile
    ): array;
}
