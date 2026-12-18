<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\ImportStep\CompanyBusinessUnit;

use Generated\Shared\Transfer\DataExchangeStepConfigurationCollectionTransfer;
use Generated\Shared\Transfer\DataExchangeStepConfigurationOptionTransfer;
use Generated\Shared\Transfer\DataExchangeStepConfigurationTransfer;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ConfigurableDataExchangeStepInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\DataSet\CompanyBusinessUnit\CompanyBusinessUnitDataSetInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitReaderInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitRowReaderInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\PredefinedCompanyRoleReaderInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CompanyBusinessUnit\CompanyBusinessUnitWriterInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CompanyBusinessUnit\CompanyWriterInterface;

class CompanyBusinessUnitWriteStep extends AbstractCompanyBusinessUnitImportStep implements ConfigurableDataExchangeStepInterface
{
    protected const string STEP_KEY_COMPANY_ROLES = 'company_roles';

    protected const string CONFIGURATION_KEY_ROLE_NAMES = 'role_names';

    protected const string STEP_NAME = 'Company Roles and Permissions';

    protected const string CONFIGURATION_NAME = 'Roles to create for new companies';

    protected const string CONFIGURATION_DESCRIPTION = 'Each new company this job imports gets the selected roles with their permissions. Existing companies are not changed.';

    public function __construct(
        protected CompanyBusinessUnitReaderInterface $companyBusinessUnitReader,
        protected CompanyBusinessUnitRowReaderInterface $companyBusinessUnitRowReader,
        protected CompanyWriterInterface $companyWriter,
        protected CompanyBusinessUnitWriterInterface $companyBusinessUnitWriter,
        protected PredefinedCompanyRoleReaderInterface $predefinedCompanyRoleReader,
    ) {
    }

    public function getStepConfiguration(): DataExchangeStepConfigurationCollectionTransfer
    {
        $dataExchangeStepConfigurationTransfer = (new DataExchangeStepConfigurationTransfer())
            ->setConfigurationKey(static::CONFIGURATION_KEY_ROLE_NAMES)
            ->setConfigurationName(static::CONFIGURATION_NAME)
            ->setConfigurationDescription(static::CONFIGURATION_DESCRIPTION)
            ->setConfigurationType(ConfigurableDataExchangeStepInterface::CONFIGURATION_TYPE_MULTISELECT)
            ->setIsConfigurationRequired(false);

        foreach ($this->predefinedCompanyRoleReader->getPredefinedCompanyRoles() as $companyRoleTransfer) {
            $roleName = $companyRoleTransfer->getNameOrFail();
            $dataExchangeStepConfigurationOptionTransfer = (new DataExchangeStepConfigurationOptionTransfer())
                ->setValue($roleName)
                ->setLabel($roleName);

            if ($companyRoleTransfer->getIsDefault()) {
                $dataExchangeStepConfigurationTransfer->addConfigurationOption(
                    $dataExchangeStepConfigurationOptionTransfer->setIsDisabled(true),
                );

                continue;
            }

            $dataExchangeStepConfigurationTransfer
                ->addConfigurationOption($dataExchangeStepConfigurationOptionTransfer)
                ->addDefaultConfigurationValue($roleName);
        }

        $dataExchangeStepConfigurationCollectionTransfer = (new DataExchangeStepConfigurationCollectionTransfer())
            ->setStepKey(static::STEP_KEY_COMPANY_ROLES)
            ->setStepName(static::STEP_NAME);

        if ($dataExchangeStepConfigurationTransfer->getConfigurationOptions()->count() === 0) {
            return $dataExchangeStepConfigurationCollectionTransfer;
        }

        return $dataExchangeStepConfigurationCollectionTransfer->addConfiguration($dataExchangeStepConfigurationTransfer);
    }

    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);
        $companyCodes = $this->companyBusinessUnitRowReader->collectCodes($rows, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_CODE);
        $companiesIndexedByCode = $this->companyBusinessUnitReader->getCompaniesIndexedByCode($companyCodes);
        $companyBusinessUnitsIndexedByCode = $this->getCompanyBusinessUnitsOfRowsIndexedByCode($rows);
        $companyRoleTransfers = $this->predefinedCompanyRoleReader->getPredefinedCompanyRolesByNames($this->findSelectedRoleNames($importStepRequestTransfer));

        foreach ($rows as $row) {
            $companyCode = $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_CODE);
            $businessUnitCode = $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_BUSINESS_UNIT_CODE);
            $parentCode = $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_PARENT_BUSINESS_UNIT_CODE);

            $companyTransfer = $this->companyWriter->saveCompany(
                $row,
                $this->getPermissionIdsIndexedByKey(),
                $companyRoleTransfers,
                $response,
                $companiesIndexedByCode[$companyCode] ?? null,
            );
            $companiesIndexedByCode[$companyCode] = $companyTransfer;

            $companyBusinessUnitsIndexedByCode[$businessUnitCode] = $this->companyBusinessUnitWriter->saveCompanyBusinessUnit(
                $row,
                $companyTransfer->getIdCompanyOrFail(),
                $companyBusinessUnitsIndexedByCode[$businessUnitCode] ?? null,
                ($companyBusinessUnitsIndexedByCode[$parentCode] ?? null)?->getIdCompanyBusinessUnit(),
            );
        }

        return $response;
    }

    /**
     * @return array<string>|null
     */
    protected function findSelectedRoleNames(ImportStepRequestTransfer $importStepRequestTransfer): ?array
    {
        $roleNames = $importStepRequestTransfer->getImportJobConfiguration()[static::STEP_KEY_COMPANY_ROLES][static::CONFIGURATION_KEY_ROLE_NAMES] ?? null;

        if (!is_array($roleNames)) {
            return null;
        }

        return array_values(array_filter($roleNames, is_string(...)));
    }

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array<string, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer>
     */
    protected function getCompanyBusinessUnitsOfRowsIndexedByCode(array $rows): array
    {
        $businessUnitCodes = [
            ...$this->companyBusinessUnitRowReader->collectCodes($rows, CompanyBusinessUnitDataSetInterface::COLUMN_BUSINESS_UNIT_CODE),
            ...$this->companyBusinessUnitRowReader->collectCodes($rows, CompanyBusinessUnitDataSetInterface::COLUMN_PARENT_BUSINESS_UNIT_CODE),
        ];
        $companyBusinessUnitsIndexedById = $this->companyBusinessUnitReader->getCompanyBusinessUnitsIndexedById($businessUnitCodes, []);

        return $this->indexCompanyBusinessUnitsByCode($companyBusinessUnitsIndexedById);
    }
}
