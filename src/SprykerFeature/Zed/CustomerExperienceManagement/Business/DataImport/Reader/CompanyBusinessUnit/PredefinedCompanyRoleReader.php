<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit;

use Generated\Shared\Transfer\CompanyRoleTransfer;
use Spryker\Zed\CompanyRole\Business\CompanyRoleFacadeInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\CustomerExperienceManagementConfig;

class PredefinedCompanyRoleReader implements PredefinedCompanyRoleReaderInterface
{
    public function __construct(
        protected CustomerExperienceManagementConfig $customerExperienceManagementConfig,
        protected CompanyRoleFacadeInterface $companyRoleFacade,
    ) {
    }

    /**
     * @return array<\Generated\Shared\Transfer\CompanyRoleTransfer>
     */
    public function getPredefinedCompanyRoles(): array
    {
        $companyRoleTransfers = $this->customerExperienceManagementConfig->getPredefinedCompanyRoles();

        if ($companyRoleTransfers !== []) {
            return $companyRoleTransfers;
        }

        return $this->companyRoleFacade->getPredefinedCompanyRoles();
    }

    /**
     * @param array<string>|null $roleNames
     *
     * @return array<\Generated\Shared\Transfer\CompanyRoleTransfer>
     */
    public function getPredefinedCompanyRolesByNames(?array $roleNames): array
    {
        $companyRoleTransfers = $this->getPredefinedCompanyRoles();

        if ($roleNames === null) {
            return $companyRoleTransfers;
        }

        return array_values(array_filter(
            $companyRoleTransfers,
            static fn (CompanyRoleTransfer $companyRoleTransfer): bool => $companyRoleTransfer->getIsDefault() || in_array($companyRoleTransfer->getNameOrFail(), $roleNames, true),
        ));
    }
}
