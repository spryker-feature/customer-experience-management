<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\CustomerExperienceManagement\Business\DataImport\Reader;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyRoleTransfer;
use Spryker\Zed\CompanyRole\Business\CompanyRoleFacadeInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\PredefinedCompanyRoleReader;
use SprykerFeature\Zed\CustomerExperienceManagement\CustomerExperienceManagementConfig;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group CustomerExperienceManagement
 * @group Business
 * @group DataImport
 * @group Reader
 * @group PredefinedCompanyRoleReaderTest
 * Add your own group annotations below this line
 */
class PredefinedCompanyRoleReaderTest extends Unit
{
    protected const string ROLE_NAME_IMPORT = 'Import role';

    protected const string ROLE_NAME_BACK_OFFICE = 'Back Office role';

    public function testReturnsTheRolesOfTheCompanyRoleModuleWhenTheModuleConfigHasNone(): void
    {
        // Arrange
        $companyRoleFacadeMock = $this->createMock(CompanyRoleFacadeInterface::class);
        $companyRoleFacadeMock->expects($this->once())
            ->method('getPredefinedCompanyRoles')
            ->willReturn([(new CompanyRoleTransfer())->setName(static::ROLE_NAME_BACK_OFFICE)]);

        // Act
        $companyRoleTransfers = (new PredefinedCompanyRoleReader($this->createConfigMock([]), $companyRoleFacadeMock))->getPredefinedCompanyRoles();

        // Assert
        $this->assertSame([static::ROLE_NAME_BACK_OFFICE], $this->extractRoleNames($companyRoleTransfers));
    }

    public function testReturnsTheRolesOfTheModuleConfigAndIgnoresTheCompanyRoleModuleWhenTheModuleConfigHasRoles(): void
    {
        // Arrange
        $companyRoleFacadeMock = $this->createMock(CompanyRoleFacadeInterface::class);
        $companyRoleFacadeMock->expects($this->never())->method('getPredefinedCompanyRoles');
        $configMock = $this->createConfigMock([(new CompanyRoleTransfer())->setName(static::ROLE_NAME_IMPORT)]);

        // Act
        $companyRoleTransfers = (new PredefinedCompanyRoleReader($configMock, $companyRoleFacadeMock))->getPredefinedCompanyRoles();

        // Assert
        $this->assertSame([static::ROLE_NAME_IMPORT], $this->extractRoleNames($companyRoleTransfers));
    }

    /**
     * @param array<\Generated\Shared\Transfer\CompanyRoleTransfer> $companyRoleTransfers
     */
    protected function createConfigMock(array $companyRoleTransfers): CustomerExperienceManagementConfig
    {
        $configMock = $this->createMock(CustomerExperienceManagementConfig::class);
        $configMock->method('getPredefinedCompanyRoles')->willReturn($companyRoleTransfers);

        return $configMock;
    }

    /**
     * @param array<\Generated\Shared\Transfer\CompanyRoleTransfer> $companyRoleTransfers
     *
     * @return array<string>
     */
    protected function extractRoleNames(array $companyRoleTransfers): array
    {
        return array_map(static fn (CompanyRoleTransfer $companyRoleTransfer): string => $companyRoleTransfer->getNameOrFail(), $companyRoleTransfers);
    }
}
