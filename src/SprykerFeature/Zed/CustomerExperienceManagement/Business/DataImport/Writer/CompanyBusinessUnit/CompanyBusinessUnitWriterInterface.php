<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CompanyBusinessUnit;

use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;

interface CompanyBusinessUnitWriterInterface
{
    /**
     * @param array<string, string> $row
     */
    public function saveCompanyBusinessUnit(
        array $row,
        int $idCompany,
        ?CompanyBusinessUnitTransfer $companyBusinessUnitTransfer,
        ?int $idParentCompanyBusinessUnit
    ): CompanyBusinessUnitTransfer;
}
