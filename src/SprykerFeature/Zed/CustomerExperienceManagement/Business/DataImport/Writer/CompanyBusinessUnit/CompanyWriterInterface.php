<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CompanyBusinessUnit;

use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;

interface CompanyWriterInterface
{
    /**
     * @param array<string, string> $row
     * @param array<string, int> $permissionIdsIndexedByKey
     * @param array<\Generated\Shared\Transfer\CompanyRoleTransfer> $companyRoleTransfers
     */
    public function saveCompany(
        array $row,
        array $permissionIdsIndexedByKey,
        array $companyRoleTransfers,
        ImportStepResponseTransfer $importStepResponseTransfer,
        ?CompanyTransfer $companyTransfer
    ): CompanyTransfer;
}
